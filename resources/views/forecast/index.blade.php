@extends('layouts.app')

@php
    $headerTitle = 'Prediksi & Proyeksi Keuangan';
@endphp

@section('content')
<div class="space-y-6">

    <!-- Header & Scenario Simulator -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-2 border-b border-white/5">
        <div>
            <h2 class="text-2xl font-extrabold text-white tracking-tight flex items-center gap-2">
                <span>Proyeksi Keuangan FINRA AI</span>
                <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-indigo-500/15 text-indigo-400 border border-indigo-500/30">Predictive Engine</span>
            </h2>
            <p class="text-xs text-slate-400 mt-0.5">Simulasi masa depan kondisi keuangan, analisis cashflow runway, dan estimasi waktu target tercapai</p>
        </div>
    </div>

    <!-- Interactive Simulator Toolbar -->
    <div class="glass-card p-5 rounded-2xl border border-indigo-500/20 bg-slate-900/40">
        <form method="GET" action="{{ route('forecast.index') }}" class="flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-500/20 text-indigo-400 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-sliders text-base"></i>
                </div>
                <div>
                    <h4 class="text-sm font-bold text-white">Simulasi Penyesuaian Pengeluaran</h4>
                    <p class="text-xs text-slate-400">Uji skenario jika Anda memangkas atau menaikkan gaya hidup belanja</p>
                </div>
            </div>

            <div class="flex items-center gap-3 w-full sm:w-auto">
                <select name="expense_adjustment" onchange="this.form.submit()" class="px-4 py-2.5 rounded-xl bg-slate-900 border border-white/10 text-white text-xs font-semibold focus:outline-none focus:border-indigo-500">
                    <option value="0" {{ $expenseAdjustment == 0 ? 'selected' : '' }}>Skenario Normal (Tanpa Perubahan)</option>
                    <option value="-25" {{ $expenseAdjustment == -25 ? 'selected' : '' }}>Hemat Ekstrem: Kurangi Belanja 25%</option>
                    <option value="-15" {{ $expenseAdjustment == -15 ? 'selected' : '' }}>Hemat Moderat: Kurangi Belanja 15%</option>
                    <option value="-10" {{ $expenseAdjustment == -10 ? 'selected' : '' }}>Hemat Ringan: Kurangi Belanja 10%</option>
                    <option value="15" {{ $expenseAdjustment == 15 ? 'selected' : '' }}>Kenaikan Belanja +15%</option>
                </select>

                <select name="months" onchange="this.form.submit()" class="px-4 py-2.5 rounded-xl bg-slate-900 border border-white/10 text-white text-xs font-semibold focus:outline-none focus:border-indigo-500">
                    <option value="3" {{ $monthsAhead == 3 ? 'selected' : '' }}>3 Bulan ke Depan</option>
                    <option value="6" {{ $monthsAhead == 6 ? 'selected' : '' }}>6 Bulan ke Depan</option>
                    <option value="12" {{ $monthsAhead == 12 ? 'selected' : '' }}>1 Tahun ke Depan</option>
                </select>
            </div>
        </form>
    </div>

    @if(!$forecast['baseline']['has_history'])
    <div class="glass-card p-4 rounded-2xl border border-amber-500/30 bg-amber-500/10 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <i class="fa-solid fa-circle-info text-amber-400 text-lg"></i>
            <div>
                <h4 class="text-xs font-bold text-white">Belum Ada Riwayat Transaksi</h4>
                <p class="text-[11px] text-slate-300">Catat transaksi pemasukan atau pengeluaran pertama Anda agar FINRA AI dapat menghitung tren proyeksi keuangan yang akurat.</p>
            </div>
        </div>
        <button onclick="openTransactionModal()" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shrink-0 transition shadow">
            + Catat Transaksi
        </button>
    </div>
    @endif

    <!-- Baseline Metrics Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Avg Monthly Income -->
        <div class="glass-card p-5 rounded-2xl">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Rata-rata Pemasukan</span>
            <div class="text-xl font-bold font-mono text-emerald-400 mt-2">
                Rp {{ number_format($forecast['baseline']['avg_monthly_income'], 0, ',', '.') }}
            </div>
            <span class="text-[11px] text-slate-500 block mt-1">
                @if(($forecast['baseline']['months_tracked'] ?? 1) > 1)
                    Berdasarkan riwayat {{ $forecast['baseline']['months_tracked'] }} bulan
                @else
                    Berdasarkan riwayat transaksi saat ini
                @endif
            </span>
        </div>

        <!-- Monthly Expense Projection -->
        <div class="glass-card p-5 rounded-2xl">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Proyeksi Pengeluaran</span>
            <div class="text-xl font-bold font-mono text-rose-400 mt-2">
                Rp {{ number_format($forecast['baseline']['adjusted_monthly_expense'], 0, ',', '.') }}
            </div>
            <span class="text-[11px] text-slate-500 block mt-1">
                @if($forecast['baseline']['avg_monthly_expense'] == 0)
                    Belum ada riwayat pengeluaran
                @elseif($expenseAdjustment != 0)
                    Penyesuaian skenario: {{ $expenseAdjustment > 0 ? '+' : '' }}{{ $expenseAdjustment }}%
                @else
                    Sesuai tren konsumsi saat ini
                @endif
            </span>
        </div>

        <!-- Net Monthly Addition -->
        <div class="glass-card p-5 rounded-2xl">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Potensi Tabungan / Bulan</span>
            <div class="text-xl font-bold font-mono text-indigo-400 mt-2">
                Rp {{ number_format($forecast['baseline']['monthly_net_savings'], 0, ',', '.') }}
            </div>
            <span class="text-[11px] text-slate-500 block mt-1">Arus kas surplus diproyeksikan</span>
        </div>

        <!-- Runway Months -->
        <div class="glass-card p-5 rounded-2xl border-l-4 border-l-cyan-500">
            <span class="text-xs font-bold uppercase tracking-wider text-cyan-400">Cashflow Runway</span>
            <div class="text-xl font-black font-mono text-white mt-2">
                @if($forecast['baseline']['runway_months'] >= 99)
                    &gt; 12 Bulan
                @else
                    {{ $forecast['baseline']['runway_months'] }} Bulan
                @endif
            </div>
            <span class="text-[11px] text-slate-400 block mt-1">
                @if($forecast['baseline']['adjusted_monthly_expense'] == 0 && $forecast['baseline']['current_savings'] > 0)
                    Aman (Tanpa beban pengeluaran)
                @else
                    Daya tahan kas tanpa pemasukan baru
                @endif
            </span>
        </div>
    </div>

    <!-- Projection Chart -->
    <div class="glass-card p-6 rounded-2xl">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-base font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-chart-line text-indigo-400"></i>
                    <span>Trayektori Akumulasi Saldo & Tabungan ({{ $monthsAhead }} Bulan ke Depan)</span>
                </h3>
                <p class="text-xs text-slate-400">Pertumbuhan kekayaan bersih jika kebiasaan finansial ini dipertahankan</p>
            </div>
        </div>

        <div class="relative min-h-[300px]">
            <canvas id="projectionChart"></canvas>
        </div>
    </div>

    <!-- Goal Achievement Timeline Forecast -->
    <div class="glass-card rounded-2xl overflow-hidden border border-white/5">
        <div class="p-6 border-b border-white/5 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-flag-checkered text-emerald-400"></i>
                    <span>Estimasi Waktu Tercapainya Target Finansial</span>
                </h3>
                <p class="text-xs text-slate-400">Berapa lama target tabungan akan terpenuhi berdasarkan tingkat menabung bulanan</p>
            </div>
            <a href="{{ route('goals.index') }}" class="text-xs font-semibold text-emerald-400 hover:text-emerald-300">
                Kelola Target &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-900/60 text-slate-400 uppercase font-bold tracking-wider text-[10px] border-b border-white/5">
                    <tr>
                        <th class="px-6 py-4">Nama Target</th>
                        <th class="px-6 py-4">Terkumpul / Target</th>
                        <th class="px-6 py-4 text-center">Progres</th>
                        <th class="px-6 py-4 text-right">Sisa Kekurangan</th>
                        <th class="px-6 py-4 text-center">Estimasi Selesai (AI)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @forelse($forecast['goals_forecast'] as $gf)
                        <tr class="hover:bg-slate-900/40 transition">
                            <td class="px-6 py-4 font-bold text-white">
                                {{ $gf['name'] }}
                            </td>
                            <td class="px-6 py-4 font-mono text-slate-300">
                                Rp {{ number_format($gf['current_amount'], 0, ',', '.') }} / {{ number_format($gf['target_amount'], 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="font-mono font-bold text-emerald-400">{{ $gf['percentage'] }}%</span>
                            </td>
                            <td class="px-6 py-4 text-right font-mono text-slate-300">
                                Rp {{ number_format($gf['remaining'], 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                                    {{ $gf['estimated_completion_date'] }}
                                    @if($gf['months_needed'])
                                        ({{ $gf['months_needed'] }} bln lagi)
                                    @endif
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-slate-400">
                                Belum ada target finansial aktif. Buat target menabung di menu Target Finansial.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const projCtx = document.getElementById('projectionChart');
        if (projCtx) {
            const trajectory = {!! json_encode($forecast['trajectory']) !!};

            new Chart(projCtx, {
                type: 'line',
                data: {
                    labels: trajectory.map(t => t.month_short),
                    datasets: [
                        {
                            label: 'Akumulasi Saldo Kas & Tabungan (Rp)',
                            data: trajectory.map(t => t.accumulated_savings),
                            borderColor: '#818cf8',
                            backgroundColor: 'rgba(129, 140, 248, 0.15)',
                            fill: true,
                            tension: 0.35,
                            borderWidth: 3,
                            pointRadius: 5,
                            pointBackgroundColor: '#818cf8',
                        },
                        {
                            label: 'Proyeksi Pengeluaran Bulanan (Rp)',
                            data: trajectory.map(t => t.projected_expense),
                            borderColor: '#f43f5e',
                            borderDash: [5, 5],
                            borderWidth: 2,
                            pointRadius: 0,
                            fill: false,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            labels: { color: '#cbd5e1', font: { size: 11 } }
                        },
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
                            ticks: { color: '#94a3b8' }
                        },
                        y: {
                            grid: { color: 'rgba(255, 255, 255, 0.05)' },
                            ticks: {
                                color: '#94a3b8',
                                callback: function(value) {
                                    if (value >= 1000000) return (value / 1000000) + 'jt';
                                    return value;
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
