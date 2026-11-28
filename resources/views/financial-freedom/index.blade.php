@extends('layouts.app', ['title' => 'Target Financial Freedom (FIRE)', 'headerTitle' => 'Financial Freedom (FIRE)'])

@section('content')
<div class="space-y-8 animate-fade-in pb-12">

    <!-- Hero Header Banner -->
    <div class="relative overflow-hidden rounded-3xl p-6 sm:p-8 glass-card border border-white/10">
        <div class="absolute -right-16 -top-16 w-80 h-80 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -left-16 -bottom-16 w-80 h-80 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-2 max-w-2xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 text-xs font-bold tracking-wide uppercase">
                    <i class="fa-solid fa-umbrella-beach"></i>
                    <span>FIRE Movement — Financial Independence, Retire Early</span>
                </div>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">Target Kebebasan Finansial Anda</h2>
                <p class="text-sm text-slate-300 leading-relaxed">
                    Ketahui berapa modal investasi yang Anda butuhkan agar hasil pasifnya mampu membiayai seluruh pengeluaran hidup Anda selamanya, tanpa harus bergantung pada gaji aktif.
                </p>
            </div>

            <!-- Quick Action Sync Button -->
            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <form action="{{ route('financial-freedom.save') }}" method="POST" id="saveFireGoalForm">
                    @csrf
                    <input type="hidden" name="target_amount" id="formTargetAmount" value="{{ $metrics['standard_fire_number'] }}">
                    <input type="hidden" name="current_amount" id="formCurrentAmount" value="{{ $metrics['current_net_worth'] }}">
                    <input type="hidden" name="target_years" id="formTargetYears" value="{{ $metrics['years_to_fire'] }}">
                    <input type="hidden" name="notes" value="Target Financial Freedom FIRE berdasarkan Safe Withdrawal Rate 4%.">
                    <button type="submit" class="flex items-center gap-2.5 px-5 py-3 rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-bold text-sm shadow-lg shadow-emerald-500/20 active:scale-95 transition">
                        <i class="fa-solid fa-bookmark"></i>
                        <span>{{ $metrics['saved_goal'] ? 'Perbarui Target di Goals' : 'Simpan sebagai Target Finansial' }}</span>
                    </button>
                </form>

                <a href="{{ route('investments.index') }}" class="flex items-center gap-2 px-4 py-3 rounded-2xl bg-slate-900/80 hover:bg-slate-800 text-slate-200 hover:text-white border border-white/10 font-semibold text-sm transition">
                    <i class="fa-solid fa-coins text-amber-400"></i>
                    <span>Rekomendasi Investasi</span>
                </a>
            </div>
        </div>
    </div>

    <!-- 4 Main Metric Highlights -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- 1. Nomor FIRE Anda -->
        <div class="glass-card p-6 rounded-3xl relative overflow-hidden group hover:border-emerald-500/40 transition-all duration-300">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Target FIRE Number</span>
                <div class="w-10 h-10 rounded-xl bg-emerald-500/15 text-emerald-400 flex items-center justify-center">
                    <i class="fa-solid fa-vault text-base"></i>
                </div>
            </div>
            <h3 class="text-2xl font-black text-white font-mono tracking-tight" id="displayFireNumber">
                Rp {{ number_format($metrics['standard_fire_number'], 0, ',', '.') }}
            </h3>
            <p class="text-xs text-slate-400 mt-2">
                Aturan 25x pengeluaran tahunan (Aturan 4% SWR).
            </p>
        </div>

        <!-- 2. Passive Income Bulanan -->
        <div class="glass-card p-6 rounded-3xl relative overflow-hidden group hover:border-blue-500/40 transition-all duration-300">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Passive Income / Bulan</span>
                <div class="w-10 h-10 rounded-xl bg-blue-500/15 text-blue-400 flex items-center justify-center">
                    <i class="fa-solid fa-money-bill-trend-up text-base"></i>
                </div>
            </div>
            <h3 class="text-2xl font-black text-white font-mono tracking-tight" id="displayPassiveIncome">
                Rp {{ number_format($metrics['monthly_passive_income'], 0, ',', '.') }}
            </h3>
            <p class="text-xs text-slate-400 mt-2">
                Cukup menutupi 100% biaya hidup bulanan Anda.
            </p>
        </div>

        <!-- 3. Portofolio & Progres Tercapai -->
        <div class="glass-card p-6 rounded-3xl relative overflow-hidden group hover:border-teal-500/40 transition-all duration-300">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Aset Sekarang & Progres</span>
                <div class="w-10 h-10 rounded-xl bg-teal-500/15 text-teal-400 flex items-center justify-center">
                    <i class="fa-solid fa-chart-pie text-base"></i>
                </div>
            </div>
            <div class="flex items-baseline justify-between">
                <h3 class="text-xl font-black text-white font-mono tracking-tight" id="displayNetWorth">
                    Rp {{ number_format($metrics['current_net_worth'], 0, ',', '.') }}
                </h3>
                <span class="text-sm font-bold text-emerald-400 font-mono" id="displayProgressPercent">{{ $metrics['progress_percentage'] }}%</span>
            </div>
            <!-- Progress Bar -->
            <div class="w-full bg-slate-900 rounded-full h-2 mt-3 overflow-hidden border border-white/5">
                <div id="displayProgressBar" class="bg-gradient-to-r from-emerald-500 to-teal-400 h-2 rounded-full transition-all duration-500" style="width: {{ $metrics['progress_percentage'] }}%"></div>
            </div>
        </div>

        <!-- 4. Estimasi Waktu Menuju FIRE -->
        <div class="glass-card p-6 rounded-3xl relative overflow-hidden group hover:border-indigo-500/40 transition-all duration-300">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Waktu Menuju FIRE</span>
                <div class="w-10 h-10 rounded-xl bg-indigo-500/15 text-indigo-400 flex items-center justify-center">
                    <i class="fa-solid fa-hourglass-half text-base"></i>
                </div>
            </div>
            <h3 class="text-2xl font-black text-white font-mono tracking-tight" id="displayTimeToFire">
                @if($metrics['months_to_fire'] >= 600)
                    > 50 Tahun
                @else
                    {{ $metrics['years_to_fire'] }} Th {{ $metrics['remaining_months'] }} Bln
                @endif
            </h3>
            <p class="text-xs text-slate-400 mt-2" id="displayTargetAge">
                Target tercapai di usia: <span class="text-emerald-400 font-bold font-mono">{{ $metrics['projected_fire_age'] }} Tahun</span>
            </p>
        </div>
    </div>

    <!-- 4 Spectrum Styles of Financial Freedom -->
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-lg font-bold text-white tracking-tight">4 Spektrum Gaya Hidup Financial Freedom</h3>
                <p class="text-xs text-slate-400">Pilih gaya hidup bebas finansial yang sesuai dengan visi dan impian Anda</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- 1. Lean FIRE -->
            <div class="glass-card p-5 rounded-2xl border border-white/5 hover:border-emerald-500/30 transition space-y-3">
                <div class="flex items-center justify-between">
                    <span class="px-2.5 py-1 text-[11px] font-bold rounded-lg bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 uppercase">Lean FIRE</span>
                    <i class="fa-solid fa-seedling text-emerald-400"></i>
                </div>
                <h4 class="text-xl font-bold text-white font-mono" id="displayLeanFire">
                    Rp {{ number_format($metrics['lean_fire_number'], 0, ',', '.') }}
                </h4>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Gaya hidup hemat & minimalis. Menutupi 70% pengeluaran esensial (kebutuhan dasar, tempat tinggal & makan).
                </p>
            </div>

            <!-- 2. Standard FIRE -->
            <div class="glass-card p-5 rounded-2xl border-2 border-emerald-500/50 bg-emerald-500/5 space-y-3 relative">
                <div class="flex items-center justify-between">
                    <span class="px-2.5 py-1 text-[11px] font-bold rounded-lg bg-emerald-500/30 text-emerald-300 border border-emerald-500/40 uppercase">Standard FIRE</span>
                    <i class="fa-solid fa-star text-emerald-400"></i>
                </div>
                <h4 class="text-xl font-bold text-white font-mono" id="displayStandardFire">
                    Rp {{ number_format($metrics['standard_fire_number'], 0, ',', '.') }}
                </h4>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Mempertahankan standar dan gaya hidup Anda saat ini (100% pengeluaran saat ini) tanpa penurunan kenyamanan.
                </p>
            </div>

            <!-- 3. Fat FIRE -->
            <div class="glass-card p-5 rounded-2xl border border-white/5 hover:border-purple-500/30 transition space-y-3">
                <div class="flex items-center justify-between">
                    <span class="px-2.5 py-1 text-[11px] font-bold rounded-lg bg-purple-500/20 text-purple-400 border border-purple-500/30 uppercase">Fat FIRE</span>
                    <i class="fa-solid fa-crown text-purple-400"></i>
                </div>
                <h4 class="text-xl font-bold text-white font-mono" id="displayFatFire">
                    Rp {{ number_format($metrics['fat_fire_number'], 0, ',', '.') }}
                </h4>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Gaya hidup mewah dan leluasa (175% pengeluaran). Liburan rutin, hobi premium, dan kebebasan tanpa kompromi.
                </p>
            </div>

            <!-- 4. Coast / Barista FIRE -->
            <div class="glass-card p-5 rounded-2xl border border-white/5 hover:border-blue-500/30 transition space-y-3">
                <div class="flex items-center justify-between">
                    <span class="px-2.5 py-1 text-[11px] font-bold rounded-lg bg-blue-500/20 text-blue-400 border border-blue-500/30 uppercase">Coast FIRE</span>
                    <i class="fa-solid fa-mug-hot text-blue-400"></i>
                </div>
                <h4 class="text-xl font-bold text-white font-mono">
                    Compound Ready
                </h4>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Modal yang Anda investasikan saat ini sudah cukup dibiarkan berkembang hingga hari tua, tanpa perlu menambah tabungan lagi.
                </p>
            </div>
        </div>
    </div>

    <!-- Interactive Simulator & Projection Chart Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

        <!-- Left: Interactive Sliders & Parameters (5 Cols) -->
        <div class="lg:col-span-5 glass-card p-6 sm:p-7 rounded-3xl space-y-6">
            <div class="flex items-center justify-between pb-4 border-b border-white/10">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center">
                        <i class="fa-solid fa-sliders text-sm"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-white">Simulasi Interaktif</h3>
                        <p class="text-xs text-slate-400">Ubah variabel untuk melihat efek proyeksi langsung</p>
                    </div>
                </div>
                <button type="button" onclick="resetDefaults()" class="text-xs text-slate-400 hover:text-emerald-400 transition" title="Reset ke data aktual">
                    <i class="fa-solid fa-rotate-left mr-1"></i> Reset
                </button>
            </div>

            <div class="space-y-5">
                <!-- 1. Pengeluaran Bulanan Saat Ini -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold text-slate-300">Pengeluaran Bulanan</label>
                        <span class="text-xs font-mono font-bold text-rose-400" id="labelMonthlyExpense">
                            Rp {{ number_format($metrics['monthly_expense'], 0, ',', '.') }}
                        </span>
                    </div>
                    <input type="range" id="inputMonthlyExpense" min="2000000" max="50000000" step="500000" value="{{ $metrics['monthly_expense'] }}" class="w-full accent-rose-500 cursor-pointer">
                    <p class="text-[11px] text-slate-400">Pengeluaran yang ingin ditutupi pasif saat financial freedom.</p>
                </div>

                <!-- 2. Investasi Rutin Bulanan -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold text-slate-300">Investasi Rutin / Bulan</label>
                        <span class="text-xs font-mono font-bold text-emerald-400" id="labelMonthlyInvestment">
                            Rp {{ number_format($metrics['monthly_investment'], 0, ',', '.') }}
                        </span>
                    </div>
                    <input type="range" id="inputMonthlyInvestment" min="500000" max="30000000" step="250000" value="{{ $metrics['monthly_investment'] }}" class="w-full accent-emerald-500 cursor-pointer">
                    <p class="text-[11px] text-slate-400">Nominal yang disisihkan secara disiplin tiap bulan.</p>
                </div>

                <!-- 3. Portofolio Saat Ini -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold text-slate-300">Portofolio / Tabungan Saat Ini</label>
                        <span class="text-xs font-mono font-bold text-emerald-400" id="labelNetWorth">
                            Rp {{ number_format($metrics['current_net_worth'], 0, ',', '.') }}
                        </span>
                    </div>
                    <input type="range" id="inputNetWorth" min="0" max="500000000" step="1000000" value="{{ $metrics['current_net_worth'] }}" class="w-full accent-emerald-500 cursor-pointer">
                </div>

                <!-- 4. Umur Sekarang & Target Pensiun -->
                <div class="grid grid-cols-2 gap-3 pt-2">
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-slate-300">Umur Sekarang</label>
                        <input type="number" id="inputCurrentAge" min="18" max="70" value="{{ $metrics['current_age'] }}" class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-white/10 text-white font-mono text-sm focus:border-emerald-500 focus:outline-none">
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-slate-300">Target Umur Pensiun</label>
                        <input type="number" id="inputRetirementAge" min="25" max="80" value="{{ $metrics['target_retirement_age'] }}" class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-white/10 text-white font-mono text-sm focus:border-emerald-500 focus:outline-none">
                    </div>
                </div>

                <!-- 5. Return Investasi & Safe Withdrawal Rate -->
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-slate-300">Return Tahunan (%)</label>
                        <input type="number" id="inputReturnRate" step="0.5" min="4" max="25" value="{{ $metrics['expected_return_rate'] }}" class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-white/10 text-white font-mono text-sm focus:border-emerald-500 focus:outline-none">
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-slate-300">Safe Withdrawal (%)</label>
                        <input type="number" id="inputSwrRate" step="0.5" min="2" max="6" value="{{ $metrics['swr_rate'] }}" class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-white/10 text-white font-mono text-sm focus:border-emerald-500 focus:outline-none">
                    </div>
                </div>
            </div>

            <div class="pt-2">
                <button type="button" onclick="recalculateFIRE()" class="w-full py-3 px-4 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs uppercase tracking-wider transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-bolt text-emerald-400"></i>
                    <span>Hitung Ulang Proyeksi</span>
                </button>
            </div>
        </div>

        <!-- Right: Trajectory Growth Curve Chart (7 Cols) -->
        <div class="lg:col-span-7 glass-card p-6 sm:p-7 rounded-3xl space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-white/10">
                <div>
                    <h3 class="text-base font-bold text-white tracking-tight">Kurva Pertumbuhan Portofolio Menuju FIRE</h3>
                    <p class="text-xs text-slate-400">Proyeksi akumulasi modal + bunga berbunga vs Garis Target Kebebasan Finansial</p>
                </div>
                <div class="flex items-center gap-3 text-xs font-mono">
                    <span class="flex items-center gap-1.5 text-emerald-400"><span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span> Portofolio</span>
                    <span class="flex items-center gap-1.5 text-blue-400"><span class="w-2.5 h-2.5 rounded-full bg-blue-400"></span> Modal Disetor</span>
                    <span class="flex items-center gap-1.5 text-rose-400"><span class="w-2.5 h-2.5 rounded-full bg-rose-400"></span> Target FIRE</span>
                </div>
            </div>

            <!-- Chart Container -->
            <div class="relative h-80 w-full">
                <canvas id="fireTrajectoryChart"></canvas>
            </div>

            <!-- Financial Wisdom Callout -->
            <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-xs text-emerald-300 flex items-start gap-3">
                <i class="fa-solid fa-lightbulb text-emerald-400 text-sm mt-0.5 shrink-0"></i>
                <div class="leading-relaxed">
                    <strong class="text-white">Kekuatan Bunga Berbunga (Compound Interest):</strong>
                    Semakin awal Anda mulai berinvestasi secara rutin, semakin sedikit modal pribadi yang perlu Anda setorkan, karena pertumbuhan eksponensial pasar akan menanggung mayoritas beban target FIRE Anda.
                </div>
            </div>
        </div>
    </div>

    <!-- Milestone Roadmap Checklist -->
    <div class="glass-card p-6 sm:p-8 rounded-3xl space-y-6">
        <div>
            <h3 class="text-lg font-bold text-white tracking-tight">Milestone Checklist Menuju Kebebasan Finansial</h3>
            <p class="text-xs text-slate-400">Tahapan langkah nyata yang perlu Anda capai satu per satu</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" id="milestonesContainer">
            @foreach($metrics['milestones'] as $index => $ms)
                <div class="p-4 rounded-2xl border transition {{ $ms['is_achieved'] ? 'bg-emerald-500/10 border-emerald-500/30' : 'bg-slate-900/60 border-white/5 opacity-80' }}">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider font-mono {{ $ms['is_achieved'] ? 'text-emerald-400' : 'text-slate-400' }}">
                            Level {{ $index + 1 }}
                        </span>
                        @if($ms['is_achieved'])
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                                <i class="fa-solid fa-check mr-1"></i> Tercapai
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-800 text-slate-400 border border-white/5">
                                Dalam Proses
                            </span>
                        @endif
                    </div>
                    <h4 class="text-sm font-bold text-white">{{ $ms['name'] }}</h4>
                    <p class="text-xs text-slate-400 mt-1 mb-3">{{ $ms['description'] }}</p>
                    <div class="pt-2 border-t border-white/5 flex items-center justify-between text-xs font-mono">
                        <span class="text-slate-400">Target:</span>
                        <span class="font-bold {{ $ms['is_achieved'] ? 'text-emerald-400' : 'text-slate-200' }}">
                            Rp {{ number_format($ms['target_amount'], 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    const initialChartData = @json($metrics['chart_data']);
    let trajectoryChart = null;

    function initChart(data) {
        const ctx = document.getElementById('fireTrajectoryChart').getContext('2d');
        const isLight = document.documentElement.classList.contains('light');
        const textColor = isLight ? '#475569' : '#94a3b8';
        const gridColor = isLight ? 'rgba(0, 0, 0, 0.05)' : 'rgba(255, 255, 255, 0.05)';

        if (trajectoryChart) {
            trajectoryChart.destroy();
        }

        trajectoryChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: 'Nilai Portofolio (Dengan Return)',
                        data: data.portfolio,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 3,
                        pointRadius: 2,
                    },
                    {
                        label: 'Modal Disetor (Total DCA)',
                        data: data.invested,
                        borderColor: '#3b82f6',
                        borderDash: [5, 5],
                        fill: false,
                        tension: 0.2,
                        borderWidth: 2,
                        pointRadius: 0,
                    },
                    {
                        label: 'Target FIRE Number',
                        data: data.fire_target,
                        borderColor: '#f43f5e',
                        borderDash: [6, 4],
                        fill: false,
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
                        titleColor: '#fff',
                        bodyColor: '#cbd5e1',
                        borderColor: 'rgba(255, 255, 255, 0.1)',
                        borderWidth: 1,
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

    // Interactive slider bindings
    document.getElementById('inputMonthlyExpense').addEventListener('input', function(e) {
        document.getElementById('labelMonthlyExpense').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(e.target.value);
        debounceRecalculate();
    });

    document.getElementById('inputMonthlyInvestment').addEventListener('input', function(e) {
        document.getElementById('labelMonthlyInvestment').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(e.target.value);
        debounceRecalculate();
    });

    document.getElementById('inputNetWorth').addEventListener('input', function(e) {
        document.getElementById('labelNetWorth').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(e.target.value);
        debounceRecalculate();
    });

    // Number inputs also trigger recalculation
    ['inputCurrentAge', 'inputRetirementAge', 'inputReturnRate', 'inputSwrRate'].forEach(function(id) {
        document.getElementById(id).addEventListener('change', debounceRecalculate);
        document.getElementById(id).addEventListener('input', debounceRecalculate);
    });

    let calcTimer = null;
    function debounceRecalculate() {
        clearTimeout(calcTimer);
        calcTimer = setTimeout(recalculateFIRE, 400);
    }

    async function recalculateFIRE() {
        const payload = {
            monthly_expense: document.getElementById('inputMonthlyExpense').value,
            monthly_investment: document.getElementById('inputMonthlyInvestment').value,
            current_net_worth: document.getElementById('inputNetWorth').value,
            current_age: document.getElementById('inputCurrentAge').value,
            retirement_age: document.getElementById('inputRetirementAge').value,
            expected_return: document.getElementById('inputReturnRate').value,
            swr_rate: document.getElementById('inputSwrRate').value,
            inflation_rate: 3.5,
        };

        try {
            const res = await fetch("{{ route('financial-freedom.calculate') }}", {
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
                updateUIWithMetrics(json.data);
            }
        } catch (err) {
            console.error('Error calculating FIRE:', err);
        }
    }

    function updateUIWithMetrics(d) {
        const fmt = (num) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(num));

        document.getElementById('displayFireNumber').textContent = fmt(d.standard_fire_number);
        document.getElementById('displayPassiveIncome').textContent = fmt(d.monthly_passive_income);
        document.getElementById('displayNetWorth').textContent = fmt(d.current_net_worth);
        document.getElementById('displayProgressPercent').textContent = d.progress_percentage + '%';
        document.getElementById('displayProgressBar').style.width = d.progress_percentage + '%';

        document.getElementById('displayLeanFire').textContent = fmt(d.lean_fire_number);
        document.getElementById('displayStandardFire').textContent = fmt(d.standard_fire_number);
        document.getElementById('displayFatFire').textContent = fmt(d.fat_fire_number);

        if (d.months_to_fire >= 600) {
            document.getElementById('displayTimeToFire').textContent = '> 50 Tahun';
            document.getElementById('displayTargetAge').innerHTML = '<span class="text-rose-400">Tingkatkan investasi bulanan</span>';
        } else {
            document.getElementById('displayTimeToFire').textContent = d.years_to_fire + ' Th ' + d.remaining_months + ' Bln';
            document.getElementById('displayTargetAge').innerHTML = 'Target tercapai di usia: <span class="text-emerald-400 font-bold font-mono">' + d.projected_fire_age + ' Tahun</span>';
        }

        // Sync hidden form values
        document.getElementById('formTargetAmount').value = d.standard_fire_number;
        document.getElementById('formCurrentAmount').value = d.current_net_worth;
        document.getElementById('formTargetYears').value = d.years_to_fire;

        // Update milestone checklist
        updateMilestones(d.milestones);

        // Re-render chart
        initChart(d.chart_data);
    }

    function updateMilestones(milestones) {
        const container = document.getElementById('milestonesContainer');
        if (!container || !milestones) return;

        const fmt = (num) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(num));

        container.innerHTML = milestones.map(function(ms, index) {
            const isAchieved = ms.is_achieved;
            const cardClass = isAchieved
                ? 'bg-emerald-500/10 border-emerald-500/30'
                : 'bg-slate-900/60 border-white/5 opacity-80';
            const levelClass = isAchieved ? 'text-emerald-400' : 'text-slate-400';
            const amountClass = isAchieved ? 'text-emerald-400' : 'text-slate-200';
            const badge = isAchieved
                ? `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30"><i class="fa-solid fa-check mr-1"></i> Tercapai</span>`
                : `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-800 text-slate-400 border border-white/5">Dalam Proses</span>`;

            return `
                <div class="p-4 rounded-2xl border transition ${cardClass}">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider font-mono ${levelClass}">Level ${index + 1}</span>
                        ${badge}
                    </div>
                    <h4 class="text-sm font-bold text-white">${ms.name}</h4>
                    <p class="text-xs text-slate-400 mt-1 mb-3">${ms.description}</p>
                    <div class="pt-2 border-t border-white/5 flex items-center justify-between text-xs font-mono">
                        <span class="text-slate-400">Target:</span>
                        <span class="font-bold ${amountClass}">${fmt(ms.target_amount)}</span>
                    </div>
                </div>`;
        }).join('');
    }

    function resetDefaults() {
        document.getElementById('inputMonthlyExpense').value = {{ $metrics['monthly_expense'] }};
        document.getElementById('labelMonthlyExpense').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format({{ $metrics['monthly_expense'] }});
        document.getElementById('inputMonthlyInvestment').value = {{ $metrics['monthly_investment'] }};
        document.getElementById('labelMonthlyInvestment').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format({{ $metrics['monthly_investment'] }});
        document.getElementById('inputNetWorth').value = {{ $metrics['current_net_worth'] }};
        document.getElementById('labelNetWorth').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format({{ $metrics['current_net_worth'] }});
        recalculateFIRE();
    }

    // Listen to theme changed event
    window.addEventListener('finra-theme-changed', () => {
        if (trajectoryChart) {
            initChart(trajectoryChart.data);
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        initChart(initialChartData);
    });
</script>
@endpush
