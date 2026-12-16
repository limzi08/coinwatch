<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CoinDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
       $d = $this->resource;
        $cur = $request->input('currency', 'usd');

        return [
            'id' => $d['id'],
            'symbol' => strtoupper($d['symbol'] ?? ''),
            'name' => $d['name'],
            'image' => data_get($d, 'image.large'),
            'description' => strip_tags(data_get($d, 'description.en', '')),
            'price' => data_get($d, "market_data.current_price.{$cur}"),
            'market_cap' => data_get($d, "market_data.market_cap.{$cur}"),
            'high_24h' => data_get($d, "market_data.high_24h.{$cur}"),
            'low_24h' => data_get($d, "market_data.low_24h.{$cur}"),
            'ath' => data_get($d, "market_data.ath.{$cur}"),
            'change_24h' => data_get($d, 'market_data.price_change_percentage_24h'),
        ];
    }
}
