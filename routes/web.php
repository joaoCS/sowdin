
<?php

use App\Http\Controllers\ReceitaController;
use App\Http\Controllers\DespesaController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CartaoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmergencyReserveController;
use App\Http\Controllers\FaturaController;
use App\Http\Controllers\InvestmentController;
use App\Http\Controllers\MarketDataController;
use App\Http\Controllers\MetaController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Página inicial
Route::get('/', function () {
    return view('welcome');
});

// Redirecionamento do dashboard
Route::get('/dashboard', function () {
    return redirect()->route('app.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Perfil do usuário
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
});

// Rotas de autenticação
require __DIR__ . '/auth.php';

// Aplicação protegida
Route::middleware(['auth'])
    ->prefix('app')
    ->name('app.')
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        // Receitas
        Route::resource('receitas', ReceitaController::class)
            ->except(['show']);

        // Despesas
        Route::resource('despesas', DespesaController::class)
            ->except(['show']);

        // Categorias
        Route::resource('categories', CategoryController::class)
            ->except(['show']);

        // Cartões
        Route::resource('cartaos', CartaoController::class)
            ->except(['show']);

        // Investimentos
        Route::resource('investments', InvestmentController::class)
            ->except(['show']);

        // Cotações e gráficos de mercado
        Route::get('investments/market', [MarketDataController::class, 'index'])
            ->name('investments.market.index');

        Route::get('investments/market/{symbol}', [MarketDataController::class, 'show'])
            ->name('investments.market.show');

        Route::get('market-data/{symbol}/history', [MarketDataController::class, 'history'])
            ->middleware('throttle:30,1')
            ->name('market-data.history');

        Route::post('market-data/{symbol}/refresh', [MarketDataController::class, 'refresh'])
            ->middleware('throttle:10,1')
            ->name('market-data.refresh');

        // Reserva de emergência
        Route::get('reserva', [EmergencyReserveController::class, 'index'])
            ->name('reserva.index');

        // Importação de faturas
        Route::post('fatura/import', [FaturaController::class, 'import'])
            ->name('fatura.import');

        // Despesas recorrentes
        Route::get('recorrencias', [DespesaController::class, 'recorrencias'])
            ->name('recorrencias.index');

        // Metas financeiras
        Route::resource('metas', MetaController::class);
    });
