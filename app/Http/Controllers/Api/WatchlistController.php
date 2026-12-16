<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWatchlistRequest;
use App\Http\Resources\CoinResource;
use App\Services\CoinDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WatchlistController extends Controller
{
    public function index(Request $request, CoinDataService $coins): JsonResponse
    {
        $request->validate(['currency' => ['nullable', 'in:usd,idr']]);

        $ids = $request->user()->watchlists()->pluck('coin_id');

        $market = collect($coins->markets($request->input('currency', 'usd')))
            ->keyBy('id');

        // Tampilkan data lengkap untuk koin yang ada di top 100 (dari cache)
        $items = $ids
            ->filter(fn ($id) => $market->has($id))
            ->map(fn ($id) => CoinResource::make($market[$id])->resolve())
            ->values();

        return response()->json([
            'ids' => $ids,
            'data' => $items,
            'updated_at' => $coins->updatedAt(),
        ]);
    }

    public function store(StoreWatchlistRequest $request): JsonResponse
    {
        $request->user()->watchlists()->firstOrCreate([
            'coin_id' => $request->validated('coin_id'),
        ]);

        return response()->json(['coin_id' => $request->validated('coin_id')], 201);
    }

    public function destroy(Request $request, string $coin): Response
    {
        $request->user()->watchlists()->where('coin_id', $coin)->delete();

        return response()->noContent();
    }
}