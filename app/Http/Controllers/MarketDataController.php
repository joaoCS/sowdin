<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\MarketAsset;
use App\Services\MarketData\MarketDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class MarketDataController extends Controller
{
    public function __construct(private MarketDataService $marketData) {}

    public function index()
    {
        $assets = MarketAsset::with('quote')->where('is_active', true)->orderBy('symbol')->get();
        return view('investments.market.index', compact('assets'));
    }

    public function show(Request $request, string $symbol)
    {
        $type = $request->string('type')->lower()->value() ?: 'stock';
        abort_unless(in_array($type, ['stock','fii','etf','bdr','index'], true), 422);
        $asset = $this->marketData->asset($symbol, $type);
        $quote = $this->marketData->cachedQuote($asset);

        if (!$asset->candles()->where('interval', '1d')->exists()) {
            try { $this->marketData->refreshHistory($asset, '1y', '1d'); }
            catch (Throwable $e) { Log::warning('Falha ao carregar histórico inicial', ['symbol' => $symbol, 'error' => $e->getMessage()]); }
        }

        return view('investments.market.show', compact('asset', 'quote'));
    }

    public function history(Request $request, string $symbol)
    {
        $validated = $request->validate([
            'range' => 'sometimes|in:1mo,3mo,6mo,1y,2y,5y,10y,ytd,max',
            'interval' => 'sometimes|in:1d,1wk,1mo',
            'refresh' => 'sometimes|boolean',
        ]);
        $asset = MarketAsset::where('symbol', strtoupper($symbol))->firstOrFail();
        $range = $validated['range'] ?? '1y';
        $interval = $validated['interval'] ?? '1d';

        if (($validated['refresh'] ?? false) || !$asset->candles()->where('interval', $interval)->exists()) {
            try { $this->marketData->refreshHistory($asset, $range, $interval); }
            catch (Throwable $e) {
                Log::warning('Falha ao atualizar histórico', ['symbol' => $symbol, 'error' => $e->getMessage()]);
                if (!$asset->candles()->where('interval', $interval)->exists()) {
                    return response()->json(['message' => 'Histórico temporariamente indisponível. Tente novamente mais tarde.'], 503);
                }
            }
        }

        $candles = $asset->candles()->where('interval', $interval)->orderBy('candle_time')->get();
        return response()->json([
            'symbol' => $asset->symbol,
            'source' => 'brapi',
            'delayed' => true,
            'last_updated_at' => optional($asset->quote?->fetched_at)->toIso8601String(),
            'candles' => $candles->map(fn ($c) => [
                'time' => $c->candle_time->timestamp,
                'open' => (float) $c->open, 'high' => (float) $c->high,
                'low' => (float) $c->low, 'close' => (float) $c->close,
                'adjustedClose' => $c->adjusted_close === null ? null : (float) $c->adjusted_close,
                'volume' => (float) $c->volume,
            ])->values(),
        ]);
    }

    public function refresh(Request $request, string $symbol)
    {
        $asset = MarketAsset::where('symbol', strtoupper($symbol))->firstOrFail();
        try {
            $quote = $this->marketData->refreshQuote($asset);
            $this->marketData->refreshHistory($asset, '1y', '1d');
            return response()->json(['ok' => true, 'price' => (float) $quote->price, 'fetched_at' => $quote->fetched_at?->toIso8601String()]);
        } catch (Throwable $e) {
            Log::warning('Atualização manual de mercado falhou', ['symbol' => $symbol, 'error' => $e->getMessage()]);
            return response()->json(['message' => 'Não foi possível atualizar os dados agora.'], 503);
        }
    }
}
