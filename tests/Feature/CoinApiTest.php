<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Watchlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CoinApiTest extends TestCase
{
    use RefreshDatabase;

    private function fakeMarket(): array
    {
        return [[
            'id' => 'bitcoin',
            'symbol' => 'btc',
            'name' => 'Bitcoin',
            'image' => 'https://example.com/btc.png',
            'current_price' => 100000,
            'market_cap' => 2000000000,
            'price_change_percentage_24h' => 1.5,
            'sparkline_in_7d' => ['price' => [1, 2, 3]],
        ]];
    }

    public function test_coin_list_is_served_from_cache(): void
    {
        Http::fake(['api.coingecko.com/*' => Http::response($this->fakeMarket())]);

        Artisan::call('coins:refresh');
        Http::assertSentCount(2); // satu untuk USD, satu untuk IDR

        $this->getJson('/api/coins')
            ->assertOk()
            ->assertJsonPath('data.0.id', 'bitcoin');

        $this->getJson('/api/coins?q=zzz')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        Http::assertSentCount(2); // request pengunjung TIDAK memanggil CoinGecko
    }

    public function test_detail_falls_back_to_stale_copy_when_api_fails(): void
    {
        Http::fake([
            'api.coingecko.com/*' => Http::sequence()
                ->push([
                    'id' => 'bitcoin',
                    'symbol' => 'btc',
                    'name' => 'Bitcoin',
                    'market_data' => ['current_price' => ['usd' => 100000]],
                ])
                ->push(['error' => 'rate limited'], 429),
        ]);

        $this->getJson('/api/coins/bitcoin')->assertOk();

        Cache::forget('coins:detail:bitcoin'); // salinan segar "kedaluwarsa"

        // API sekarang gagal (429), tapi salinan stale menyelamatkan
        $this->getJson('/api/coins/bitcoin')
            ->assertOk()
            ->assertJsonPath('data.name', 'Bitcoin');
    }

    public function test_guest_cannot_access_watchlist(): void
    {
        $this->getJson('/api/watchlist')->assertUnauthorized();
    }

    public function test_user_can_add_and_remove_watchlist(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/watchlist', ['coin_id' => 'bitcoin'])->assertCreated();
        $this->assertDatabaseHas('watchlists', ['user_id' => $user->id, 'coin_id' => 'bitcoin']);

        $this->deleteJson('/api/watchlist/bitcoin')->assertNoContent();
        $this->assertDatabaseMissing('watchlists', ['user_id' => $user->id, 'coin_id' => 'bitcoin']);
    }

    public function test_user_cannot_remove_other_users_watchlist(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        Watchlist::create(['user_id' => $owner->id, 'coin_id' => 'bitcoin']);

        Sanctum::actingAs($intruder);
        $this->deleteJson('/api/watchlist/bitcoin')->assertNoContent();

        $this->assertDatabaseHas('watchlists', ['user_id' => $owner->id, 'coin_id' => 'bitcoin']);
    }

    public function test_invalid_coin_id_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/watchlist', ['coin_id' => 'Bit Coin!'])->assertUnprocessable();
    }
}