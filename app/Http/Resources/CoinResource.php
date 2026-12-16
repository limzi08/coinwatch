<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CoinResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
       $coin = $this->resource; // array dari CoinGecko

        return [
            'id' => $coin['id'],
            'symbol' => strtoupper($coin['symbol']),
            'name' => $coin['name'],
            'image' => $coin['image'] ?? null,
            'price' => $coin['current_price'] ?? null,
            'change_24h' => $coin['price_change_percentage_24h'] ?? null,
            'market_cap' => $coin['market_cap'] ?? null,
            'sparkline' => $coin['sparkline_in_7d']['price'] ?? [],
        ];
    }
}
