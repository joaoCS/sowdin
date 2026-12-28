@extends('layouts.app')
@section('title', 'Mercado e cotações')
@section('subtitle', 'Acompanhe ativos da B3')
@section('content')
<div class="space-y-6">
    <div class="rounded-3xl bg-gradient-to-br from-slate-950 via-indigo-950 to-slate-900 p-7 text-white shadow-xl">
        <div class="text-sm text-indigo-200">SOWDIN INVEST · MARKET DATA</div>
        <h1 class="mt-2 text-3xl font-black">Mercado e cotações</h1>
        <p class="mt-2 max-w-2xl text-sm text-slate-300">Consulte preços e acompanhe gráficos históricos de ações, FIIs, ETFs, BDRs e índices disponíveis no provedor.</p>
        <form method="GET" action="{{ route('app.investments.market.show', ['symbol' => 'PETR4']) }}" onsubmit="event.preventDefault(); const s=this.symbol.value.toUpperCase().trim(); if(s) window.location='{{ url('/app/investments/market') }}/'+encodeURIComponent(s)+'?type='+encodeURIComponent(this.type.value);" class="mt-6 flex flex-col gap-3 sm:flex-row">
            <input name="symbol" maxlength="24" placeholder="Digite um ticker: PETR4, HGLG11, BOVA11..." class="w-full rounded-xl border-0 bg-white px-4 py-3 text-slate-900" required>
            <select name="type" class="rounded-xl border-0 bg-white px-4 py-3 text-slate-900"><option value="stock">Ação</option><option value="fii">FII</option><option value="etf">ETF</option><option value="bdr">BDR</option><option value="index">Índice</option></select>
            <button class="rounded-xl bg-indigo-500 px-6 py-3 font-bold hover:bg-indigo-400">Ver ativo</button>
        </form>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @forelse($assets as $asset)
            <a href="{{ route('app.investments.market.show', $asset->symbol) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-lg dark:border-slate-700 dark:bg-slate-900">
                <div class="flex items-center justify-between"><span class="font-bold">{{ $asset->symbol }}</span><span class="rounded-full bg-slate-100 px-2 py-1 text-xs dark:bg-slate-800">{{ strtoupper($asset->asset_type) }}</span></div>
                <div class="mt-4 text-2xl font-black">{{ $asset->quote?->price !== null ? 'R$ '.number_format((float)$asset->quote->price, 2, ',', '.') : 'Sem cotação' }}</div>
                <div class="mt-1 text-sm {{ ($asset->quote?->change_percent ?? 0) >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $asset->quote?->change_percent !== null ? number_format((float)$asset->quote->change_percent, 2, ',', '.').'%' : 'Aguardando atualização' }}</div>
                <div class="mt-3 text-xs text-slate-500">{{ $asset->name ?: 'Consultar ativo' }}</div>
            </a>
        @empty
            <div class="col-span-full rounded-2xl border border-dashed border-slate-300 p-8 text-center text-slate-500 dark:border-slate-700">Pesquise um ticker acima para começar a acompanhar ativos.</div>
        @endforelse
    </div>
    <p class="text-xs text-slate-500">Dados fornecidos por brapi.dev. Cotações com atraso, sujeitas à cobertura, disponibilidade, limites e licenciamento do plano contratado. Não constitui recomendação de investimento.</p>
</div>
@endsection
