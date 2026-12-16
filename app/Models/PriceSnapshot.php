<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceSnapshot extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'coin_id', 'price_usd', 'price_idr',
        'market_cap', 'change_24h', 'captured_at',
    ];

    protected $casts = [
        'captured_at' => 'datetime',
    ];
}
