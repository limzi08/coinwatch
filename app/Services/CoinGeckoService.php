<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class CoinGeckoService
{
    private function client(): PendingRequest
    {
        return Http::baseUrl(config('services.coingecko.base_url'))
            ->withHeaders(['x-cg-demo-api-key' => config('services.coingecko.key')])
            ->acceptJson()
            ->timeout(10);
    }

    /** Daftar koin teratas berdasarkan market cap. */
    public function markets(string $currency, int $perPage = 100, int $page = 1): array
    {
        return $this->client()->get('/coins/markets', [
            'vs_currency' => $currency,
            'order' => 'market_cap_desc',
            'per_page' => $perPage,
            'page' => $page,
            'sparkline' => 'true',
            'price_change_percentage' => '24h',
        ])->throw()->json();
    }

    /** Detail satu koin (deskripsi, market data, dll). */
    public function detail(string $id): array
    {
        return $this->client()->get("/coins/{$id}", [
            'localization' => 'false',
            'tickers' => 'false',
            'community_data' => 'false',
            'developer_data' => 'false',
            'sparkline' => 'false',
        ])->throw()->json();
    }

    /** Data harga untuk grafik. */
    public function chart(string $id, string $currency, int $days): array
    {
        return $this->client()->get("/coins/{$id}/market_chart", [
            'vs_currency' => $currency,
            'days' => $days,
        ])->throw()->json();
    }
}