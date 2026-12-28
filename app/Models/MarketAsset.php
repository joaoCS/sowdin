<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketAsset extends Model
{
    protected $fillable = ['symbol', 'name', 'asset_type', 'exchange', 'currency', 'provider', 'is_active', 'metadata'];
    protected $casts = ['is_active' => 'boolean', 'metadata' => 'array'];

    public function quote(): HasOne { return $this->hasOne(MarketQuote::class); }
    public function candles(): HasMany { return $this->hasMany(MarketPriceCandle::class); }
}
