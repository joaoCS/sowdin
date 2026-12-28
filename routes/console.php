<?php
use App\Repositories\DespesasRepository;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Gerar despesas recorrentes diariamente
Schedule::command('app:gerar-despesas-recorrentes')->daily();

// Atualizar cotações de mercado a cada 30 minutos
Schedule::command('market:refresh-quotes')
    ->everyThirtyMinutes()
    ->withoutOverlapping();

// Atualizar histórico de cotações diariamente
Schedule::command('market:refresh-quotes --history')
    ->dailyAt('19:30')
    ->withoutOverlapping();