@extends('layouts.app')

@php
    $headerTitle = 'Ringkasan & Pelaporan Finansial Otomatis';
@endphp

@section('content')
<div class="space-y-6">

    <!-- Header, Tab Toggle, Filter, and Export Button -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-2 border-b border-white/5">
        <div>
            <div class="flex items-center gap-3">
                <h2 class="text-2xl font-extrabold text-white tracking-tight flex items-center gap-2">
                    <span>Laporan Keuangan {{ $periodType === 'annual' ? 'Tahunan' : 'Berkala' }}</span>
                    <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full {{ $periodType === 'annual' ? 'bg-amber-500/15 text-amber-400 border-amber-500/30' : 'bg-indigo-500/15 text-indigo-400 border-indigo-500/30' }} border">
                        {{ $periodType === 'annual' ? 'Annual Overview ' . $selectedYear : 'Monthly Executive' }}
                    </span>
                </h2>

                <!-- Period Type Switcher -->
                <div class="inline-flex p-1 rounded-xl bg-slate-900 border border-white/10 text-xs font-semibold">
                    <a href="{{ route('reports.index', ['period_type' => 'monthly', 'month' => $selectedMonth]) }}" class="px-3 py-1 rounded-lg transition {{ $periodType !== 'annual' ? 'bg-emerald-500 text-slate-950 font-bold shadow-md shadow-emerald-500/20' : 'text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-calendar-day mr-1"></i> Bulanan
                    </a>
                    <a href="{{ route('reports.index', ['period_type' => 'annual', 'year' => $selectedYear]) }}" class="px-3 py-1 rounded-lg transition {{ $periodType === 'annual' ? 'bg-amber-500 text-slate-950 font-bold shadow-md shadow-amber-500/20' : 'text-slate-400 hover:text-white' }}">
                        <i class="fa-solid fa-calendar-days mr-1"></i> Tahunan
                    </a>
                </div>
            </div>
            <p class="text-xs text-slate-400 mt-1">
                @if($periodType === 'annual')
                    Analisis komparatif kinerja tahunan & tren arus kas 12 bulan (Tahun {{ $selectedYear }})
                @else
                    Analisis visual mendalam kinerja finansial periode {{ $summary['month_label'] }}
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 self-start lg:self-auto">
            @if($periodType === 'annual')
                <form method="GET" action="{{ route('reports.index') }}" class="flex items-center gap-2">
                    <input type="hidden" name="period_type" value="annual">
                    <select name="year" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl bg-slate-900 border border-white/10 text-white text-xs font-mono font-bold focus:outline-none focus:border-amber-500">
                        @foreach($annualData['available_years'] as $yr)
                            <option value="{{ $yr }}" {{ $selectedYear == $yr ? 'selected' : '' }}>Tahun {{ $yr }}</option>
                        @endforeach
                    </select>
                </form>
            @else
                <form method="GET" action="{{ route('reports.index') }}" class="flex items-center gap-2">
                    <input type="hidden" name="period_type" value="monthly">
                    <input type="month" name="month" value="{{ $selectedMonth }}" onchange="this.form.submit()" class="px-3 py-2 rounded-xl bg-slate-900 border border-white/10 text-white text-xs font-mono focus:outline-none focus:border-emerald-500">
                </form>

                <a href="{{ route('reports.statement', ['month' => $selectedMonth]) }}" target="_blank" class="flex items-center gap-2 px-4 py-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white text-xs font-bold shadow-lg shadow-blue-500/20 transition active:scale-95">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                    <span>Rekap Bulanan</span>
                </a>
            @endif

            <button onclick="window.print()" class="flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-900 border border-white/10 text-white hover:bg-slate-800 text-xs font-bold transition">
                <i class="fa-solid fa-print"></i>
                <span>Cetak / PDF</span>
            </button>
        </div>
    </div>

    @if($periodType === 'annual')
        @php
            $yrSummary = $annualData['year_summary'];
        @endphp

        <!-- Annual Executive KPI Row -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="glass-card p-5 rounded-2xl border-l-4 border-l-emerald-500">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Pemasukan {{ $selectedYear }}</span>
                <div class="text-xl font-bold font-mono text-emerald-400 mt-2">
                    Rp {{ number_format($yrSummary['income'], 0, ',', '.') }}
                </div>
                <span class="text-[11px] text-slate-500 block mt-1">Akumulasi 12 bulan</span>
            </div>

            <div class="glass-card p-5 rounded-2xl border-l-4 border-l-rose-500">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Pengeluaran {{ $selectedYear }}</span>
                <div class="text-xl font-bold font-mono text-rose-400 mt-2">
                    Rp {{ number_format($yrSummary['expense'], 0, ',', '.') }}
                </div>
                <span class="text-[11px] text-slate-500 block mt-1">Total beban tahunan</span>
            </div>

            <div class="glass-card p-5 rounded-2xl border-l-4 {{ $yrSummary['net_savings'] >= 0 ? 'border-l-emerald-500' : 'border-l-rose-500' }}">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Net Arus Kas {{ $selectedYear }}</span>
                <div class="text-xl font-bold font-mono {{ $yrSummary['net_savings'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }} mt-2">
                    Rp {{ number_format($yrSummary['net_savings'], 0, ',', '.') }}
                </div>
                <span class="text-[11px] text-slate-500 block mt-1">Sisa kas bersih tahun ini</span>
            </div>

            <div class="glass-card p-5 rounded-2xl border-l-4 border-l-amber-500">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Savings Rate Tahunan</span>
                <div class="text-xl font-bold font-mono {{ $yrSummary['savings_rate'] >= 0 ? 'text-indigo-400' : 'text-rose-400' }} mt-2">
                    {{ number_format($yrSummary['savings_rate'], 1) }}%
                </div>
                <span class="text-[11px] text-slate-500 block mt-1">{{ $yrSummary['transaction_count'] }} transaksi tercatat</span>
            </div>
        </div>

        <!-- Annual Charts -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- 12-Month Trend Line/Bar Chart -->
            <div class="glass-card p-6 rounded-2xl">
                <h3 class="text-base font-bold text-white mb-1 flex items-center gap-2">
                    <i class="fa-solid fa-chart-line text-amber-400"></i>
                    <span>Tren Arus Kas 12 Bulan (Tahun {{ $selectedYear }})</span>
                </h3>
                <p class="text-xs text-slate-400 mb-4">Grafik pergerakan pemasukan vs pengeluaran setiap bulan</p>
                <div class="relative min-h-[280px]">
                    <canvas id="annualMonthlyTrendChart"></canvas>
                </div>
            </div>

            <!-- Multi-Year History Comparison -->
            <div class="glass-card p-6 rounded-2xl">
                <h3 class="text-base font-bold text-white mb-1 flex items-center gap-2">
                    <i class="fa-solid fa-chart-column text-emerald-400"></i>
                    <span>Komparasi Antar Tahun (Annual History)</span>
                </h3>
                <p class="text-xs text-slate-400 mb-4">Perbandingan perolehan kas masuk vs keluar tahun ke tahun</p>
                <div class="relative min-h-[280px]">
                    <canvas id="multiYearComparisonChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Multi-Year Summary Table (Tabel Laporan Tahunan) -->
        <div class="glass-card rounded-2xl overflow-hidden border border-white/5">
            <div class="p-6 border-b border-white/5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-table-list text-amber-400"></i>
                        <span>Tabel Ringkasan Kinerja Keuangan Antar Tahun</span>
                    </h3>
                    <p class="text-xs text-slate-400">Riwayat pemasukan, pengeluaran, net arus kas, dan kategori terbesar</p>
                </div>
                <span class="text-xs font-mono text-slate-400 bg-slate-900/80 px-3 py-1.5 rounded-xl border border-white/5">
                    Total {{ count($annualData['annual_history']) }} Tahun Terdata
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-900/60 text-slate-400 uppercase font-bold tracking-wider text-[10px] border-b border-white/5">
                        <tr>
                            <th class="px-6 py-4">Tahun</th>
                            <th class="px-6 py-4 text-right">Pemasukan</th>
                            <th class="px-6 py-4 text-right">Pengeluaran</th>
                            <th class="px-6 py-4 text-right">Net Arus Kas</th>
                            <th class="px-6 py-4 text-center">Savings Rate</th>
                            <th class="px-6 py-4">Top 3 Pos Pengeluaran</th>
                            <th class="px-6 py-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        @foreach($annualData['annual_history'] as $hist)
                            <tr class="hover:bg-slate-900/40 transition {{ $hist['year'] == $selectedYear ? 'bg-amber-500/5 border-l-2 border-l-amber-500' : '' }}">
                                <td class="px-6 py-4 font-mono font-bold {{ $hist['year'] == $selectedYear ? 'text-amber-400' : 'text-white' }}">
                                    {{ $hist['year'] }}
                                    @if($hist['year'] == $selectedYear)
                                        <span class="ml-1 text-[9px] px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-300">Dipilih</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right font-mono text-emerald-400 font-semibold">
                                    Rp {{ number_format($hist['income'], 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 text-right font-mono text-rose-400 font-semibold">
                                    Rp {{ number_format($hist['expense'], 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 text-right font-mono font-bold {{ $hist['net_savings'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                    Rp {{ number_format($hist['net_savings'], 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 text-center font-mono">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $hist['savings_rate'] >= 0 ? 'bg-indigo-500/15 text-indigo-300' : 'bg-rose-500/15 text-rose-300' }}">
                                        {{ number_format($hist['savings_rate'], 1) }}%
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-slate-300">
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach($hist['top_categories'] as $tc)
                                            <span class="px-2 py-0.5 rounded-lg bg-slate-900/80 border border-white/5 text-[10px] text-slate-300">
                                                {{ $tc['name'] }}: <strong class="text-white font-mono">Rp {{ number_format($tc['amount'] / 1000, 0) }}k</strong>
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <a href="{{ route('reports.index', ['period_type' => 'annual', 'year' => $hist['year']]) }}" class="px-3 py-1 rounded-lg text-[11px] font-bold bg-slate-800 hover:bg-amber-500 hover:text-slate-950 text-white transition">
                                        Pilih Tahun
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Top 10 Major Expenses in Target Year -->
        <div class="glass-card rounded-2xl overflow-hidden border border-white/5">
            <div class="p-6 border-b border-white/5">
                <h3 class="text-base font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-ranking-star text-rose-400"></i>
                    <span>10 Pengeluaran Terbesar di Tahun {{ $selectedYear }}</span>
                </h3>
                <p class="text-xs text-slate-400">Daftar transaksi yang paling banyak menyerap anggaran pada tahun ini</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-900/60 text-slate-400 uppercase font-bold tracking-wider text-[10px] border-b border-white/5">
                        <tr>
                            <th class="px-6 py-4">No</th>
                            <th class="px-6 py-4">Tanggal</th>
                            <th class="px-6 py-4">Deskripsi</th>
                            <th class="px-6 py-4">Kategori</th>
                            <th class="px-6 py-4 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        @forelse($annualData['top_expenses_year'] as $idx => $tx)
                            <tr class="hover:bg-slate-900/40 transition">
                                <td class="px-6 py-3.5 font-mono text-slate-500">{{ $idx + 1 }}</td>
                                <td class="px-6 py-3.5 font-mono text-slate-400">{{ \Carbon\Carbon::parse($tx->date)->format('d M Y') }}</td>
                                <td class="px-6 py-3.5 font-bold text-white">{{ $tx->description }}</td>
                                <td class="px-6 py-3.5">
                                    @if($tx->category)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px]" style="background-color: {{ $tx->category->color }}15; color: {{ $tx->category->color }}">
                                            {{ $tx->category->name }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-3.5 text-right font-mono font-bold text-rose-400">
                                    Rp {{ number_format($tx->amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-slate-400">
                                    Tidak ada data pengeluaran pada tahun {{ $selectedYear }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    @else
        <!-- Executive KPI Row (Bulanan) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="glass-card p-5 rounded-2xl">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pemasukan Periode Ini</span>
                <div class="text-xl font-bold font-mono text-emerald-400 mt-2">
                    Rp {{ number_format($summary['income'], 0, ',', '.') }}
                </div>
                <span class="text-[11px] text-slate-500 block mt-1">Total arus masuk</span>
            </div>

            <div class="glass-card p-5 rounded-2xl">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pengeluaran Periode Ini</span>
                <div class="text-xl font-bold font-mono text-rose-400 mt-2">
                    Rp {{ number_format($summary['expense'], 0, ',', '.') }}
                </div>
                <span class="text-[11px] text-slate-500 block mt-1">Total arus keluar</span>
            </div>

            <div class="glass-card p-5 rounded-2xl">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Net Surplus / Defisit</span>
                <div class="text-xl font-bold font-mono {{ $summary['net_balance'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }} mt-2">
                    Rp {{ number_format($summary['net_balance'], 0, ',', '.') }}
                </div>
                <span class="text-[11px] text-slate-500 block mt-1">Sisa pendapatan bersih</span>
            </div>

            <div class="glass-card p-5 rounded-2xl">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Tingkat Tabungan</span>
                <div class="text-xl font-bold font-mono text-indigo-400 mt-2">
                    {{ $summary['savings_rate'] }}%
                </div>
                <span class="text-[11px] text-slate-500 block mt-1">Rekomendasi minimal 20%</span>
            </div>
        </div>

        <!-- Report Visualizations -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Income vs Expense Bar Chart -->
            <div class="glass-card p-6 rounded-2xl">
                <h3 class="text-base font-bold text-white mb-1 flex items-center gap-2">
                    <i class="fa-solid fa-chart-column text-emerald-400"></i>
                    <span>Komparasi Pemasukan vs Pengeluaran</span>
                </h3>
                <p class="text-xs text-slate-400 mb-4">Perbandingan rasio kas masuk vs kas keluar</p>
                <div class="relative min-h-[260px]">
                    <canvas id="incomeExpenseComparisonChart"></canvas>
                </div>
            </div>

            <!-- 50/30/20 Allocation Ratio -->
            <div class="glass-card p-6 rounded-2xl">
                <h3 class="text-base font-bold text-white mb-1 flex items-center gap-2">
                    <i class="fa-solid fa-chart-pie text-indigo-400"></i>
                    <span>Pola Alokasi Kebutuhan vs Keinginan vs Tabungan</span>
                </h3>
                <p class="text-xs text-slate-400 mb-4">Evaluasi proporsi pengeluaran terhadap standar 50/30/20</p>
                <div class="relative min-h-[260px] flex items-center justify-center">
                    <canvas id="ruleAllocationChart"></canvas>
                </div>
            </div>
        </div>

        <!-- AI Financial Health Assessment -->
        <div class="glass-card p-6 rounded-2xl border-l-4 border-l-emerald-500">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-base font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-stethoscope text-emerald-400"></i>
                    <span>Evaluasi Kesehatan Finansial (AI Health Score: {{ $healthScore['score'] }}/100)</span>
                </h3>
                <span class="px-3 py-1 rounded-full text-xs font-bold" style="background-color: {{ $healthScore['color'] }}20; color: {{ $healthScore['color'] }}">
                    {{ $healthScore['grade'] }}
                </span>
            </div>

            <ul class="space-y-2 mt-3">
                @foreach($healthScore['insights'] as $insight)
                    <li class="flex items-start gap-2.5 text-xs text-slate-300">
                        <i class="fa-solid fa-check text-emerald-400 text-xs mt-0.5"></i>
                        <span>{{ $insight }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        <!-- Top 10 Major Expenses Table -->
        <div class="glass-card rounded-2xl overflow-hidden border border-white/5">
            <div class="p-6 border-b border-white/5">
                <h3 class="text-base font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-ranking-star text-amber-400"></i>
                    <span>10 Pengeluaran Terbesar Periode Ini</span>
                </h3>
                <p class="text-xs text-slate-400">Daftar transaksi yang paling banyak menyerap anggaran</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-900/60 text-slate-400 uppercase font-bold tracking-wider text-[10px] border-b border-white/5">
                        <tr>
                            <th class="px-6 py-4">No</th>
                            <th class="px-6 py-4">Tanggal</th>
                            <th class="px-6 py-4">Deskripsi</th>
                            <th class="px-6 py-4">Kategori</th>
                            <th class="px-6 py-4 text-right">Nominal</th>
                            <th class="px-6 py-4 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        @forelse($topExpenses as $idx => $tx)
                            <tr class="hover:bg-slate-900/40 transition">
                                <td class="px-6 py-3.5 font-mono text-slate-500">{{ $idx + 1 }}</td>
                                <td class="px-6 py-3.5 font-mono text-slate-400">{{ \Carbon\Carbon::parse($tx->date)->format('d M Y') }}</td>
                                <td class="px-6 py-3.5 font-bold text-white">{{ $tx->description }}</td>
                                <td class="px-6 py-3.5">
                                    @if($tx->category)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px]" style="background-color: {{ $tx->category->color }}15; color: {{ $tx->category->color }}">
                                            {{ $tx->category->name }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-3.5 text-right font-mono font-bold text-rose-400">
                                    Rp {{ number_format($tx->amount, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-3.5 text-center">
                                    @if($tx->is_anomaly)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-300">Anomali</span>
                                    @else
                                        <span class="text-slate-500 text-[10px]">Rutin</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-slate-400">
                                    Tidak ada pengeluaran pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // 1. Comparison Bar
        const compCtx = document.getElementById('incomeExpenseComparisonChart');
        if (compCtx) {
            new Chart(compCtx, {
                type: 'bar',
                data: {
                    labels: ['Pemasukan', 'Pengeluaran', 'Saldo Bersih'],
                    datasets: [{
                        data: [
                            {{ $summary['income'] }},
                            {{ $summary['expense'] }},
                            {{ max(0, $summary['net_balance']) }}
                        ],
                        backgroundColor: ['#10b981', '#f43f5e', '#6366f1'],
                        borderRadius: 8,
                        barThickness: 45,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(c) {
                                    return 'Rp ' + new Intl.NumberFormat('id-ID').format(c.raw);
                                }
                            }
                        }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: '#94a3b8' } },
                        y: {
                            beginAtZero: true,
                            min: 0,
                            grid: { color: 'rgba(255, 255, 255, 0.05)' },
                            ticks: {
                                color: '#94a3b8',
                                callback: function(v) {
                                    const rounded = Math.round(v);
                                    if (rounded === 0) return '0';
                                    if (rounded >= 1000000) return (rounded / 1000000).toFixed(1).replace(/\.0$/, '') + 'jt';
                                    if (rounded >= 1000) return (rounded / 1000).toFixed(0) + 'rb';
                                    return rounded;
                                }
                            }
                        }
                    }
                }
            });
        }

        // 2. Rule Allocation Doughnut
        const ruleCtx = document.getElementById('ruleAllocationChart');
        if (ruleCtx) {
            const ruleData = [
                {{ $budgetRuleAnalysis['actual']['needs'] }},
                {{ $budgetRuleAnalysis['actual']['wants'] }},
                {{ $budgetRuleAnalysis['actual']['savings'] }}
            ];
            const ruleTotal = ruleData.reduce((a, b) => a + b, 0);

            if (ruleTotal === 0) {
                ruleCtx.closest('.relative').innerHTML = `
                    <div class="flex flex-col items-center justify-center h-full gap-2 text-slate-500 py-10">
                        <i class="fa-solid fa-chart-pie text-3xl opacity-30"></i>
                        <p class="text-xs">Belum ada data pengeluaran pada periode ini.</p>
                    </div>`;
            } else {
                new Chart(ruleCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Kebutuhan (Needs)', 'Keinginan (Wants)', 'Tabungan (Savings)'],
                        datasets: [{
                            data: ruleData,
                            backgroundColor: ['#06b6d4', '#a855f7', '#10b981'],
                            borderWidth: 2,
                            borderColor: '#020617',
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '65%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { color: '#cbd5e1', font: { size: 11 }, padding: 15 }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(c) {
                                        return c.label + ': Rp ' + new Intl.NumberFormat('id-ID').format(c.raw);
                                    }
                                }
                            }
                        }
                    }
                });
            }
        }

        // --- Annual Charts Rendering ---
        @if($periodType === 'annual')
            // 1. Annual 12-Month Monthly Trend Chart
            const annualTrendCtx = document.getElementById('annualMonthlyTrendChart');
            if (annualTrendCtx) {
                new Chart(annualTrendCtx, {
                    type: 'line',
                    data: {
                        labels: @json($annualData['monthly_trend']['labels']),
                        datasets: [
                            {
                                label: 'Pemasukan',
                                data: @json($annualData['monthly_trend']['incomes']),
                                borderColor: '#10b981',
                                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                                tension: 0.3,
                                fill: true,
                                borderWidth: 2,
                                pointRadius: 3,
                            },
                            {
                                label: 'Pengeluaran',
                                data: @json($annualData['monthly_trend']['expenses']),
                                borderColor: '#f43f5e',
                                backgroundColor: 'rgba(244, 63, 94, 0.1)',
                                tension: 0.3,
                                fill: true,
                                borderWidth: 2,
                                pointRadius: 3,
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: { color: '#94a3b8', font: { size: 11 } }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(c) {
                                        return c.dataset.label + ': Rp ' + new Intl.NumberFormat('id-ID').format(c.raw);
                                    }
                                }
                            }
                        },
                        scales: {
                            x: { grid: { color: 'rgba(255, 255, 255, 0.05)' }, ticks: { color: '#94a3b8' } },
                            y: {
                                beginAtZero: true,
                                grid: { color: 'rgba(255, 255, 255, 0.05)' },
                                ticks: {
                                    color: '#94a3b8',
                                    callback: function(v) {
                                        const rounded = Math.round(v);
                                        if (rounded >= 1000000) return (rounded / 1000000).toFixed(1).replace(/\.0$/, '') + 'jt';
                                        if (rounded >= 1000) return (rounded / 1000).toFixed(0) + 'rb';
                                        return rounded;
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // 2. Multi-Year Comparison Bar Chart
            const multiYearCtx = document.getElementById('multiYearComparisonChart');
            if (multiYearCtx) {
                const yearsLabels = @json(array_column($annualData['annual_history'], 'year'));
                const incomesData = @json(array_column($annualData['annual_history'], 'income'));
                const expensesData = @json(array_column($annualData['annual_history'], 'expense'));

                new Chart(multiYearCtx, {
                    type: 'bar',
                    data: {
                        labels: yearsLabels,
                        datasets: [
                            {
                                label: 'Pemasukan',
                                data: incomesData,
                                backgroundColor: '#10b981',
                                borderRadius: 6,
                            },
                            {
                                label: 'Pengeluaran',
                                data: expensesData,
                                backgroundColor: '#f43f5e',
                                borderRadius: 6,
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: { color: '#94a3b8', font: { size: 11 } }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(c) {
                                        return c.dataset.label + ': Rp ' + new Intl.NumberFormat('id-ID').format(c.raw);
                                    }
                                }
                            }
                        },
                        scales: {
                            x: { grid: { display: false }, ticks: { color: '#94a3b8' } },
                            y: {
                                beginAtZero: true,
                                grid: { color: 'rgba(255, 255, 255, 0.05)' },
                                ticks: {
                                    color: '#94a3b8',
                                    callback: function(v) {
                                        const rounded = Math.round(v);
                                        if (rounded >= 1000000) return (rounded / 1000000).toFixed(1).replace(/\.0$/, '') + 'jt';
                                        if (rounded >= 1000) return (rounded / 1000).toFixed(0) + 'rb';
                                        return rounded;
                                    }
                                }
                            }
                        }
                    }
                });
            }
        @endif
    });
</script>
@endpush
