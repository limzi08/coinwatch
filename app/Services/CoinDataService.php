<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;

class CoinDataService
{
    public function __construct(private CoinGeckoService $api)
    {
    }

    /** Dipanggil oleh scheduler: ambil data baru lalu simpan ke cache. */
    public function refreshMarkets(): void
    {
        foreach (['usd', 'idr'] as $currency) {
            $data = $this->api->markets($currency, 100, 1);
            Cache::put("coins:markets:{$currency}", $data, now()->addDay());
        }

        Cache::put('coins:updated_at', now()->toIso8601String(), now()->addDay());
    }

    /** Dibaca oleh controller: tidak pernah memanggil CoinGecko. */
    public function markets(string $currency): array
    {
        return Cache::get("coins:markets:{$currency}", []);
    }

    public function updatedAt(): ?string
    {
        return Cache::get('coins:updated_at');
    }

    public function detail(string $id): array
    {
        return $this->remember(
            "coins:detail:{$id}",
            now()->addMinutes(30),
            fn () => $this->api->detail($id)
        );
    }

    public function chart(string $id, string $currency, int $days): array
    {
        $ttl = $days <= 1 ? now()->addMinutes(15) : now()->addMinutes(60);

        return $this->remember(
            "coins:chart:{$id}:{$currency}:{$days}",
            $ttl,
            fn () => $this->api->chart($id, $currency, $days)
        );
    }

    /**
     * Ambil dari cache. Kalau belum ada, panggil API lalu simpan.
     * Kalau API gagal, pakai salinan lama (stale) bila ada.
     */
    private function remember(string $key, $ttl, Closure $callback): array
    {
        if (Cache::has($key)) {
            return Cache::get($key);
        }

        try {
            $data = $callback();

            Cache::put($key, $data, $ttl);
            Cache::put("{$key}:stale", $data, now()->addDays(7));

            return $data;
        } catch (\Throwable $e) {
            report($e); // catat error di log, tapi jangan crash

            $stale = Cache::get("{$key}:stale");

            if ($stale !== null) {
                return $stale;
            }

            throw $e; // tidak ada cadangan sama sekali
        }
    }
}