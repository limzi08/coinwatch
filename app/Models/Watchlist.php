<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Watchlist extends Model
{
    public $timestamps = false; // kita hanya pakai kolom created_at

    protected $fillable = ['user_id', 'coin_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
