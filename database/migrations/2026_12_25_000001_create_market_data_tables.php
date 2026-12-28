<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('market_assets', function (Blueprint $table) {
            $table->id();
            $table->string('symbol', 24)->unique();
            $table->string('name')->nullable();
            $table->string('asset_type', 30)->default('stock'); // stock, fii, etf, bdr, index
            $table->string('exchange', 20)->default('B3');
            $table->string('currency', 3)->default('BRL');
            $table->string('provider', 30)->default('brapi');
            $table->boolean('is_active')->default(true);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['asset_type', 'is_active']);
        });

        Schema::create('market_quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('market_asset_id')->constrained('market_assets')->cascadeOnDelete();
            $table->decimal('price', 20, 8)->nullable();
            $table->decimal('change_value', 20, 8)->nullable();
            $table->decimal('change_percent', 12, 6)->nullable();
            $table->decimal('day_open', 20, 8)->nullable();
            $table->decimal('day_high', 20, 8)->nullable();
            $table->decimal('day_low', 20, 8)->nullable();
            $table->decimal('previous_close', 20, 8)->nullable();
            $table->decimal('volume', 24, 2)->nullable();
            $table->timestamp('market_time')->nullable();
            $table->timestamp('fetched_at');
            $table->string('provider', 30)->default('brapi');
            $table->json('raw_payload')->nullable();
            $table->timestamps();
            $table->unique(['market_asset_id']);
            $table->index('market_time');
        });

        Schema::create('market_price_candles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('market_asset_id')->constrained('market_assets')->cascadeOnDelete();
            $table->string('interval', 10)->default('1d');
            $table->timestamp('candle_time');
            $table->decimal('open', 20, 8)->nullable();
            $table->decimal('high', 20, 8)->nullable();
            $table->decimal('low', 20, 8)->nullable();
            $table->decimal('close', 20, 8)->nullable();
            $table->decimal('adjusted_close', 20, 8)->nullable();
            $table->decimal('volume', 24, 2)->nullable();
            $table->string('provider', 30)->default('brapi');
            $table->timestamps();
            $table->unique(['market_asset_id', 'interval', 'candle_time'], 'market_candle_unique');
            $table->index(['market_asset_id', 'interval', 'candle_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('market_price_candles');
        Schema::dropIfExists('market_quotes');
        Schema::dropIfExists('market_assets');
    }
};
