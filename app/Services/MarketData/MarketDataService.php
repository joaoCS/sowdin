<?php

namespace App\Services\MarketData;

use App\Models\MarketAsset;
use App\Models\MarketQuote;
use App\Models\MarketPriceCandle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class MarketDataService
{
    public function __construct(private BrapiMarketDataProvider $provider) {}

    public function asset(string $symbol, string $type = 'stock'): MarketAsset
    {
        $symbol = strtoupper(trim($symbol));
        abort_unless(preg_match('/^[A-Z0-9.\^_-]{1,24}$/', $symbol), 422, 'Ticker inválido.');
        return MarketAsset::firstOrCreate(['symbol' => $symbol], [
            'asset_type' => $type, 'exchange' => 'B3', 'currency' => 'BRL', 'provider' => 'brapi', 'is_active' => true,
        ]);
    }

    public function refreshQuote(MarketAsset $asset): MarketQuote
    {
        $data = $this->provider->quote($asset->symbol);
        $marketTime = $data['regularMarketTime'] ?? null;
        $quote = MarketQuote::updateOrCreate(['market_asset_id' => $asset->id], [
            'price' => $data['regularMarketPrice'] ?? null,
            'change_value' => $data['regularMarketChange'] ?? null,
            'change_percent' => $data['regularMarketChangePercent'] ?? null,
            'day_open' => $data['regularMarketOpen'] ?? null,
            'day_high' => $data['regularMarketDayHigh'] ?? null,
            'day_low' => $data['regularMarketDayLow'] ?? null,
            'previous_close' => $data['regularMarketPreviousClose'] ?? null,
            'volume' => $data['regularMarketVolume'] ?? null,
            'market_time' => $marketTime ? Carbon::parse($marketTime) : null,
            'fetched_at' => now(), 'provider' => 'brapi', 'raw_payload' => $data,
        ]);
        $asset->update(['name' => $data['longName'] ?? $data['shortName'] ?? $asset->name]);
        Cache::forget('market.quote.'.$asset->id);
        return $quote;
    }

    public function refreshHistory(MarketAsset $asset, string $range = '1y', string $interval = '1d'): int
    {
        $allowedRanges = ['1mo','3mo','6mo','1y','2y','5y','10y','ytd','max'];
        $allowedIntervals = ['1d','1wk','1mo'];
        abort_unless(in_array($range, $allowedRanges, true), 422, 'Período inválido.');
        abort_unless(in_array($interval, $allowedIntervals, true), 422, 'Intervalo inválido.');

        $rows = $this->provider->history($asset->symbol, $range, $interval);
        foreach ($rows as $row) {
            if (empty($row['date'])) continue;
            MarketPriceCandle::updateOrCreate([
                'market_asset_id' => $asset->id,
                'interval' => $interval,
                'candle_time' => Carbon::createFromTimestamp((int) $row['date']),
            ], [
                'open' => $row['open'] ?? null, 'high' => $row['high'] ?? null,
                'low' => $row['low'] ?? null, 'close' => $row['close'] ?? null,
                'adjusted_close' => $row['adjustedClose'] ?? null,
                'volume' => $row['volume'] ?? null, 'provider' => 'brapi',
            ]);
        }
        return count($rows);
    }

    public function cachedQuote(MarketAsset $asset): ?MarketQuote
    {
        return Cache::remember('market.quote.'.$asset->id, now()->addMinutes(5), function () use ($asset) {
            try { return $this->refreshQuote($asset); }
            catch (Throwable $e) {
                Log::warning('Falha ao atualizar cotação de mercado', ['symbol' => $asset->symbol, 'error' => $e->getMessage()]);
                return $asset->quote;
            }
        });
    }
}
