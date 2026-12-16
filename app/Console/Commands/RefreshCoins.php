<?php

 namespace App\Console\Commands;


use App\Models\PriceSnapshot;
use App\Services\CoinDataService;
use Illuminate\Console\Command;

class RefreshCoins extends Command
{
    protected $signature = 'coins:refresh';

    protected $description = 'Ambil data pasar dari CoinGecko dan simpan ke cache';

    public function handle(CoinDataService $coins): int
    {
        try {
            $coins->refreshMarkets();
        } catch (\Throwable $e) {
            report($e);
            $this->error('Gagal mengambil data CoinGecko: ' . $e->getMessage());

            return self::FAILURE; // cache lama tetap dipakai
        }

        // Simpan snapshot 10 koin teratas sebagai riwayat milik sendiri
        $idr = collect($coins->markets('idr'))->keyBy('id');

        foreach (collect($coins->markets('usd'))->take(10) as $coin) {
            PriceSnapshot::create([
                'coin_id' => $coin['id'],
                'price_usd' => $coin['current_price'],
                'price_idr' => $idr[$coin['id']]['current_price'] ?? null,
                'market_cap' => $coin['market_cap'],
                'change_24h' => $coin['price_change_percentage_24h'],
                'captured_at' => now(),
            ]);
        }

        $this->info('Data koin berhasil diperbarui.');

        return self::SUCCESS;
    }
}