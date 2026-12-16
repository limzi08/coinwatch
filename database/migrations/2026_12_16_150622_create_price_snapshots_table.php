<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('price_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('coin_id');
            $table->decimal('price_usd', 24, 8)->nullable();
            $table->decimal('price_idr', 24, 8)->nullable();
            $table->decimal('market_cap', 30, 2)->nullable();
            $table->decimal('change_24h', 10, 4)->nullable();
            $table->timestamp('captured_at');

            $table->index(['coin_id', 'captured_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('price_snapshots');
    }
};
