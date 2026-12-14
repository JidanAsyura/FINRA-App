@extends('layouts.app', ['title' => 'Rekomendasi Investasi Cerdas', 'headerTitle' => 'Rekomendasi Investasi'])

@section('content')
<div class="space-y-8 animate-fade-in pb-12">

    <!-- Hero Header Banner -->
    <div class="relative overflow-hidden rounded-3xl p-6 sm:p-8 glass-card border border-white/10">
        <div class="absolute -right-16 -top-16 w-80 h-80 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -left-16 -bottom-16 w-80 h-80 bg-purple-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-2 max-w-2xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-500/20 text-blue-400 border border-blue-500/30 text-xs font-bold tracking-wide uppercase">
                    <i class="fa-solid fa-coins"></i>
                    <span>Smart Portfolio Allocation & Compound Engine</span>
                </div>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">Rekomendasi Investasi & Alokasi Portofolio</h2>
                <p class="text-sm text-slate-300 leading-relaxed">
                    Optimalkan pertumbuhan modal Anda melalui diversifikasi aset cerdas sesuai profil risiko, strategi Dollar Cost Averaging (DCA), dan kekuatan bunga berbunga.
                </p>
            </div>

            <!-- Quiz Modal Trigger & Shortcut to FIRE -->
            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <button type="button" onclick="openModal('riskQuizModal')" class="flex items-center gap-2.5 px-5 py-3 rounded-2xl bg-gradient-to-r from-blue-500 to-indigo-600 hover:from-blue-400 hover:to-indigo-500 text-white font-bold text-sm shadow-lg shadow-blue-500/20 active:scale-95 transition">
                    <i class="fa-solid fa-clipboard-question"></i>
                    <span>Cek Profil Risiko Anda</span>
                </button>

                <a href="{{ route('financial-freedom.index') }}" class="flex items-center gap-2 px-4 py-3 rounded-2xl bg-slate-900/80 hover:bg-slate-800 text-slate-200 hover:text-white border border-white/10 font-semibold text-sm transition">
                    <i class="fa-solid fa-umbrella-beach text-emerald-400"></i>
                    <span>Target Financial Freedom</span>
                </a>
            </div>
        </div>
    </div>

    <!-- 1. Real-Time Market Ticker Strip & Refresh Action -->
    <div class="glass-card p-5 sm:p-6 rounded-3xl border border-white/10 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-white/10">
            <div class="flex items-center gap-2.5">
                <span class="flex h-2.5 w-2.5 relative">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-white uppercase tracking-wider flex items-center gap-2">
                        <span>Live Market Feeds & Ticker</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">Real-Time API</span>
                    </h3>
                    <p class="text-[11px] text-slate-400">Data live dari Yahoo Finance (IDX), CoinGecko, & Pasar Valuta Asing</p>
                </div>
            </div>

            <!-- Refresh Button & Timestamp -->
            <div class="flex items-center gap-3">
                <span class="text-xs font-mono text-slate-400">
                    <i class="fa-regular fa-clock mr-1"></i> Update: {{ $marketAnalysis['analyzed_at'] }}
                </span>
                <form action="{{ route('investments.refresh-market') }}" method="POST">
                    @csrf
                    <button type="submit" class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 border border-white/10 text-xs font-semibold text-slate-200 hover:text-white transition active:scale-95">
                        <i class="fa-solid fa-rotate text-emerald-400"></i>
                        <span>Refresh Data</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Horizontal Ticker Cards Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            <!-- 1. IHSG -->
            <div class="p-3.5 rounded-2xl bg-slate-900/60 border border-white/5 space-y-1">
                <div class="flex items-center justify-between text-[11px] text-slate-400 font-bold uppercase">
                    <span>IHSG (IDX)</span>
                    <i class="fa-solid fa-chart-line text-blue-400"></i>
                </div>
                <div class="text-base font-extrabold text-white font-mono">
                    {{ number_format($marketAnalysis['market_data']['idx']['composite']['price'] ?? 7250, 1) }}
                </div>
                @php $ihsgPct = $marketAnalysis['market_data']['idx']['composite']['change_pct'] ?? 0; @endphp
                <span class="text-[11px] font-mono font-bold block {{ $ihsgPct >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                    {{ $ihsgPct >= 0 ? '+' : '' }}{{ $ihsgPct }}%
                </span>
            </div>

            <!-- 2. USD/IDR -->
            <div class="p-3.5 rounded-2xl bg-slate-900/60 border border-white/5 space-y-1">
                <div class="flex items-center justify-between text-[11px] text-slate-400 font-bold uppercase">
                    <span>USD / IDR</span>
                    <i class="fa-solid fa-dollar-sign text-emerald-400"></i>
                </div>
                <div class="text-base font-extrabold text-white font-mono">
                    Rp {{ number_format($marketAnalysis['market_data']['fx']['usd_idr'] ?? 16250) }}
                </div>
                <span class="text-[11px] font-mono text-slate-400 block font-medium">Kurs Valas Real-Time</span>
            </div>

            <!-- 3. Emas Antam -->
            <div class="p-3.5 rounded-2xl bg-slate-900/60 border border-white/5 space-y-1">
                <div class="flex items-center justify-between text-[11px] text-slate-400 font-bold uppercase">
                    <span>Emas Antam (Est)</span>
                    <i class="fa-solid fa-coins text-amber-400"></i>
                </div>
                <div class="text-base font-extrabold text-white font-mono">
                    Rp {{ number_format($marketAnalysis['market_data']['gold']['price_per_gram'] ?? 1450000) }}
                </div>
                <span class="text-[11px] font-mono text-amber-400 block font-medium">per gram murni</span>
            </div>

            <!-- 4. Bitcoin -->
            <div class="p-3.5 rounded-2xl bg-slate-900/60 border border-white/5 space-y-1">
                <div class="flex items-center justify-between text-[11px] text-slate-400 font-bold uppercase">
                    <span>Bitcoin (BTC)</span>
                    <i class="fa-brands fa-bitcoin text-amber-500"></i>
                </div>
                <div class="text-base font-extrabold text-white font-mono">
                    Rp {{ number_format(($marketAnalysis['market_data']['crypto']['btc']['price_idr'] ?? 1490000000) / 1000000, 1) }} Jt
                </div>
                @php $btcPct = $marketAnalysis['market_data']['crypto']['btc']['change_24h'] ?? 0; @endphp
                <span class="text-[11px] font-mono font-bold block {{ $btcPct >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                    {{ $btcPct >= 0 ? '+' : '' }}{{ $btcPct }}% (24h)
                </span>
            </div>

            <!-- 5. BBCA -->
            <div class="p-3.5 rounded-2xl bg-slate-900/60 border border-white/5 space-y-1">
                <div class="flex items-center justify-between text-[11px] text-slate-400 font-bold uppercase">
                    <span>BBCA (BCA)</span>
                    <i class="fa-solid fa-building-columns text-blue-400"></i>
                </div>
                <div class="text-base font-extrabold text-white font-mono">
                    Rp {{ number_format($marketAnalysis['market_data']['idx']['stocks']['BBCA']['price'] ?? 10100) }}
                </div>
                @php $bbcaPct = $marketAnalysis['market_data']['idx']['stocks']['BBCA']['change_pct'] ?? 0; @endphp
                <span class="text-[11px] font-mono font-bold block {{ $bbcaPct >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                    {{ $bbcaPct >= 0 ? '+' : '' }}{{ $bbcaPct }}%
                </span>
            </div>

            <!-- 6. BBRI -->
            <div class="p-3.5 rounded-2xl bg-slate-900/60 border border-white/5 space-y-1">
                <div class="flex items-center justify-between text-[11px] text-slate-400 font-bold uppercase">
                    <span>BBRI (BRI)</span>
                    <i class="fa-solid fa-building-columns text-blue-400"></i>
                </div>
                <div class="text-base font-extrabold text-white font-mono">
                    Rp {{ number_format($marketAnalysis['market_data']['idx']['stocks']['BBRI']['price'] ?? 4950) }}
                </div>
                @php $bbriPct = $marketAnalysis['market_data']['idx']['stocks']['BBRI']['change_pct'] ?? 0; @endphp
                <span class="text-[11px] font-mono font-bold block {{ $bbriPct >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                    {{ $bbriPct >= 0 ? '+' : '' }}{{ $bbriPct }}%
                </span>
            </div>
        </div>
    </div>

    <!-- 2. Finra AI Market Radar & Fear/Greed Sentiment Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">

        <!-- Fear & Greed / Sentiment Meter (7 Cols) -->
        <div class="lg:col-span-7 glass-card p-6 sm:p-7 rounded-3xl space-y-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">FINRA AI Market Radar</span>
                    <h3 class="text-xl font-extrabold text-white tracking-tight">Indeks Sentimen Pasar (Fear & Greed)</h3>
                </div>
                <div class="px-3.5 py-1.5 rounded-xl font-bold text-xs uppercase tracking-wider bg-{{ $marketAnalysis['sentiment']['badge_color'] }}-500/20 text-{{ $marketAnalysis['sentiment']['badge_color'] }}-400 border border-{{ $marketAnalysis['sentiment']['badge_color'] }}-500/30 flex items-center gap-2">
                    <i class="fa-solid {{ $marketAnalysis['sentiment']['icon'] }}"></i>
                    <span>{{ $marketAnalysis['sentiment']['label'] }}</span>
                </div>
            </div>

            <!-- Sentiment Gauge Visual Bar -->
            <div class="space-y-2">
                <div class="flex items-center justify-between text-xs font-mono">
                    <span class="text-rose-400 font-bold">0 (Extreme Fear)</span>
                    <span class="text-xl font-black text-white font-mono">{{ $marketAnalysis['sentiment']['score'] }} / 100</span>
                    <span class="text-emerald-400 font-bold">100 (Extreme Greed)</span>
                </div>
                <!-- Gradient Meter -->
                <div class="w-full h-3 rounded-full bg-slate-900 border border-white/10 relative overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-rose-500 via-amber-500 via-blue-500 to-emerald-500 rounded-full" style="width: 100%"></div>
                    <!-- Indicator marker -->
                    <div class="absolute top-0 bottom-0 w-2.5 bg-white shadow-md border border-slate-950 rounded-full" style="left: calc({{ $marketAnalysis['sentiment']['score'] }}% - 5px)"></div>
                </div>
            </div>

            <p class="text-xs text-slate-300 leading-relaxed bg-slate-900/60 p-3.5 rounded-2xl border border-white/5">
                <i class="fa-solid fa-robot text-emerald-400 mr-1.5"></i>
                {{ $marketAnalysis['sentiment']['summary'] }}
            </p>
        </div>

        <!-- Macroeconomic Pulse (5 Cols) -->
        <div class="lg:col-span-5 glass-card p-6 sm:p-7 rounded-3xl space-y-4 flex flex-col justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pilar Makroekonomi RI</span>
                <h3 class="text-lg font-bold text-white tracking-tight">Kondisi Makro & Suku Bunga Acuan</h3>
            </div>

            <div class="space-y-2.5 text-xs">
                <div class="p-3 rounded-xl bg-slate-900/60 border border-white/5 flex items-center justify-between">
                    <span class="text-slate-300 flex items-center gap-2">
                        <i class="fa-solid fa-landmark text-emerald-400"></i>
                        <span>Suku Bunga Acuan BI-Rate:</span>
                    </span>
                    <span class="font-bold text-emerald-400 font-mono text-sm">{{ $marketAnalysis['market_data']['macro']['bi_rate'] }}%</span>
                </div>
                <div class="p-3 rounded-xl bg-slate-900/60 border border-white/5 flex items-center justify-between">
                    <span class="text-slate-300 flex items-center gap-2">
                        <i class="fa-solid fa-chart-pie text-blue-400"></i>
                        <span>Inflasi Tahunan (BPS YoY):</span>
                    </span>
                    <span class="font-bold text-blue-400 font-mono text-sm">{{ $marketAnalysis['market_data']['macro']['inflation_yoy'] }}%</span>
                </div>
                <div class="p-3 rounded-xl bg-slate-900/60 border border-white/5 flex items-center justify-between">
                    <span class="text-slate-300 flex items-center gap-2">
                        <i class="fa-solid fa-file-invoice-dollar text-purple-400"></i>
                        <span>Benchmark SBN Yield 10Y:</span>
                    </span>
                    <span class="font-bold text-purple-400 font-mono text-sm">{{ $marketAnalysis['market_data']['macro']['sbn_10y_yield'] }}%</span>
                </div>
            </div>

            <span class="text-[11px] text-slate-400 block font-medium">
                *Suku bunga tinggi menguntungkan investor SBN dan instrumen berpenghasilan tetap.
            </span>
        </div>
    </div>

    <!-- 3. AI Destination Matrix: Kemana Uang Anda Sebaiknya Dialokasikan? -->
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 text-[10px] font-bold uppercase tracking-wider mb-1">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                    <span>Analisis Pasar & Rekomendasi Sinyal AI</span>
                </div>
                <h3 class="text-xl font-extrabold text-white tracking-tight">Kemana Sebaiknya Berinvestasi Saat Ini?</h3>
                <p class="text-xs text-slate-400">Rekomendasi taktis berbasis analisis data pasar live dan dinamika suku bunga terkini</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($marketAnalysis['recommendations'] as $rec)
                <div class="glass-card p-6 rounded-3xl border border-white/10 hover:border-emerald-500/40 transition-all duration-300 flex flex-col justify-between space-y-4 group">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-1 rounded-lg text-[10px] font-extrabold uppercase tracking-wider bg-{{ $rec['signal_badge'] }}-500/20 text-{{ $rec['signal_badge'] }}-400 border border-{{ $rec['signal_badge'] }}-500/30 truncate">
                                {{ $rec['signal'] }}
                            </span>
                            <div class="flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-amber-500/10 border border-amber-500/20 text-xs font-mono font-bold text-amber-400 shrink-0 whitespace-nowrap">
                                <i class="fa-solid fa-star text-[10px]"></i>
                                <span>{{ $rec['attractiveness_score'] }}/10</span>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-xl bg-slate-900 text-emerald-400 flex items-center justify-center text-xs shrink-0 border border-white/5">
                                    <i class="fa-solid {{ $rec['icon'] }}"></i>
                                </div>
                                <h4 class="text-base font-bold text-white">{{ $rec['asset'] }}</h4>
                            </div>
                            <span class="text-xs text-emerald-400 font-mono font-bold block mt-1.5">
                                Potensi Imbal Hasil: {{ $rec['target_yield'] }}
                            </span>
                        </div>

                        <div class="p-3.5 rounded-2xl bg-slate-900/60 border border-white/5 space-y-2 text-xs">
                            <p class="text-slate-300 leading-relaxed">
                                <strong class="text-white">Analisis Pasar FINRA AI:</strong> {{ $rec['reasoning'] }}
                            </p>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-white/5 space-y-1.5 text-xs">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Saran Aksi Taktis:</span>
                        <p class="text-slate-300 font-medium leading-relaxed">{{ $rec['action_advice'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- 4. AI Executive Market Commentary -->
    <div class="glass-card p-6 sm:p-8 rounded-3xl border border-white/10 relative overflow-hidden space-y-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl gradient-brand flex items-center justify-center shadow-lg shadow-emerald-500/20">
                <i class="fa-solid fa-brain text-white text-lg"></i>
            </div>
            <div>
                <h3 class="text-lg font-bold text-white tracking-tight">Rangkuman Eksekutif FINRA AI Market Advisor</h3>
                <p class="text-xs text-slate-400">Sintesis kondisi makroekonomi untuk panduan investor ritel & mahasiswa</p>
            </div>
        </div>

        <div class="p-5 rounded-2xl bg-slate-900/60 border border-white/5 text-xs text-slate-300 leading-relaxed font-sans whitespace-pre-line">
            {{ $marketAnalysis['commentary'] }}
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════ --}}
    {{-- SECTION: Rekomendasi Spesifik FINRA AI (Saham & Reksadana)         --}}
    {{-- ═══════════════════════════════════════════════════════════════════ --}}
    <div class="space-y-6" id="specific-picks-section">

        {{-- Section Header --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-rose-500/20 text-rose-400 border border-rose-500/30 text-[10px] font-bold uppercase tracking-wider mb-1.5">
                    <i class="fa-solid fa-crosshairs"></i>
                    <span>FINRA AI — Pilihan Spesifik Berbasis Data Pasar</span>
                </div>
                <h3 class="text-xl font-extrabold text-white tracking-tight">
                    Rekomendasi Saham & Reksadana Spesifik
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">
                    Instrumen terpilih berdasarkan profil risiko
                    <span class="font-bold text-{{ $specificPicks['profile_context']['color'] }}-400 uppercase">{{ $specificPicks['profile_context']['label'] }}</span>
                    · Harga live dari Yahoo Finance (delay ~15 mnt)
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0 px-3.5 py-2 rounded-xl bg-{{ $specificPicks['profile_context']['color'] }}-500/10 border border-{{ $specificPicks['profile_context']['color'] }}-500/20 text-xs text-{{ $specificPicks['profile_context']['color'] }}-300">
                <i class="fa-solid {{ $specificPicks['profile_context']['icon'] }}"></i>
                <span>{{ $specificPicks['profile_context']['description'] }}</span>
            </div>
        </div>

        {{-- Disclaimer --}}
        <div class="flex items-start gap-2.5 p-3.5 rounded-2xl bg-amber-500/10 border border-amber-500/20 text-xs text-amber-300">
            <i class="fa-solid fa-triangle-exclamation mt-0.5 shrink-0"></i>
            <span><strong class="text-amber-200">Disclaimer:</strong> Rekomendasi ini bersifat informatif dan edukatif, bukan nasihat investasi profesional. Selalu lakukan riset mandiri (<em>due diligence</em>) sebelum berinvestasi. Pasar modal mengandung risiko kerugian.</span>
        </div>

        {{-- ── Saham Picks ──────────────────────────────────────────────────── --}}
        <div>
            <div class="flex items-center gap-2 mb-3">
                <div class="w-6 h-6 rounded-lg bg-blue-500/20 text-blue-400 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
                <h4 class="text-sm font-bold text-white uppercase tracking-wider">Pilihan Saham IDX</h4>
                <span class="text-[10px] text-slate-500 font-mono">({{ count($specificPicks['stocks']) }} saham)</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach($specificPicks['stocks'] as $stock)
                @php
                    $isUp = $stock['change_pct'] >= 0;
                    $priceColor = $isUp ? 'emerald' : 'rose';
                @endphp
                <div class="glass-card rounded-2xl border border-white/10 hover:border-blue-500/40 transition-all duration-300 overflow-hidden group flex flex-col">
                    {{-- Card Header --}}
                    <div class="p-4 pb-3 border-b border-white/5">
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold font-mono bg-blue-500/20 text-blue-300 border border-blue-500/30">{{ $stock['ticker'] }}</span>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-{{ $stock['sector_color'] }}-500/10 text-{{ $stock['sector_color'] }}-400 border border-{{ $stock['sector_color'] }}-500/20">{{ $stock['sector'] }}</span>
                                </div>
                                <h5 class="text-sm font-bold text-white mt-1.5">{{ $stock['name'] }}</h5>
                            </div>
                            {{-- Live Price --}}
                            @if($stock['price'])
                            <div class="text-right shrink-0">
                                <div class="text-base font-extrabold text-white font-mono">
                                    Rp {{ number_format($stock['price']) }}
                                </div>
                                <span class="text-[11px] font-bold font-mono {{ $isUp ? 'text-emerald-400' : 'text-rose-400' }}">
                                    {{ $isUp ? '▲' : '▼' }} {{ abs($stock['change_pct']) }}%
                                </span>
                            </div>
                            @endif
                        </div>

                        {{-- Fundamental Metrics --}}
                        <div class="grid grid-cols-3 gap-1.5 text-[10px]">
                            <div class="p-1.5 rounded-lg bg-slate-900/60 border border-white/5 text-center">
                                <div class="text-slate-400 font-bold uppercase">Div. Yield</div>
                                <div class="font-mono font-bold {{ $stock['dividend_yield'] >= 5 ? 'text-emerald-400' : 'text-slate-200' }}">
                                    {{ $stock['dividend_yield'] > 0 ? $stock['dividend_yield'].'%' : '—' }}
                                </div>
                            </div>
                            <div class="p-1.5 rounded-lg bg-slate-900/60 border border-white/5 text-center">
                                <div class="text-slate-400 font-bold uppercase">P/E Ratio</div>
                                <div class="font-mono font-bold text-slate-200">
                                    {{ $stock['pe_ratio'] ? $stock['pe_ratio'].'x' : 'N/A' }}
                                </div>
                            </div>
                            <div class="p-1.5 rounded-lg bg-slate-900/60 border border-white/5 text-center">
                                <div class="text-slate-400 font-bold uppercase">Min DCA</div>
                                <div class="font-mono font-bold text-slate-200">
                                    Rp {{ number_format($stock['dca_min'] / 1000) }}rb
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Moat --}}
                    <div class="px-4 py-2.5 border-b border-white/5 flex items-center gap-2 text-[11px]">
                        <i class="fa-solid fa-castle text-amber-400 shrink-0 text-[10px]"></i>
                        <span class="text-amber-200 font-medium">{{ $stock['moat'] }}</span>
                    </div>

                    {{-- Reason --}}
                    <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                        <div class="space-y-1.5">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                                <i class="fa-solid fa-robot text-emerald-400"></i>
                                Analisis FINRA AI
                            </span>
                            <p class="text-[11px] text-slate-300 leading-relaxed">{{ $stock['reason'] }}</p>
                        </div>

                        {{-- Market Cap & Lot Price --}}
                        <div class="flex items-center justify-between text-[10px] pt-2 border-t border-white/5">
                            <span class="text-slate-500">Market Cap: <span class="text-slate-300 font-medium">{{ $stock['market_cap'] }}</span></span>
                            @if($stock['lot_price'] > 0)
                            <span class="px-2 py-0.5 rounded-md bg-slate-900 border border-white/10 text-slate-300 font-mono font-bold">
                                1 Lot ≈ Rp {{ number_format($stock['lot_price']) }}
                            </span>
                            @endif
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        {{-- ── Reksadana Picks ──────────────────────────────────────────────── --}}
        <div>
            <div class="flex items-center gap-2 mb-3">
                <div class="w-6 h-6 rounded-lg bg-purple-500/20 text-purple-400 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-vault"></i>
                </div>
                <h4 class="text-sm font-bold text-white uppercase tracking-wider">Pilihan Reksa Dana</h4>
                <span class="text-[10px] text-slate-500 font-mono">({{ count($specificPicks['reksadana']) }} produk)</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($specificPicks['reksadana'] as $rd)
                <div class="glass-card rounded-2xl border border-white/10 hover:border-purple-500/40 transition-all duration-300 overflow-hidden flex flex-col">
                    <div class="p-4 pb-3 border-b border-white/5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-{{ $rd['type_color'] }}-500/20 text-{{ $rd['type_color'] }}-400 border border-{{ $rd['type_color'] }}-500/30">
                                    {{ $rd['type_short'] }}
                                </span>
                                <h5 class="text-sm font-bold text-white mt-1.5">{{ $rd['name'] }}</h5>
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ $rd['type'] }}</p>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="text-xs font-bold text-emerald-400 font-mono">{{ $rd['expected_return'] }}</div>
                                <div class="text-[10px] text-slate-400 mt-0.5">Expected Return</div>
                            </div>
                        </div>
                    </div>

                    <div class="px-4 py-2.5 border-b border-white/5">
                        <div class="grid grid-cols-3 gap-1.5 text-[10px]">
                            <div class="text-center">
                                <div class="text-slate-400 font-bold uppercase mb-0.5">Risiko</div>
                                <div class="text-slate-200 font-medium">{{ $rd['risk'] }}</div>
                            </div>
                            <div class="text-center border-x border-white/5">
                                <div class="text-slate-400 font-bold uppercase mb-0.5">Likuiditas</div>
                                <div class="text-slate-200 font-medium">{{ $rd['liquidity'] }}</div>
                            </div>
                            <div class="text-center">
                                <div class="text-slate-400 font-bold uppercase mb-0.5">Min. Invest</div>
                                <div class="text-emerald-400 font-bold">{{ $rd['min_invest'] }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                        <div class="space-y-1.5">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                                <i class="fa-solid fa-robot text-emerald-400"></i>
                                Analisis FINRA AI
                            </span>
                            <p class="text-[11px] text-slate-300 leading-relaxed">{{ $rd['reason'] }}</p>
                        </div>
                        <div class="flex items-center gap-1.5 text-[10px] text-slate-500 pt-2 border-t border-white/5">
                            <i class="fa-solid fa-store text-xs"></i>
                            <span>Platform: <span class="text-slate-300 font-medium">{{ $rd['platform'] }}</span></span>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    {{-- ═══════════════════════════════════════════════════════════════════ --}}

    {{-- 3 Risk Profile Selector Tabs --}}

    <div class="glass-card p-3 rounded-2xl border border-white/10 flex flex-col sm:flex-row items-center justify-between gap-3">
        <div class="flex items-center gap-2 w-full sm:w-auto">
            @foreach($plan['all_profiles'] as $key => $p)
                <a href="{{ route('investments.index', ['profile' => $key]) }}" class="flex-1 sm:flex-initial flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl font-bold text-xs uppercase tracking-wider transition-all {{ $plan['profile_key'] === $key ? 'bg-gradient-to-r from-emerald-500 to-teal-500 text-slate-950 shadow-md shadow-emerald-500/20' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    @if($key === 'konservatif') <i class="fa-solid fa-shield-halved"></i>
                    @elseif($key === 'moderat') <i class="fa-solid fa-scale-balanced"></i>
                    @else <i class="fa-solid fa-rocket"></i> @endif
                    <span>{{ $p['name'] }}</span>
                </a>
            @endforeach
        </div>

        <div class="px-4 py-1.5 rounded-xl bg-slate-900/60 text-xs text-slate-400 flex items-center gap-2 w-full sm:w-auto justify-between sm:justify-start">
            <span>Profil Aktif:</span>
            <span class="font-bold text-white uppercase">{{ $plan['profile']['name'] }} ({{ $plan['profile']['risk_level'] }})</span>
        </div>
    </div>

    <!-- Profile Overview & Asset Allocation Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

        <!-- Left: Profile Strategy & DCA Capacity (6 Cols) -->
        <div class="lg:col-span-6 glass-card p-6 sm:p-8 rounded-3xl space-y-6">
            <div class="space-y-2">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold uppercase tracking-wider bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                        {{ $plan['profile']['horizon'] }}
                    </span>
                    <span class="text-xs text-slate-400 font-mono">Estimasi Return: {{ $plan['profile']['expected_return_min'] }}% - {{ $plan['profile']['expected_return_max'] }}% / th</span>
                </div>
                <h3 class="text-xl font-extrabold text-white">{{ $plan['profile']['title'] }}</h3>
                <p class="text-xs text-slate-300 leading-relaxed">{{ $plan['profile']['description'] }}</p>
            </div>

            <!-- AI Recommended DCA Allocation Card -->
            <div class="p-5 rounded-2xl bg-gradient-to-br from-slate-900 to-slate-900/80 border border-white/10 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-white/10">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center">
                            <i class="fa-solid fa-wand-magic-sparkles text-xs"></i>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-white uppercase tracking-wider">Kapasitas Setoran Rutin (DCA)</h4>
                            <p class="text-[10px] text-slate-400">Dihitung otomatis dari surplus kas Anda</p>
                        </div>
                    </div>
                    <span class="text-base font-black text-emerald-400 font-mono">
                        Rp {{ number_format($plan['recommended_monthly_dca'], 0, ',', '.') }} / bln
                    </span>
                </div>

                <!-- Breakdown per asset -->
                <div class="space-y-2.5">
                    @foreach($plan['dca_breakdown'] as $dca)
                        <div class="flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ $dca['color'] }}"></span>
                                <span class="text-slate-300 font-medium">{{ $dca['category'] }} ({{ $dca['percentage'] }}%)</span>
                            </div>
                            <span class="text-white font-mono font-bold">
                                Rp {{ number_format($dca['monthly_amount'], 0, ',', '.') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="p-4 rounded-xl bg-blue-500/10 border border-blue-500/20 text-xs text-blue-300 flex items-start gap-2.5">
                <i class="fa-solid fa-circle-info text-blue-400 mt-0.5 shrink-0"></i>
                <span class="leading-relaxed">
                    <strong>Tips DCA (Dollar Cost Averaging):</strong> Berinvestasilah di tanggal yang sama setiap bulannya (misalnya sehari setelah gajian) tanpa memusingkan naik-turunnya grafik harga harian.
                </span>
            </div>
        </div>

        <!-- Right: Interactive Donut Allocation Chart (6 Cols) -->
        <div class="lg:col-span-6 glass-card p-6 sm:p-8 rounded-3xl space-y-6">
            <div class="flex items-center justify-between pb-4 border-b border-white/10">
                <div>
                    <h3 class="text-base font-bold text-white">Distribusi Alokasi Aset Ideal</h3>
                    <p class="text-xs text-slate-400">Komposisi seimbang untuk meminimalkan risiko portofolio</p>
                </div>
                <span class="px-2.5 py-1 text-xs font-bold font-mono rounded-lg bg-slate-900 border border-white/5 text-emerald-400">
                    100% Total
                </span>
            </div>

            <div class="relative h-64 w-full flex items-center justify-center">
                <canvas id="assetAllocationChart"></canvas>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-2">
                @foreach($plan['profile']['allocations'] as $alloc)
                    <div class="p-3 rounded-xl bg-slate-900/60 border border-white/5 flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center text-xs shrink-0" style="background-color: {{ $alloc['color'] }}20; color: {{ $alloc['color'] }}">
                            <i class="fa-solid {{ $alloc['icon'] }}"></i>
                        </div>
                        <div class="overflow-hidden">
                            <span class="text-xs font-bold text-white block truncate">{{ $alloc['category'] }}</span>
                            <span class="text-[11px] text-slate-400 font-mono font-semibold">{{ $alloc['percentage'] }}% Porsi</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Compound Interest Calculator & Trajectory Growth -->
    <div class="glass-card p-6 sm:p-8 rounded-3xl space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-white/10">
            <div>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-purple-500/20 text-purple-400 border border-purple-500/30 text-[10px] font-bold uppercase tracking-wider mb-1">
                    <i class="fa-solid fa-chart-line"></i>
                    <span>Kalkulator Bunga Berbunga</span>
                </div>
                <h3 class="text-xl font-extrabold text-white">Simulasi Pertumbuhan Modal Jangka Panjang</h3>
                <p class="text-xs text-slate-400">Lihat seberapa besar akumulasi modal Anda tumbuh berkat efek compound interest</p>
            </div>

            <!-- Growth Multiple Badge -->
            <div class="p-3 rounded-2xl bg-slate-900/80 border border-white/10 flex items-center gap-3 shrink-0">
                <div class="w-10 h-10 rounded-xl bg-purple-500/20 text-purple-400 flex items-center justify-center">
                    <i class="fa-solid fa-sparkles text-lg"></i>
                </div>
                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-400 block tracking-wider">Kelipatan Modal</span>
                    <span class="text-lg font-black text-white font-mono" id="displayGrowthMultiple">{{ $plan['projection']['profit_multiple'] }}x Lipat</span>
                </div>
            </div>
        </div>

        <!-- 4 Stats Outputs -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-4 rounded-2xl bg-slate-900/60 border border-white/5 space-y-1">
                <span class="text-[11px] font-bold uppercase text-slate-400 tracking-wider">Nilai Portofolio Akhir</span>
                <h4 class="text-xl font-black text-emerald-400 font-mono" id="displayFinalBalance">
                    Rp {{ number_format($plan['projection']['final_balance'], 0, ',', '.') }}
                </h4>
            </div>

            <div class="p-4 rounded-2xl bg-slate-900/60 border border-white/5 space-y-1">
                <span class="text-[11px] font-bold uppercase text-slate-400 tracking-wider">Total Modal Disetor</span>
                <h4 class="text-xl font-black text-blue-400 font-mono" id="displayTotalInvested">
                    Rp {{ number_format($plan['projection']['total_invested'], 0, ',', '.') }}
                </h4>
            </div>

            <div class="p-4 rounded-2xl bg-slate-900/60 border border-white/5 space-y-1">
                <span class="text-[11px] font-bold uppercase text-slate-400 tracking-wider">Profit Bunga Berbunga</span>
                <h4 class="text-xl font-black text-purple-400 font-mono" id="displayTotalProfit">
                    Rp {{ number_format($plan['projection']['total_profit'], 0, ',', '.') }}
                </h4>
            </div>

            <div class="p-4 rounded-2xl bg-slate-900/60 border border-white/5 space-y-1">
                <span class="text-[11px] font-bold uppercase text-slate-400 tracking-wider">Durasi Investasi</span>
                <h4 class="text-xl font-black text-white font-mono" id="displayDuration">
                    {{ $plan['projection']['years'] }} Tahun ({{ $plan['projection']['annual_rate'] }}%/th)
                </h4>
            </div>
        </div>

        <!-- Simulator Sliders + Chart Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start pt-2">

            <!-- Sliders (5 Cols) -->
            <div class="lg:col-span-5 space-y-5 p-5 rounded-2xl bg-slate-900/40 border border-white/5">
                <!-- Modal Awal -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between text-xs">
                        <label class="font-semibold text-slate-300">Modal Awal Investasi</label>
                        <span class="font-mono font-bold text-emerald-400" id="labelInitCapital">
                            Rp {{ number_format($plan['projection']['initial_amount'], 0, ',', '.') }}
                        </span>
                    </div>
                    <input type="range" id="inputInitCapital" min="0" max="100000000" step="1000000" value="{{ $plan['projection']['initial_amount'] }}" class="w-full accent-emerald-500 cursor-pointer">
                </div>

                <!-- Setoran Bulanan -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between text-xs">
                        <label class="font-semibold text-slate-300">Setoran Rutin Bulanan (DCA)</label>
                        <span class="font-mono font-bold text-emerald-400" id="labelMonthlyDca">
                            Rp {{ number_format($plan['projection']['monthly_contribution'], 0, ',', '.') }}
                        </span>
                    </div>
                    <input type="range" id="inputMonthlyDca" min="500000" max="20000000" step="250000" value="{{ $plan['projection']['monthly_contribution'] }}" class="w-full accent-emerald-500 cursor-pointer">
                </div>

                <!-- Return Tahunan -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between text-xs">
                        <label class="font-semibold text-slate-300">Estimasi Return Tahunan (%/th)</label>
                        <span class="font-mono font-bold text-purple-400" id="labelAnnualReturn">
                            {{ $plan['projection']['annual_rate'] }}%
                        </span>
                    </div>
                    <input type="range" id="inputAnnualReturn" min="5" max="25" step="0.5" value="{{ $plan['projection']['annual_rate'] }}" class="w-full accent-purple-500 cursor-pointer">
                </div>

                <!-- Jangka Waktu -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between text-xs">
                        <label class="font-semibold text-slate-300">Jangka Waktu (Tahun)</label>
                        <span class="font-mono font-bold text-blue-400" id="labelYears">
                            {{ $plan['projection']['years'] }} Tahun
                        </span>
                    </div>
                    <input type="range" id="inputYears" min="1" max="30" step="1" value="{{ $plan['projection']['years'] }}" class="w-full accent-blue-500 cursor-pointer">
                </div>
            </div>

            <!-- Compound Chart (7 Cols) -->
            <div class="lg:col-span-7 space-y-3">
                <div class="relative h-72 w-full">
                    <canvas id="compoundGrowthChart"></canvas>
                </div>
                <p class="text-[11px] text-slate-400 text-center font-mono">
                    Grafik membandingkan akumulasi uang yang Anda setor (Biru) vs Total Hasil Akhir Portofolio (Hijau)
                </p>
            </div>
        </div>
    </div>

    <!-- 5. Eugene Fama & Kenneth French Five-Factor Quantitative Investing Engine -->
    <div id="famaFrenchSection" class="glass-card p-6 sm:p-8 rounded-3xl border border-white/10 space-y-6 relative overflow-hidden">
        <div class="absolute -right-20 -bottom-20 w-80 h-80 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -left-20 -top-20 w-80 h-80 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-5 border-b border-white/10">
            <div>
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-500/20 text-indigo-400 border border-indigo-500/30 text-[11px] font-extrabold uppercase tracking-wider mb-2">
                    <i class="fa-solid fa-award"></i>
                    <span>Quantitative Nobel Prize Model (Eugene Fama & Kenneth French, 2015)</span>
                </div>
                <h3 class="text-2xl font-black text-white tracking-tight flex items-center gap-2.5">
                    <span>FINRA Smart Beta Factor Investing Engine</span>
                    <span class="px-2.5 py-0.5 rounded-md text-xs font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">Institutional Grade</span>
                </h3>
                <p class="text-xs text-slate-300 max-w-3xl leading-relaxed mt-1">
                    Melampaui analisis profil risiko konvensional. Portofolio Anda didiagnosis melalui 5 faktor premi risiko sistematis: <strong class="text-white">Market Beta (MKT)</strong>, <strong class="text-white">Size (SMB)</strong>, <strong class="text-white">Value (HML)</strong>, <strong class="text-white">Quality Profitability (RMW)</strong>, dan <strong class="text-white">Investment Discipline (CMA)</strong>.
                </p>
            </div>

            <!-- Archetype Selector Badges -->
            <div class="flex items-center gap-2 shrink-0">
                <span class="text-xs text-slate-400 hidden sm:inline">Archetype:</span>
                <div class="px-4 py-2 rounded-2xl bg-slate-900/90 border border-white/10 text-xs font-bold text-emerald-400 font-mono">
                    {{ $factorEvaluation['archetype']['name'] }}
                </div>
            </div>
        </div>

        <!-- 5-Factor Definitions Strip -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            @foreach($factorEvaluation['factor_definitions'] as $fKey => $f)
                <div class="p-4 rounded-2xl bg-slate-900/60 border border-white/5 space-y-2 hover:border-white/20 transition">
                    <div class="flex items-center justify-between">
                        <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-{{ $f['badge'] }}-500/20 text-{{ $f['badge'] }}-400 border border-{{ $f['badge'] }}-500/30">
                            {{ $f['acronym'] }}
                        </span>
                        <i class="fa-solid {{ $f['icon'] }} text-xs text-slate-400"></i>
                    </div>
                    <div>
                        <h5 class="text-xs font-bold text-white">{{ $f['title'] }}</h5>
                        <p class="text-[11px] text-slate-400 line-clamp-2 mt-1 leading-normal">{{ $f['practical_meaning'] }}</p>
                    </div>
                    <div class="pt-2 border-t border-white/5 flex items-center justify-between text-[11px] font-mono">
                        <span class="text-slate-500">Bobot Faktor:</span>
                        <span class="font-bold text-white">{{ $factorEvaluation['archetype']['factors'][$fKey] ?? 0.5 }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Grid: Radar Spider Chart + Factor Diagnosis & Allocations -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start pt-2">
            <!-- Left: Radar Spider Chart (5 Cols) -->
            <div class="lg:col-span-5 p-6 rounded-3xl bg-slate-900/70 border border-white/10 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-bold text-white">Radar Eksposur 5-Faktor</h4>
                        <p class="text-[11px] text-slate-400">Profil sensitivitas portofolio terhadap premi pasar</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-mono font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">
                        Spider Chart
                    </span>
                </div>

                <div class="relative h-64 w-full flex items-center justify-center">
                    <canvas id="factorRadarChart"></canvas>
                </div>

                <div class="p-3.5 rounded-2xl bg-slate-950/60 border border-white/5 text-xs text-slate-300 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Kapasitas Risiko Riil (Runway & Surplus):</span>
                        <span class="font-bold text-emerald-400 font-mono">{{ $factorEvaluation['financial_context']['capacity_score'] }}/100</span>
                    </div>
                    <p class="text-[11px] text-slate-400">
                        Runway Anda saat ini sebesar <strong>{{ $factorEvaluation['financial_context']['runway_months'] }} bulan</strong> mendukung strategi akumulasi faktor secara konsisten tanpa risiko likuiditas.
                    </p>
                </div>
            </div>

            <!-- Right: Archetype Selection, Tilts & Factor Allocations (7 Cols) -->
            <div class="lg:col-span-7 space-y-6">
                <!-- Select Archetype Pills -->
                <div class="space-y-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Pilih Strategi Smart Beta:</span>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach($factorEvaluation['all_archetypes'] as $aKey => $arch)
                            <a href="{{ route('investments.index', ['profile' => $plan['profile_key'], 'archetype' => $aKey]) }}#famaFrenchSection" 
                               class="p-3 rounded-2xl border text-center transition flex flex-col justify-between {{ $factorEvaluation['archetype_key'] === $aKey ? 'bg-indigo-600/30 border-indigo-500 text-white shadow-lg shadow-indigo-500/20' : 'bg-slate-900/60 border-white/5 text-slate-400 hover:text-white hover:bg-slate-800' }}">
                                <span class="text-xs font-bold block truncate">{{ $arch['name'] }}</span>
                                <span class="text-[10px] font-mono text-emerald-400 font-bold mt-1">CAGR {{ $arch['expected_cagr'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <!-- Active Archetype Description Card -->
                <div class="p-5 rounded-2xl bg-slate-900/60 border border-white/10 space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="text-base font-extrabold text-white">{{ $factorEvaluation['archetype']['name'] }}</h4>
                        <span class="px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                            Ekspektasi Return: {{ $factorEvaluation['archetype']['expected_cagr'] }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-300 leading-relaxed">{{ $factorEvaluation['archetype']['description'] }}</p>
                    <div class="text-[11px] text-indigo-300 flex items-center gap-1.5 pt-1">
                        <i class="fa-solid fa-bullseye"></i>
                        <span><strong>Ideal untuk:</strong> {{ $factorEvaluation['archetype']['ideal_for'] }}</span>
                    </div>
                </div>

                <!-- Factor Portfolio Allocation Breakdown -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-400">Alokasi Portofolio Berbasis Faktor:</h5>
                        <span class="text-xs font-mono text-slate-400">Kapasitas DCA: <strong class="text-emerald-400">{{ $factorEvaluation['financial_context']['recommended_monthly_dca_fmt'] }}/bln</strong></span>
                    </div>

                    <div class="space-y-2.5">
                        @foreach($factorEvaluation['dca_allocations'] as $fAlloc)
                            <div class="p-3.5 rounded-2xl bg-slate-900/60 border border-white/5 hover:border-white/15 transition flex items-center justify-between gap-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl flex items-center justify-center text-xs shrink-0" style="background-color: {{ $fAlloc['color'] }}20; color: {{ $fAlloc['color'] }}">
                                        <i class="fa-solid {{ $fAlloc['icon'] }}"></i>
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-bold text-white">{{ $fAlloc['category'] }}</span>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-white/10 text-slate-300">{{ $fAlloc['percentage'] }}%</span>
                                        </div>
                                        <span class="text-[11px] text-slate-400 block">{{ $fAlloc['note'] }}</span>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="text-xs font-bold font-mono text-white block">{{ $fAlloc['monthly_amount_fmt'] }}</span>
                                    <span class="text-[10px] text-slate-400 font-mono">per bulan</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Official OJK Regulated Instruments Catalog -->
    <div class="space-y-5">
        <div>
            <h3 class="text-lg font-bold text-white tracking-tight">Katalog Instrumen Investasi Resmi di Indonesia</h3>
            <p class="text-xs text-slate-400">Pilihan instrumen legal, terdaftar, dan diawasi oleh OJK & Bank Indonesia</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($plan['instruments'] as $inst)
                <div class="glass-card p-5 rounded-2xl border border-white/5 hover:border-emerald-500/30 transition-all duration-300 flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-slate-800 text-slate-300">
                                {{ $inst['type'] }}
                            </span>
                            <div class="w-8 h-8 rounded-lg bg-emerald-500/15 text-emerald-400 flex items-center justify-center text-xs">
                                <i class="fa-solid {{ $inst['icon'] }}"></i>
                            </div>
                        </div>

                        <div>
                            <h4 class="text-base font-bold text-white">{{ $inst['name'] }}</h4>
                            <span class="text-xs text-emerald-400 font-mono font-bold block mt-1">
                                Imbal Hasil: {{ $inst['expected_yield'] }}
                            </span>
                        </div>

                        <div class="space-y-1.5 text-xs text-slate-400 pt-2 border-t border-white/5">
                            <div class="flex items-center justify-between">
                                <span>Tingkat Risiko:</span>
                                <span class="font-bold text-white">{{ $inst['risk'] }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span>Pajak Hasil:</span>
                                <span class="font-medium text-slate-300">{{ $inst['tax'] }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span>Minimal Mulai:</span>
                                <span class="font-mono text-slate-200">{{ $inst['min_investment'] }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-white/5">
                        <span class="text-[11px] text-slate-400 block mb-1 font-semibold">Platform Resmi:</span>
                        <p class="text-xs text-slate-300 font-medium">{{ $inst['recommended_platforms'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

</div>

<!-- Risk Profile Assessment Modal -->
<div id="riskQuizModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-md" onclick="closeModal('riskQuizModal')"></div>
    <div class="relative w-full max-w-lg glass-card rounded-3xl shadow-2xl overflow-hidden border border-white/10 z-10 animate-fade-in">
        <div class="px-6 py-4 border-b border-white/10 flex items-center justify-between bg-slate-900/60">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-xl bg-blue-500/20 text-blue-400 flex items-center justify-center">
                    <i class="fa-solid fa-clipboard-question text-sm"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-white">Tes Profil Risiko Cepat</h3>
                    <p class="text-xs text-slate-400">Jawab 3 pertanyaan singkat untuk menentukan gaya investasi Anda</p>
                </div>
            </div>
            <button type="button" onclick="closeModal('riskQuizModal')" class="text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="quizForm" onsubmit="evaluateQuiz(event)" class="p-6 space-y-5">
            <!-- Q1 -->
            <div class="space-y-2">
                <label class="text-xs font-bold text-slate-300 block">1. Berapa lama horizon waktu Anda berinvestasi?</label>
                <div class="space-y-1.5 text-xs">
                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-slate-900/60 border border-white/5 hover:border-emerald-500/40 cursor-pointer">
                        <input type="radio" name="q1" value="1" required class="accent-emerald-500">
                        <span>Kurang dari 2 tahun (Horizon pendek)</span>
                    </label>
                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-slate-900/60 border border-white/5 hover:border-emerald-500/40 cursor-pointer">
                        <input type="radio" name="q1" value="2" class="accent-emerald-500">
                        <span>3 sampai 5 tahun (Horizon menengah)</span>
                    </label>
                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-slate-900/60 border border-white/5 hover:border-emerald-500/40 cursor-pointer">
                        <input type="radio" name="q1" value="3" class="accent-emerald-500">
                        <span>Lebih dari 5 tahun (Horizon panjang)</span>
                    </label>
                </div>
            </div>

            <!-- Q2 -->
            <div class="space-y-2">
                <label class="text-xs font-bold text-slate-300 block">2. Apa reaksi Anda jika portofolio turun 15% dalam 1 bulan karena kondisi pasar?</label>
                <div class="space-y-1.5 text-xs">
                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-slate-900/60 border border-white/5 hover:border-emerald-500/40 cursor-pointer">
                        <input type="radio" name="q2" value="1" required class="accent-emerald-500">
                        <span>Panik dan segera mencairkan sisa dana</span>
                    </label>
                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-slate-900/60 border border-white/5 hover:border-emerald-500/40 cursor-pointer">
                        <input type="radio" name="q2" value="2" class="accent-emerald-500">
                        <span>Tetap tenang dan menunggu pasar pulih kembali</span>
                    </label>
                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-slate-900/60 border border-white/5 hover:border-emerald-500/40 cursor-pointer">
                        <input type="radio" name="q2" value="3" class="accent-emerald-500">
                        <span>Memanfaatkan harga diskon untuk membeli lebih banyak lagi</span>
                    </label>
                </div>
            </div>

            <!-- Q3 -->
            <div class="space-y-2">
                <label class="text-xs font-bold text-slate-300 block">3. Apa prioritas utama Anda dalam berinvestasi?</label>
                <div class="space-y-1.5 text-xs">
                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-slate-900/60 border border-white/5 hover:border-emerald-500/40 cursor-pointer">
                        <input type="radio" name="q3" value="1" required class="accent-emerald-500">
                        <span>Keamanan nilai modal utama tidak boleh berkurang sama sekali</span>
                    </label>
                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-slate-900/60 border border-white/5 hover:border-emerald-500/40 cursor-pointer">
                        <input type="radio" name="q3" value="2" class="accent-emerald-500">
                        <span>Pertumbuhan seimbang mengalahkan inflasi dengan risiko wajar</span>
                    </label>
                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-slate-900/60 border border-white/5 hover:border-emerald-500/40 cursor-pointer">
                        <input type="radio" name="q3" value="3" class="accent-emerald-500">
                        <span>Maksimalisasi capital gain tinggi meski fluktuasi tajam</span>
                    </label>
                </div>
            </div>

            <div class="pt-2 flex items-center justify-end gap-3">
                <button type="button" onclick="closeModal('riskQuizModal')" class="px-4 py-2.5 rounded-xl bg-slate-800 text-slate-300 text-xs font-semibold hover:bg-slate-700">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-blue-500 to-indigo-600 text-white text-xs font-bold shadow-md hover:brightness-110">
                    Lihat Rekomendasi Profil
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const allocationData = @json($plan['profile']['allocations']);
    const projectionData = @json($plan['projection']['chart_data']);

    let allocChart = null;
    let growthChart = null;

    function initAllocationChart() {
        const ctx = document.getElementById('assetAllocationChart').getContext('2d');
        if (allocChart) allocChart.destroy();

        allocChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: allocationData.map(a => a.category),
                datasets: [{
                    data: allocationData.map(a => a.percentage),
                    backgroundColor: allocationData.map(a => a.color),
                    borderColor: 'rgba(15, 23, 42, 0.8)',
                    borderWidth: 3,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.95)',
                        padding: 10,
                        callbacks: {
                            label: function(context) {
                                return context.label + ': ' + context.raw + '%';
                            }
                        }
                    }
                },
                cutout: '70%'
            }
        });
    }

    function initGrowthChart(data) {
        const ctx = document.getElementById('compoundGrowthChart').getContext('2d');
        const isLight = document.documentElement.classList.contains('light');
        const textColor = isLight ? '#475569' : '#94a3b8';
        const gridColor = isLight ? 'rgba(0, 0, 0, 0.05)' : 'rgba(255, 255, 255, 0.05)';

        if (growthChart) growthChart.destroy();

        growthChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: 'Total Nilai Portofolio',
                        data: data.balance,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.15)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 3,
                        pointRadius: 2,
                    },
                    {
                        label: 'Modal Disetor Pribadi',
                        data: data.invested,
                        borderColor: '#3b82f6',
                        borderDash: [5, 5],
                        fill: false,
                        tension: 0.2,
                        borderWidth: 2,
                        pointRadius: 0,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.95)',
                        padding: 12,
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': Rp ' + new Intl.NumberFormat('id-ID').format(context.raw);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: gridColor },
                        ticks: { color: textColor, font: { size: 10 } }
                    },
                    y: {
                        grid: { color: gridColor },
                        ticks: {
                            color: textColor,
                            font: { size: 10 },
                            callback: function(val) {
                                if (val >= 1000000000) return (val / 1000000000).toFixed(1) + ' M';
                                if (val >= 1000000) return (val / 1000000).toFixed(0) + ' Jt';
                                return val;
                            }
                        }
                    }
                }
            }
        });
    }

    // Compound simulator slider events
    document.getElementById('inputInitCapital').addEventListener('input', function(e) {
        document.getElementById('labelInitCapital').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(e.target.value);
        debounceSimulate();
    });

    document.getElementById('inputMonthlyDca').addEventListener('input', function(e) {
        document.getElementById('labelMonthlyDca').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(e.target.value);
        debounceSimulate();
    });

    document.getElementById('inputAnnualReturn').addEventListener('input', function(e) {
        document.getElementById('labelAnnualReturn').textContent = e.target.value + '%';
        debounceSimulate();
    });

    document.getElementById('inputYears').addEventListener('input', function(e) {
        document.getElementById('labelYears').textContent = e.target.value + ' Tahun';
        debounceSimulate();
    });

    let simTimer = null;
    function debounceSimulate() {
        clearTimeout(simTimer);
        simTimer = setTimeout(runSimulation, 300);
    }

    async function runSimulation() {
        const payload = {
            initial_amount: document.getElementById('inputInitCapital').value,
            monthly_contribution: document.getElementById('inputMonthlyDca').value,
            annual_rate: document.getElementById('inputAnnualReturn').value,
            years: document.getElementById('inputYears').value,
        };

        try {
            const res = await fetch("{{ route('investments.simulate') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });

            const json = await res.json();
            if (json.status === 'success') {
                const d = json.data;
                const fmt = (n) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(n));

                document.getElementById('displayFinalBalance').textContent = fmt(d.final_balance);
                document.getElementById('displayTotalInvested').textContent = fmt(d.total_invested);
                document.getElementById('displayTotalProfit').textContent = fmt(d.total_profit);
                document.getElementById('displayDuration').textContent = d.years + ' Tahun (' + d.annual_rate + '%/th)';
                document.getElementById('displayGrowthMultiple').textContent = d.profit_multiple + 'x Lipat';

                initGrowthChart(d.chart_data);
            }
        } catch (err) {
            console.error('Error running simulation:', err);
        }
    }

    // Risk Quiz Form Handler
    function evaluateQuiz(e) {
        e.preventDefault();
        const q1 = parseInt(document.querySelector('input[name="q1"]:checked')?.value || 1);
        const q2 = parseInt(document.querySelector('input[name="q2"]:checked')?.value || 1);
        const q3 = parseInt(document.querySelector('input[name="q3"]:checked')?.value || 1);

        const totalScore = q1 + q2 + q3;
        let recommendedProfile = 'moderat';

        if (totalScore <= 4) {
            recommendedProfile = 'konservatif';
        } else if (totalScore >= 7) {
            recommendedProfile = 'agresif';
        }

        window.location.href = "{{ route('investments.index') }}?profile=" + recommendedProfile;
    }

    // Fama-French Factor Radar Chart
    let factorRadarChart = null;
    const radarData = @json($factorEvaluation['radar_data']);

    function initFactorRadarChart() {
        const ctx = document.getElementById('factorRadarChart');
        if (!ctx) return;

        if (factorRadarChart) {
            factorRadarChart.destroy();
        }

        const isLight = document.documentElement.classList.contains('light');
        const gridColor = isLight ? 'rgba(15, 23, 42, 0.14)' : 'rgba(255, 255, 255, 0.1)';
        const labelColor = isLight ? '#1e293b' : '#94a3b8';
        const pointColor = '#6366f1';

        factorRadarChart = new Chart(ctx, {
            type: 'radar',
            data: {
                labels: radarData.labels,
                datasets: [{
                    label: 'Skor Sensitivitas Faktor (0-100)',
                    data: radarData.scores,
                    fill: true,
                    backgroundColor: 'rgba(99, 102, 241, 0.25)',
                    borderColor: '#6366f1',
                    pointBackgroundColor: '#818cf8',
                    pointBorderColor: '#ffffff',
                    pointHoverBackgroundColor: '#ffffff',
                    pointHoverBorderColor: '#6366f1',
                    borderWidth: 2,
                    pointRadius: 4,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    r: {
                        angleLines: { color: gridColor },
                        grid: { color: gridColor },
                        pointLabels: {
                            color: labelColor,
                            font: { size: 10, weight: 'bold' }
                        },
                        ticks: {
                            display: false,
                            stepSize: 20,
                            max: 100,
                            min: 0
                        },
                        suggestedMin: 0,
                        suggestedMax: 100
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#ffffff',
                        bodyColor: '#cbd5e1',
                        borderColor: '#334155',
                        borderWidth: 1,
                        callbacks: {
                            label: function(context) {
                                return ' Skor Eksposur: ' + context.parsed.r + ' / 100';
                            }
                        }
                    }
                }
            }
        });
    }

    // Re-adapt charts on theme change
    window.addEventListener('finra-theme-changed', () => {
        initAllocationChart();
        if (growthChart) {
            initGrowthChart(growthChart.data);
        }
        initFactorRadarChart();
    });

    document.addEventListener('DOMContentLoaded', () => {
        initAllocationChart();
        initGrowthChart(projectionData);
        initFactorRadarChart();
    });
</script>
@endpush
