<?php

namespace App\Console\Commands;

use App\Models\MarketAsset;
use App\Services\MarketData\MarketDataService;
use Illuminate\Console\Command;
use Throwable;

class RefreshMarketQuotes extends Command
{
    protected $signature = 'market:refresh-quotes {--history : Atualiza também o histórico diário}';
    protected $description = 'Atualiza cotações dos ativos cadastrados no módulo de mercado';

    public function handle(MarketDataService $service): int
    {
        $failed = 0;
        MarketAsset::where('is_active', true)->chunkById(50, function ($assets) use ($service, &$failed) {
            foreach ($assets as $asset) {
                try {
                    $service->refreshQuote($asset);
                    if ($this->option('history')) $service->refreshHistory($asset, '1y', '1d');
                    $this->line("OK {$asset->symbol}");
                } catch (Throwable $e) {
                    $failed++;
                    $this->warn("Falha {$asset->symbol}: {$e->getMessage()}");
                }
            }
        });
        $this->info('Atualização concluída. Falhas: '.$failed);
        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
