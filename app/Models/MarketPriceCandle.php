<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketPriceCandle extends Model
{
    protected $fillable = ['market_asset_id','interval','candle_time','open','high','low','close','adjusted_close','volume','provider'];
    protected $casts = ['candle_time' => 'datetime'];
    public function asset(): BelongsTo { return $this->belongsTo(MarketAsset::class, 'market_asset_id'); }
}
