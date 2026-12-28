<?php

namespace App\Services\MarketData;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class BrapiMarketDataProvider
{
    private function request(string $endpoint, array $query): array
    {
        $request = Http::baseUrl('https://brapi.dev/api/v2')->acceptJson()->timeout(20);
        if ($token = config('services.brapi.token')) {
            $request = $request->withToken($token);
        }
        $response = $request->get($endpoint, $query);
        $response->throw();
        return $response->json() ?? [];
    }

    public function quote(string $symbol): array
    {
        $payload = $this->request('/stocks/quote', ['symbols' => $symbol]);
        $result = $payload['results'][0]['data'] ?? null;
        if (!$result) throw new RuntimeException("A brapi não retornou cotação para {$symbol}.");
        return $result;
    }

    public function history(string $symbol, string $range = '1y', string $interval = '1d'): array
    {
        $payload = $this->request('/stocks/historical', [
            'symbols' => $symbol,
            'range' => $range,
            'interval' => $interval,
            'sortOrder' => 'asc',
        ]);
        return $payload['results'][0]['data']['historicalDataPrice'] ?? [];
    }
}
