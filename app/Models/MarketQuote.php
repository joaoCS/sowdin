<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketQuote extends Model
{
    protected $fillable = ['market_asset_id','price','change_value','change_percent','day_open','day_high','day_low','previous_close','volume','market_time','fetched_at','provider','raw_payload'];
    protected $casts = ['market_time' => 'datetime', 'fetched_at' => 'datetime', 'raw_payload' => 'array'];
    public function asset(): BelongsTo { return $this->belongsTo(MarketAsset::class, 'market_asset_id'); }
}
