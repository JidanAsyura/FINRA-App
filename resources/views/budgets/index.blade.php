@extends('layouts.app')

@php
    $headerTitle = 'Rekomendasi Anggaran (Budgeting) Cerdas';
@endphp

@section('content')
<div class="space-y-6">

    <!-- Header & Period Filter -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-white/5">
        <div>
            <h2 class="text-2xl font-extrabold text-white tracking-tight flex items-center gap-2">
                <span>Alokasi Anggaran Cerdas</span>
                <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-teal-500/15 text-teal-400 border border-teal-500/30">Aturan 50 / 30 / 20</span>
            </h2>
            <p class="text-xs text-slate-400 mt-0.5">Optimasi alokasi dana bulanan berdasarkan pendapatan, riwayat belanja, dan target tabungan</p>
        </div>

        <form method="GET" action="{{ route('budgets.index') }}" class="flex items-center gap-2">
            <label class="text-xs text-slate-400 font-medium">Periode:</label>
            <input type="month" name="month" value="{{ $selectedMonth }}" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl bg-slate-900 border border-white/10 text-white text-xs font-mono focus:outline-none focus:border-emerald-500">
        </form>
    </div>

    <!-- 50/30/20 Rule Analysis Section -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <!-- Needs (50%) -->
        <div class="glass-card p-5 rounded-2xl relative border-t-4 border-t-cyan-500">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-cyan-400">1. Kebutuhan Pokok (Needs)</span>
                <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-cyan-500/20 text-cyan-300 font-bold">Ideal 50%</span>
            </div>
            <div class="text-2xl font-black text-white font-mono mt-1">
                {{ $budgetRuleAnalysis['actual']['needs_percent'] }}%
            </div>
            <div class="text-xs text-slate-400 mt-1">
                Terpakai: <span class="text-white font-mono font-bold">Rp {{ number_format($budgetRuleAnalysis['actual']['needs'], 0, ',', '.') }}</span>
                <span class="text-slate-500 block">Batas Ideal: Rp {{ number_format($budgetRuleAnalysis['ideal']['needs'], 0, ',', '.') }}</span>
            </div>
            <div class="w-full bg-slate-900 rounded-full h-2 overflow-hidden mt-3">
                <div class="h-2 rounded-full {{ $budgetRuleAnalysis['actual']['needs_percent'] > 50 ? 'bg-amber-500' : 'bg-cyan-500' }}" style="width: {{ min(100, $budgetRuleAnalysis['actual']['needs_percent']) }}%"></div>
            </div>
            <p class="text-[11px] text-slate-400 mt-2.5">
                Makanan pokok, utilitas/listrik, transportasi kerja, dan kesehatan.
            </p>
        </div>

        <!-- Wants (30%) -->
        <div class="glass-card p-5 rounded-2xl relative border-t-4 border-t-purple-500">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-purple-400">2. Keinginan & Gaya Hidup (Wants)</span>
                <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-purple-500/20 text-purple-300 font-bold">Ideal 30%</span>
            </div>
            <div class="text-2xl font-black text-white font-mono mt-1">
                {{ $budgetRuleAnalysis['actual']['wants_percent'] }}%
            </div>
            <div class="text-xs text-slate-400 mt-1">
                Terpakai: <span class="text-white font-mono font-bold">Rp {{ number_format($budgetRuleAnalysis['actual']['wants'], 0, ',', '.') }}</span>
                <span class="text-slate-500 block">Batas Ideal: Rp {{ number_format($budgetRuleAnalysis['ideal']['wants'], 0, ',', '.') }}</span>
            </div>
            <div class="w-full bg-slate-900 rounded-full h-2 overflow-hidden mt-3">
                <div class="h-2 rounded-full {{ $budgetRuleAnalysis['actual']['wants_percent'] > 30 ? 'bg-rose-500' : 'bg-purple-500' }}" style="width: {{ min(100, $budgetRuleAnalysis['actual']['wants_percent']) }}%"></div>
            </div>
            <p class="text-[11px] text-slate-400 mt-2.5">
                Hiburan, langganan digital, nongkrong, belanja pakaian, hobi.
            </p>
        </div>

        <!-- Savings (20%) -->
        <div class="glass-card p-5 rounded-2xl relative border-t-4 border-t-emerald-500">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-400">3. Tabungan & Investasi (Savings)</span>
                <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 font-bold">Ideal 20%</span>
            </div>
            <div class="text-2xl font-black text-white font-mono mt-1">
                {{ $budgetRuleAnalysis['actual']['savings_percent'] }}%
            </div>
            <div class="text-xs text-slate-400 mt-1">
                Teralokasi: <span class="text-white font-mono font-bold">Rp {{ number_format($budgetRuleAnalysis['actual']['savings'], 0, ',', '.') }}</span>
                <span class="text-slate-500 block">Target Minimal: Rp {{ number_format($budgetRuleAnalysis['ideal']['savings'], 0, ',', '.') }}</span>
            </div>
            <div class="w-full bg-slate-900 rounded-full h-2 overflow-hidden mt-3">
                <div class="h-2 rounded-full {{ $budgetRuleAnalysis['actual']['savings_percent'] >= 20 ? 'bg-emerald-500' : 'bg-amber-500' }}" style="width: {{ min(100, $budgetRuleAnalysis['actual']['savings_percent']) }}%"></div>
            </div>
            <p class="text-[11px] text-slate-400 mt-2.5">
                Dana darurat, investasi reksadana/saham, dan pelunasan utang.
            </p>
        </div>
    </div>

    <!-- AI Insights & 1-Click Smart Recommendation Apply -->
    <div class="glass-card p-6 rounded-2xl border border-teal-500/20 bg-gradient-to-r from-teal-950/30 via-slate-900/60 to-emerald-950/30 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
        <div class="space-y-2 max-w-2xl">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-teal-500/20 text-teal-400 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                </span>
                <h3 class="text-base font-bold text-white">Rekomendasi Anggaran Adaptif FINRA AI</h3>
            </div>
            <p class="text-xs text-slate-300 leading-relaxed">
                FINRA telah mengkalkulasi batas anggaran optimal per pos pengeluaran berdasarkan pendapatan bulanan
                (Rp {{ number_format($budgetRuleAnalysis['income'], 0, ',', '.') }}) serta riwayat tren belanja Anda.
            </p>
            <div class="flex flex-wrap gap-2 pt-1">
                @foreach($budgetRuleAnalysis['recommendations'] as $rec)
                    <div class="text-xs px-3 py-1.5 rounded-xl border border-white/10 bg-slate-900/80 text-slate-300 flex items-start gap-2">
                        <i class="fa-solid fa-circle-info text-teal-400 text-xs mt-0.5"></i>
                        <span>{{ $rec['text'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <form action="{{ route('budgets.apply-recommendations') }}" method="POST" class="shrink-0 self-end lg:self-center">
            @csrf
            <input type="hidden" name="period_month" value="{{ $selectedMonth }}">
            <button type="submit" class="px-5 py-3.5 rounded-xl bg-gradient-to-r from-teal-500 to-emerald-500 hover:from-teal-400 hover:to-emerald-400 text-slate-950 font-extrabold text-xs shadow-lg shadow-teal-500/20 transition active:scale-95 flex items-center gap-2.5">
                <i class="fa-solid fa-check-double text-sm"></i>
                <span>Terapkan Rekomendasi Cerdas (1-Klik)</span>
            </button>
        </form>
    </div>

    <!-- Category Budgets Grid -->
    <div>
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-list-check text-emerald-400"></i>
                <span>Alokasi Per Kategori (Bulan Ini)</span>
            </h3>
            <button onclick="openModal('setBudgetModal')" class="px-3.5 py-1.5 rounded-xl bg-slate-900 border border-white/10 text-xs font-semibold text-slate-300 hover:text-white hover:bg-slate-800 transition flex items-center gap-2">
                <i class="fa-solid fa-sliders"></i>
                <span>Atur Limit Manual</span>
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($categoryExpenses as $cat)
                <div class="glass-card p-5 rounded-2xl flex flex-col justify-between hover:border-white/20 transition">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-xl flex items-center justify-center text-sm" style="background-color: {{ $cat['color'] }}20; color: {{ $cat['color'] }}">
                                    <i class="fa-solid fa-tag"></i>
                                </span>
                                <div>
                                    <h4 class="text-sm font-bold text-white">{{ $cat['name'] }}</h4>
                                    <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Pos: {{ $cat['rule_type'] }}</span>
                                </div>
                            </div>

                            @if($cat['is_over_budget'])
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30">
                                    Over Limit
                                </span>
                            @elseif($cat['percent_of_budget'] && $cat['percent_of_budget'] >= 80)
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                    Hampir Habis
                                </span>
                            @elseif($cat['budget_limit'])
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                    Aman
                                </span>
                            @endif
                        </div>

                        <!-- Amounts -->
                        <div class="space-y-1 mb-3">
                            <div class="flex items-baseline justify-between text-xs">
                                <span class="text-slate-400">Pengeluaran:</span>
                                <span class="font-bold font-mono text-rose-400">Rp {{ number_format($cat['spent'], 0, ',', '.') }}</span>
                            </div>
                            <div class="flex items-baseline justify-between text-xs">
                                <span class="text-slate-400">Batas Anggaran:</span>
                                <span class="font-bold font-mono {{ $cat['budget_limit'] ? 'text-slate-300' : 'text-slate-500 italic' }}">
                                    {{ $cat['budget_limit'] ? 'Rp ' . number_format($cat['budget_limit'], 0, ',', '.') : 'Belum diatur' }}
                                </span>
                            </div>
                        </div>

                        <!-- Progress Bar -->
                        @if($cat['budget_limit'])
                            <div class="w-full bg-slate-900 rounded-full h-2 overflow-hidden mb-2 border border-white/5">
                                <div class="h-2 rounded-full transition-all duration-500 {{ $cat['is_over_budget'] ? 'bg-rose-500' : ($cat['percent_of_budget'] >= 80 ? 'bg-amber-500' : 'bg-emerald-500') }}"
                                     style="width: {{ min(100, $cat['percent_of_budget'] ?? 0) }}%"></div>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-slate-400 font-mono">
                                <span>Terpakai {{ $cat['percent_of_budget'] }}%</span>
                                <span>Sisa: Rp {{ number_format(max(0, $cat['budget_limit'] - $cat['spent']), 0, ',', '.') }}</span>
                            </div>
                        @else
                            <div class="py-2 text-[11px] text-slate-500 italic">
                                Belum ada batas anggaran. Terapkan rekomendasi cerdas atau atur secara manual.
                            </div>
                        @endif
                    </div>

                    <div class="mt-4 pt-3 border-t border-white/5 flex items-center justify-between">
                        <span class="text-[11px] text-slate-400">{{ $cat['percent_of_total'] }}% dari total biaya</span>
                        <button onclick="openSetModal({{ $cat['id'] }}, '{{ $cat['name'] }}', {{ $cat['budget_limit'] ?? 0 }})" class="text-xs text-teal-400 hover:text-teal-300 font-semibold">
                            Ubah Limit &rarr;
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Modal Set Budget Limit -->
<div id="setBudgetModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-md" onclick="closeModal('setBudgetModal')"></div>
    <div class="relative w-full max-w-md glass-card rounded-2xl shadow-2xl overflow-hidden border border-white/10 z-10">
        <div class="px-6 py-4 border-b border-white/10 flex items-center justify-between bg-slate-900/60">
            <h3 class="text-base font-bold text-white">Atur Batas Anggaran Kategori</h3>
            <button type="button" onclick="closeModal('setBudgetModal')" class="text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form action="{{ route('budgets.store') }}" method="POST" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="period_month" value="{{ $selectedMonth }}">

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Kategori Pengeluaran</label>
                <select name="category_id" id="budgetCategorySelect" required class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
                    @foreach($expenseCategories as $ec)
                        <option value="{{ $ec->id }}">{{ $ec->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Batas Limit Bulanan (Rp)</label>
                <div class="relative">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 font-mono text-sm font-semibold">Rp</span>
                    <input type="number" name="monthly_limit" id="budgetLimitInput" required min="10000" step="50000" placeholder="1500000" class="w-full pl-11 pr-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white font-mono text-sm focus:outline-none focus:border-emerald-500">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Peringatan Saat Mencapai (%)</label>
                <select name="alert_threshold_percent" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
                    <option value="75">75% dari limit</option>
                    <option value="80" selected>80% dari limit (Rekomendasi FINRA)</option>
                    <option value="90">90% dari limit</option>
                </select>
            </div>

            <div class="pt-2">
                <button type="submit" class="w-full py-3.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-sm shadow-lg shadow-emerald-500/20 transition">
                    Simpan Batas Anggaran
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openSetModal(catId, catName, currentLimit) {
        document.getElementById('budgetCategorySelect').value = catId;
        document.getElementById('budgetLimitInput').value = currentLimit > 0 ? currentLimit : '';
        openModal('setBudgetModal');
    }
</script>
@endsection
