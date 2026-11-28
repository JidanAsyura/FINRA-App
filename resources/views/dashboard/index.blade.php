@extends('layouts.app')

@php
    $headerTitle = 'Dashboard Analitik Finansial';
@endphp

@section('content')
<div class="space-y-6">

    <!-- Month Filter & Overview Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-white/5">
        <div>
            <h2 class="text-2xl font-extrabold text-white tracking-tight flex items-center gap-2">
                <span>Ringkasan Keuangan</span>
                <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">Live Analytics</span>
            </h2>
            <p class="text-xs text-slate-400 mt-0.5">Analisis pengeluaran harian, pola konsumsi, dan rekomendasi cerdas periode {{ $summary['month_label'] }}</p>
        </div>

        <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
            <label class="text-xs text-slate-400 font-medium">Periode:</label>
            <input type="month" name="month" value="{{ $selectedMonth }}" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl bg-slate-900 border border-white/10 text-white text-xs font-mono focus:outline-none focus:border-emerald-500">
        </form>
    </div>

    <!-- Anomaly / Alert Banner if present -->
    @if($alerts->count() > 0)
        <div class="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-200 flex flex-col md:flex-row md:items-center justify-between gap-4 animate-fade-in shadow-lg shadow-amber-500/5">
            <div class="flex items-start gap-3.5">
                <div class="w-9 h-9 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center shrink-0 mt-0.5">
                    <i class="fa-solid fa-triangle-exclamation text-base"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h4 class="text-sm font-bold text-white">{{ $alerts->first()->title }}</h4>
                        <span class="text-[10px] uppercase font-bold tracking-wider px-2 py-0.2 rounded bg-amber-500/20 text-amber-300">Peringatan AI</span>
                    </div>
                    <p class="text-xs text-slate-300 mt-0.5">{{ $alerts->first()->message }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2 self-end md:self-auto shrink-0">
                <a href="{{ route('alerts.index') }}" class="px-3.5 py-1.5 rounded-xl bg-amber-500 text-slate-950 font-bold text-xs hover:bg-amber-400 transition shadow-sm">
                    Lihat Semua ({{ $alerts->count() }})
                </a>
            </div>
        </div>
    @endif

    <!-- Top KPI Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- Income Card -->
        <div class="glass-card p-5 rounded-2xl relative overflow-hidden group hover:border-emerald-500/30 transition duration-300">
            <div class="flex items-center justify-between text-slate-400 mb-3">
                <span class="text-xs font-bold uppercase tracking-wider">Total Pemasukan</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-500/15 text-emerald-400 flex items-center justify-center">
                    <i class="fa-solid fa-arrow-down-left text-sm"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-white font-mono tracking-tight">
                Rp {{ number_format($summary['income'], 0, ',', '.') }}
            </div>
            <div class="mt-2.5 flex items-center gap-1.5 text-xs">
                @if($summary['income_change_percent'] >= 0)
                    <span class="text-emerald-400 font-semibold flex items-center gap-0.5">
                        <i class="fa-solid fa-arrow-up text-[10px]"></i> +{{ $summary['income_change_percent'] }}%
                    </span>
                @else
                    <span class="text-rose-400 font-semibold flex items-center gap-0.5">
                        <i class="fa-solid fa-arrow-down text-[10px]"></i> {{ $summary['income_change_percent'] }}%
                    </span>
                @endif
                <span class="text-slate-500">vs bulan lalu</span>
            </div>
        </div>

        <!-- Expense Card -->
        <div class="glass-card p-5 rounded-2xl relative overflow-hidden group hover:border-rose-500/30 transition duration-300">
            <div class="flex items-center justify-between text-slate-400 mb-3">
                <span class="text-xs font-bold uppercase tracking-wider">Total Pengeluaran</span>
                <div class="w-8 h-8 rounded-lg bg-rose-500/15 text-rose-400 flex items-center justify-center">
                    <i class="fa-solid fa-arrow-up-right text-sm"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-white font-mono tracking-tight">
                Rp {{ number_format($summary['expense'], 0, ',', '.') }}
            </div>
            <div class="mt-2.5 flex items-center gap-1.5 text-xs">
                @if($summary['expense_change_percent'] > 0)
                    <span class="text-rose-400 font-semibold flex items-center gap-0.5">
                        <i class="fa-solid fa-arrow-up text-[10px]"></i> +{{ $summary['expense_change_percent'] }}%
                    </span>
                @else
                    <span class="text-emerald-400 font-semibold flex items-center gap-0.5">
                        <i class="fa-solid fa-arrow-down text-[10px]"></i> {{ $summary['expense_change_percent'] }}%
                    </span>
                @endif
                <span class="text-slate-500">vs bulan lalu</span>
            </div>
        </div>

        <!-- Net Balance Card -->
        <div class="glass-card p-5 rounded-2xl relative overflow-hidden group hover:border-indigo-500/30 transition duration-300">
            <div class="flex items-center justify-between text-slate-400 mb-3">
                <span class="text-xs font-bold uppercase tracking-wider">Arus Kas Bersih (Net)</span>
                <div class="w-8 h-8 rounded-lg bg-indigo-500/15 text-indigo-400 flex items-center justify-center">
                    <i class="fa-solid fa-wallet text-sm"></i>
                </div>
            </div>
            <div class="text-2xl font-black font-mono tracking-tight {{ $summary['net_balance'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                Rp {{ number_format($summary['net_balance'], 0, ',', '.') }}
            </div>
            <div class="mt-2.5 flex items-center justify-between text-xs text-slate-400">
                <span>Rasio Tabungan:</span>
                <span class="font-bold font-mono text-white {{ $summary['savings_rate'] >= 20 ? 'text-emerald-400' : '' }}">{{ $summary['savings_rate'] }}%</span>
            </div>
        </div>

        <!-- Daily Burn Rate & Health Score -->
        <div class="glass-card p-5 rounded-2xl relative overflow-hidden group hover:border-cyan-500/30 transition duration-300">
            <div class="flex items-center justify-between text-slate-400 mb-3">
                <span class="text-xs font-bold uppercase tracking-wider">Burn Rate & Skor</span>
                <div class="w-8 h-8 rounded-lg bg-cyan-500/15 text-cyan-400 flex items-center justify-center">
                    <i class="fa-solid fa-gauge-high text-sm"></i>
                </div>
            </div>
            <div class="flex items-baseline justify-between">
                <div>
                    <span class="text-xs text-slate-400 block font-medium">Rata-rata/hari:</span>
                    <span class="text-lg font-black text-white font-mono">Rp {{ number_format($summary['daily_burn_rate'], 0, ',', '.') }}</span>
                </div>
                <div class="text-right">
                    <span class="text-xs text-slate-400 block font-medium">Health Score:</span>
                    <span class="text-lg font-black font-mono" style="color: {{ $healthScore['color'] }}">{{ $healthScore['score'] }}/100</span>
                </div>
            </div>
            <div class="mt-2 flex items-center justify-between text-[11px] text-slate-400">
                <span class="text-slate-400">Status Finansial:</span>
                <span class="font-bold text-white">{{ $healthScore['grade'] }}</span>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Daily Trend Bar/Line Chart (2 Cols) -->
        <div class="lg:col-span-2 glass-card p-6 rounded-2xl flex flex-col">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-chart-line text-emerald-400"></i>
                        <span>Tren Arus Kas Harian (Daily Cashflow)</span>
                    </h3>
                    <p class="text-xs text-slate-400">Pola pemasukan dan pengeluaran setiap hari di bulan ini</p>
                </div>
                <div class="flex items-center gap-4 text-xs font-semibold">
                    <span class="flex items-center gap-1.5 text-emerald-400">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Pemasukan
                    </span>
                    <span class="flex items-center gap-1.5 text-rose-400">
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Pengeluaran
                    </span>
                </div>
            </div>

            <div class="relative flex-1 min-h-[280px]">
                <canvas id="dailyTrendChart"></canvas>
            </div>
        </div>

        <!-- Category Doughnut Distribution (1 Col) -->
        <div class="glass-card p-6 rounded-2xl flex flex-col">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-chart-pie text-indigo-400"></i>
                        <span>Distribusi Pengeluaran</span>
                    </h3>
                    <p class="text-xs text-slate-400">Alokasi berdasarkan kategori</p>
                </div>
            </div>

            <div class="relative flex-1 min-h-[220px] flex items-center justify-center">
                <canvas id="categoryDistributionChart"></canvas>
            </div>

            <!-- Category Top List -->
            <div class="mt-4 pt-3 border-t border-white/5 space-y-2 max-h-40 overflow-y-auto">
                @foreach($categories->take(4) as $cat)
                    <div class="flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $cat['color'] }}"></span>
                            <span class="text-slate-300 truncate max-w-[120px]">{{ $cat['name'] }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-slate-400 font-mono">Rp {{ number_format($cat['spent'], 0, ',', '.') }}</span>
                            <span class="font-bold text-slate-200 font-mono">{{ $cat['percent_of_total'] }}%</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Smart Budgeting & Goals Snapshot Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Budget Health / Over Budget Warning -->
        <div class="glass-card p-6 rounded-2xl flex flex-col">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-shield-halved text-teal-400"></i>
                        <span>Status Anggaran Kategori</span>
                    </h3>
                    <p class="text-xs text-slate-400">Pemantauan limit anggaran dan peringatan dini batas pengeluaran</p>
                </div>
                <a href="{{ route('budgets.index') }}" class="text-xs font-semibold text-emerald-400 hover:text-emerald-300">
                    Kelola Anggaran &rarr;
                </a>
            </div>

            <div class="space-y-4">
                @forelse($categories->filter(fn($c) => $c['budget_limit'] !== null)->take(4) as $b)
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1.5">
                            <span class="font-bold text-white flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full" style="background-color: {{ $b['color'] }}"></span>
                                {{ $b['name'] }}
                            </span>
                            <div class="font-mono">
                                <span class="{{ $b['is_over_budget'] ? 'text-rose-400 font-bold' : 'text-slate-300' }}">
                                    Rp {{ number_format($b['spent'], 0, ',', '.') }}
                                </span>
                                <span class="text-slate-500">/ Rp {{ number_format($b['budget_limit'], 0, ',', '.') }}</span>
                                <span class="ml-1.5 font-bold {{ $b['is_over_budget'] ? 'text-rose-400' : ($b['percent_of_budget'] > 80 ? 'text-amber-400' : 'text-emerald-400') }}">
                                    ({{ $b['percent_of_budget'] }}%)
                                </span>
                            </div>
                        </div>
                        <div class="w-full bg-slate-900 rounded-full h-2 overflow-hidden border border-white/5">
                            <div class="h-2 rounded-full transition-all duration-500 {{ $b['is_over_budget'] ? 'bg-rose-500' : ($b['percent_of_budget'] > 80 ? 'bg-amber-500' : 'bg-emerald-500') }}"
                                 style="width: {{ min(100, $b['percent_of_budget'] ?? 0) }}%"></div>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-slate-400 text-xs">
                        <i class="fa-solid fa-info-circle text-lg mb-2 text-slate-500 block"></i>
                        Belum ada batas anggaran yang diatur untuk bulan ini.
                        <div class="mt-2">
                            <a href="{{ route('budgets.index') }}" class="text-emerald-400 font-bold hover:underline">Atur Anggaran Cerdas Sekarang</a>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Financial Goals Tracking Snapshot -->
        <div class="glass-card p-6 rounded-2xl flex flex-col">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-bullseye text-amber-400"></i>
                        <span>Target Finansial (Goals)</span>
                    </h3>
                    <p class="text-xs text-slate-400">Progres pencapaian tabungan dan dana darurat</p>
                </div>
                <a href="{{ route('goals.index') }}" class="text-xs font-semibold text-emerald-400 hover:text-emerald-300">
                    Lihat Semua &rarr;
                </a>
            </div>

            <div class="space-y-4">
                @forelse($goals as $goal)
                    <div class="p-3.5 rounded-xl bg-slate-900/60 border border-white/5 hover:border-white/10 transition">
                        <div class="flex items-center justify-between text-xs mb-2">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-lg flex items-center justify-center text-xs" style="background-color: {{ $goal->color }}20; color: {{ $goal->color }}">
                                    <i class="fa-solid fa-bullseye"></i>
                                </div>
                                <div>
                                    <h4 class="font-bold text-white">{{ $goal->name }}</h4>
                                    <span class="text-[10px] text-slate-400">Target: {{ $goal->target_date ? \Carbon\Carbon::parse($goal->target_date)->format('d M Y') : 'Tanpa batas waktu' }}</span>
                                </div>
                            </div>
                            <div class="text-right font-mono">
                                <span class="font-bold text-emerald-400">{{ $goal->percentage }}%</span>
                                <div class="text-[10px] text-slate-400">
                                    Rp {{ number_format($goal->current_amount, 0, ',', '.') }} / {{ number_format($goal->target_amount, 0, ',', '.') }}
                                </div>
                            </div>
                        </div>
                        <div class="w-full bg-slate-800 rounded-full h-1.5 overflow-hidden">
                            <div class="h-1.5 rounded-full transition-all duration-500" style="width: {{ $goal->percentage }}%; background-color: {{ $goal->color }}"></div>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-slate-400 text-xs">
                        Belum ada target finansial yang dibuat.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Recent Transactions Table -->
    <div class="glass-card rounded-2xl overflow-hidden border border-white/5">
        <div class="p-6 border-b border-white/5 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-receipt text-emerald-400"></i>
                    <span>Transaksi Terkini & Deteksi Anomali</span>
                </h3>
                <p class="text-xs text-slate-400">Riwayat transaksi terbaru dengan penanda otomatis jika ada anomali lonjakan</p>
            </div>
            <a href="{{ route('transactions.index') }}" class="px-3.5 py-1.5 rounded-xl bg-slate-900 border border-white/10 text-xs font-semibold text-slate-300 hover:text-white hover:bg-slate-800 transition">
                Semua Transaksi &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-900/60 text-slate-400 uppercase font-bold tracking-wider text-[10px] border-b border-white/5">
                    <tr>
                        <th class="px-6 py-3.5">Tanggal</th>
                        <th class="px-6 py-3.5">Deskripsi</th>
                        <th class="px-6 py-3.5">Kategori</th>
                        <th class="px-6 py-3.5">Metode Bayar</th>
                        <th class="px-6 py-3.5 text-right">Nominal</th>
                        <th class="px-6 py-3.5 text-center">Status / Anomali</th>
                        <th class="px-6 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @forelse($recentTransactions as $tx)
                        <tr class="hover:bg-slate-900/40 transition">
                            <td class="px-6 py-4 font-mono text-slate-400 whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($tx->date)->format('d M Y') }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-white">{{ $tx->description }}</div>
                                @if($tx->notes)
                                    <div class="text-[11px] text-slate-400 mt-0.5">{{ $tx->notes }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($tx->category)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold" style="background-color: {{ $tx->category->color }}15; color: {{ $tx->category->color }}; border: 1px solid {{ $tx->category->color }}30">
                                        <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $tx->category->color }}"></span>
                                        {{ $tx->category->name }}
                                    </span>
                                @else
                                    <span class="text-slate-500">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap capitalize text-slate-300">
                                {{ str_replace('_', ' ', $tx->payment_method) }}
                            </td>
                            <td class="px-6 py-4 text-right font-mono font-bold whitespace-nowrap {{ $tx->type === 'income' ? 'text-emerald-400' : 'text-rose-400' }}">
                                {{ $tx->type === 'income' ? '+' : '-' }} Rp {{ number_format($tx->amount, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                @if($tx->is_anomaly)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/40" title="{{ $tx->anomaly_reason }}">
                                        <i class="fa-solid fa-triangle-exclamation"></i> Lonjakan
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-medium bg-emerald-500/10 text-emerald-400">
                                        Normal
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button" onclick="openEditModal({{ json_encode($tx) }})" class="p-1.5 text-slate-400 hover:text-white hover:bg-slate-800 rounded-lg transition" title="Edit Transaksi">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <form action="{{ route('transactions.destroy', $tx) }}" method="POST" onsubmit="return confirmAction(event, 'Hapus transaksi \'{{ addslashes($tx->description) }}\'? Tindakan ini tidak dapat dibatalkan.', 'Hapus Transaksi')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 rounded-lg transition" title="Hapus">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-slate-400">
                                Belum ada transaksi tercatat. Klik tombol <strong>+ Catat Transaksi</strong> untuk memulai!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Ask FINRA AI Quick Banner -->
    <div class="glass-card p-6 rounded-2xl border border-indigo-500/20 bg-gradient-to-r from-indigo-950/40 via-slate-900/60 to-purple-950/40 flex flex-col md:flex-row items-center justify-between gap-6 shadow-xl shadow-indigo-500/5">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-indigo-500/20 border border-indigo-500/30 text-indigo-400 flex items-center justify-center text-2xl shrink-0">
                <i class="fa-solid fa-robot"></i>
            </div>
            <div>
                <h3 class="text-lg font-bold text-white">Butuh Analisis & Saran Finansial Cepat?</h3>
                <p class="text-xs text-slate-300 mt-1 max-w-xl">
                    Tanyakan langsung kepada FINRA AI: evaluasi apakah pengeluaran Anda wajar, minta tips berhemat khusus pos pengeluaran Anda, atau konsultasikan alokasi dana darurat Anda.
                </p>
            </div>
        </div>
        <a href="{{ route('chatbot.index') }}" class="px-5 py-3 rounded-xl bg-indigo-500 hover:bg-indigo-400 text-white font-bold text-xs shrink-0 transition shadow-lg shadow-indigo-500/20 flex items-center gap-2">
            <i class="fa-solid fa-comments"></i>
            <span>Mulai Tanya FINRA AI</span>
        </a>
    </div>

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // 1. Daily Trend Chart
        const dailyCtx = document.getElementById('dailyTrendChart');
        if (dailyCtx) {
            new Chart(dailyCtx, {
                type: 'bar',
                data: {
                    labels: {!! json_encode($dailyTrend['labels']) !!},
                    datasets: [
                        {
                            label: 'Pemasukan',
                            data: {!! json_encode($dailyTrend['income']) !!},
                            backgroundColor: '#10b981',
                            borderRadius: 4,
                            barPercentage: 0.6,
                        },
                        {
                            label: 'Pengeluaran',
                            data: {!! json_encode($dailyTrend['expense']) !!},
                            backgroundColor: '#f43f5e',
                            borderRadius: 4,
                            barPercentage: 0.6,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': Rp ' + new Intl.NumberFormat('id-ID').format(context.raw);
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { color: 'rgba(255, 255, 255, 0.05)' },
                            ticks: { color: '#94a3b8', font: { size: 10 } }
                        },
                        y: {
                            grid: { color: 'rgba(255, 255, 255, 0.05)' },
                            ticks: {
                                color: '#94a3b8',
                                font: { size: 10 },
                                callback: function(value) {
                                    if (value >= 1000000) return (value / 1000000) + 'jt';
                                    if (value >= 1000) return (value / 1000) + 'rb';
                                    return value;
                                }
                            }
                        }
                    }
                }
            });
        }

        // 2. Category Doughnut Chart
        const catCtx = document.getElementById('categoryDistributionChart');
        if (catCtx) {
            const categories = {!! json_encode($categories->values()) !!};
            new Chart(catCtx, {
                type: 'doughnut',
                data: {
                    labels: categories.map(c => c.name),
                    datasets: [{
                        data: categories.map(c => c.spent),
                        backgroundColor: categories.map(c => c.color),
                        borderWidth: 2,
                        borderColor: '#020617',
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.label + ': Rp ' + new Intl.NumberFormat('id-ID').format(context.raw);
                                }
                            }
                        }
                    }
                }
            });
        }
    });
</script>
@endpush
