<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CoinDetailResource;
use App\Http\Resources\CoinResource;
use App\Services\CoinDataService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CoinController extends Controller
{
    public function __construct(private CoinDataService $coins)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'currency' => ['nullable', 'in:usd,idr'],
            'q' => ['nullable', 'string', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $currency = $data['currency'] ?? 'usd';
        $page = (int) ($data['page'] ?? 1);
        $perPage = 20;

        $coins = collect($this->coins->markets($currency));

        if ($coins->isEmpty()) {
            return response()->json([
                'message' => 'Data belum tersedia. Jalankan: php artisan coins:refresh',
            ], 503);
        }

        if (! empty($data['q'])) {
            $q = strtolower($data['q']);
            $coins = $coins->filter(fn ($c) =>
                str_contains(strtolower($c['name']), $q)
                || str_contains(strtolower($c['symbol']), $q)
            );
        }

        $total = $coins->count();
        $items = $coins->forPage($page, $perPage)->values();

        return response()->json([
            'data' => CoinResource::collection($items)->resolve(),
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => max(1, (int) ceil($total / $perPage)),
            ],
            'updated_at' => $this->coins->updatedAt(),
        ]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $request->validate(['currency' => ['nullable', 'in:usd,idr']]);

        try {
            $detail = $this->coins->detail($id);
        } catch (RequestException $e) {
            if ($e->response->status() === 404) {
                return response()->json(['message' => 'Koin tidak ditemukan.'], 404);
            }

            return $this->unavailable();
        } catch (\Throwable) {
            return $this->unavailable();
        }

        return response()->json([
            'data' => CoinDetailResource::make($detail)->resolve(),
        ]);
    }

    public function chart(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'currency' => ['nullable', 'in:usd,idr'],
            'days' => ['nullable', 'in:1,7,30,365'],
        ]);

        try {
            $chart = $this->coins->chart(
                $id,
                $data['currency'] ?? 'usd',
                (int) ($data['days'] ?? 7)
            );
        } catch (\Throwable) {
            return $this->unavailable();
        }

        return response()->json(['prices' => $chart['prices'] ?? []]);
    }

    private function unavailable(): JsonResponse
    {
        return response()->json([
            'message' => 'Data belum bisa diambil. Coba lagi beberapa saat lagi.',
        ], 503);
    }
}