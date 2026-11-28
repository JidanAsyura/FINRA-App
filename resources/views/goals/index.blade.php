@extends('layouts.app')

@php
    $headerTitle = 'Pelacakan Target Finansial (Financial Goals)';
@endphp

@section('content')
<div class="space-y-6">

    <!-- Header & Action Button -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-white/5">
        <div>
            <h2 class="text-2xl font-extrabold text-white tracking-tight flex items-center gap-2">
                <span>Target Finansial & Tabungan</span>
                <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">Milestone Tracker</span>
            </h2>
            <p class="text-xs text-slate-400 mt-0.5">Pantau progres akumulasi dana darurat, pembelian aset, dan target impian masa depan</p>
        </div>

        <button onclick="openModal('addGoalModal')" class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs transition shadow-md shadow-emerald-500/20 active:scale-95 self-start sm:self-auto">
            <i class="fa-solid fa-plus"></i>
            <span>Buat Target Baru</span>
        </button>
    </div>

    <!-- Summary KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="glass-card p-5 rounded-2xl">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Nilai Target</span>
            <div class="text-xl font-bold font-mono text-white mt-2">
                Rp {{ number_format($totalTarget, 0, ',', '.') }}
            </div>
            <span class="text-[11px] text-slate-500 block mt-1">{{ $goals->count() }} Target Aktif & Selesai</span>
        </div>

        <div class="glass-card p-5 rounded-2xl">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Dana Terkumpul</span>
            <div class="text-xl font-bold font-mono text-emerald-400 mt-2">
                Rp {{ number_format($totalSaved, 0, ',', '.') }}
            </div>
            <span class="text-[11px] text-slate-500 block mt-1">Akumulasi tabungan saat ini</span>
        </div>

        <div class="glass-card p-5 rounded-2xl">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Rata-rata Pencapaian</span>
            <div class="text-xl font-bold font-mono text-indigo-400 mt-2">
                {{ $overallProgress }}%
            </div>
            <div class="w-full bg-slate-900 rounded-full h-1.5 overflow-hidden mt-2">
                <div class="h-1.5 rounded-full bg-indigo-500" style="width: {{ $overallProgress }}%"></div>
            </div>
        </div>

        <div class="glass-card p-5 rounded-2xl">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Target Tercapai</span>
            <div class="text-xl font-bold font-mono text-amber-400 mt-2">
                {{ $completedCount }} / {{ $goals->count() }} Selesai
            </div>
            <span class="text-[11px] text-slate-500 block mt-1">100% Target Berhasil</span>
        </div>
    </div>

    <!-- Goals Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($goals as $goal)
            <div class="glass-card p-6 rounded-2xl flex flex-col justify-between hover:border-white/20 transition relative overflow-hidden group">
                <!-- Color bar accent -->
                <div class="absolute top-0 left-0 right-0 h-1" style="background-color: {{ $goal->color }}"></div>

                <div>
                    <!-- Header -->
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center text-base" style="background-color: {{ $goal->color }}20; color: {{ $goal->color }}">
                                <i class="fa-solid fa-bullseye"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-white text-base">{{ $goal->name }}</h4>
                                <span class="text-[10px] uppercase font-bold tracking-wider px-2 py-0.5 rounded bg-slate-900 border border-white/5 text-slate-400">
                                    {{ str_replace('_', ' ', $goal->category) }}
                                </span>
                            </div>
                        </div>

                        @if($goal->is_completed)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 flex items-center gap-1">
                                <i class="fa-solid fa-circle-check"></i> Selesai
                            </span>
                        @endif
                    </div>

                    <!-- Amounts -->
                    <div class="space-y-1 mb-4">
                        <div class="flex items-baseline justify-between">
                            <span class="text-xs text-slate-400">Terkumpul:</span>
                            <span class="text-lg font-black font-mono text-emerald-400">
                                Rp {{ number_format($goal->current_amount, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="flex items-baseline justify-between text-xs text-slate-400">
                            <span>Target:</span>
                            <span class="font-mono text-slate-300 font-semibold">
                                Rp {{ number_format($goal->target_amount, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div class="space-y-1.5 mb-4">
                        <div class="flex items-center justify-between text-xs font-mono">
                            <span class="font-bold text-white">{{ $goal->percentage }}%</span>
                            <span class="text-slate-400 text-[11px]">
                                Sisa Rp {{ number_format(max(0, $goal->target_amount - $goal->current_amount), 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="w-full bg-slate-900 rounded-full h-2.5 overflow-hidden border border-white/5">
                            <div class="h-2.5 rounded-full transition-all duration-500" style="width: {{ $goal->percentage }}%; background-color: {{ $goal->color }}"></div>
                        </div>
                    </div>

                    <!-- Deadline & Notes -->
                    <div class="space-y-1 text-xs text-slate-400 pt-2 border-t border-white/5">
                        <div class="flex items-center gap-2">
                            <i class="fa-regular fa-calendar-check text-[11px] text-slate-500"></i>
                            <span>Target Waktu: {{ $goal->target_date ? \Carbon\Carbon::parse($goal->target_date)->format('d M Y') : 'Fleksibel' }}</span>
                        </div>
                        @if($goal->notes)
                            <p class="text-[11px] text-slate-500 italic mt-1 line-clamp-2">{{ $goal->notes }}</p>
                        @endif
                    </div>
                </div>

                <!-- Actions -->
                <div class="mt-6 pt-4 border-t border-white/5 flex items-center justify-between gap-2">
                    <button onclick="openAddFundsModal({{ $goal->id }}, '{{ $goal->name }}', {{ $goal->target_amount }}, {{ $goal->current_amount }})" class="flex-1 py-2 px-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs transition flex items-center justify-center gap-1.5 shadow-sm">
                        <i class="fa-solid fa-piggy-bank"></i>
                        <span>Tabung Dana</span>
                    </button>

                    <div class="flex items-center gap-1">
                        <button onclick="openEditGoalModal({{ json_encode($goal) }})" class="p-2 text-slate-400 hover:text-white hover:bg-slate-800 rounded-xl transition" title="Edit">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </button>
                        <form action="{{ route('goals.destroy', $goal) }}" method="POST" onsubmit="return confirmAction(event, 'Hapus target finansial \'{{ addslashes($goal->name) }}\'? Riwayat tabungan pada target ini akan terhapus.', 'Hapus Target Finansial')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-2 text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 rounded-xl transition" title="Hapus">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full p-12 text-center glass-card rounded-2xl">
                <i class="fa-solid fa-bullseye text-3xl text-slate-600 mb-3 block"></i>
                <h4 class="text-base font-bold text-white mb-1">Belum Ada Target Finansial</h4>
                <p class="text-xs text-slate-400 max-w-sm mx-auto mb-4">Mulai tetapkan target seperti Dana Darurat, Tabungan Rumah, atau Pembelian Aset untuk mencapai tujuan finansial Anda.</p>
                <button onclick="openModal('addGoalModal')" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs transition">
                    Buat Target Pertama
                </button>
            </div>
        @endforelse
    </div>
</div>

<!-- Modal Create Goal -->
<div id="addGoalModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-md" onclick="closeModal('addGoalModal')"></div>
    <div class="relative w-full max-w-lg glass-card rounded-2xl shadow-2xl overflow-hidden border border-white/10 z-10">
        <div class="px-6 py-4 border-b border-white/10 flex items-center justify-between bg-slate-900/60">
            <h3 class="text-base font-bold text-white">Buat Target Finansial Baru</h3>
            <button type="button" onclick="closeModal('addGoalModal')" class="text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form action="{{ route('goals.store') }}" method="POST" class="p-6 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Nama Target</label>
                <input type="text" name="name" required placeholder="Contoh: Dana Darurat 6 Bulan, DP Rumah, Liburan Jepang..." class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Kategori Target</label>
                    <select name="category" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
                        <option value="emergency_fund">Dana Darurat</option>
                        <option value="asset">Pembelian Aset / Properti</option>
                        <option value="investment">Investasi Modal</option>
                        <option value="vacation">Liburan & Hiburan</option>
                        <option value="debt_payoff">Pelunasan Utang</option>
                        <option value="other">Lainnya</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Warna Aksen</label>
                    <select name="color" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
                        <option value="#10b981">Hijau Emerald</option>
                        <option value="#6366f1">Indigo Modern</option>
                        <option value="#f59e0b">Kuning Emas</option>
                        <option value="#06b6d4">Biru Cyan</option>
                        <option value="#ec4899">Pink Fuchsia</option>
                        <option value="#8b5cf6">Ungu Violet</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Target Nominal (Rp)</label>
                    <input type="number" name="target_amount" required min="10000" step="any" placeholder="30000000" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white font-mono text-sm focus:outline-none focus:border-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Sudah Terkumpul (Rp)</label>
                    <input type="number" name="current_amount" value="0" min="0" step="any" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white font-mono text-sm focus:outline-none focus:border-emerald-500">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Target Waktu Selesai</label>
                <input type="date" name="target_date" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white font-mono text-sm focus:outline-none focus:border-emerald-500">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Catatan & Rencana</label>
                <textarea name="notes" rows="2" placeholder="Disimpan di instrumen mana, alokasi per bulan, dll..." class="w-full px-4 py-2.5 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500"></textarea>
            </div>

            <div class="pt-2">
                <button type="submit" class="w-full py-3.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-sm shadow-lg shadow-emerald-500/20 transition">
                    Simpan Target Finansial
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Add Funds / Tabung ke Target -->
<div id="addFundsModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-md" onclick="closeModal('addFundsModal')"></div>
    <div class="relative w-full max-w-md glass-card rounded-2xl shadow-2xl overflow-hidden border border-white/10 z-10">
        <div class="px-6 py-4 border-b border-white/10 flex items-center justify-between bg-slate-900/60">
            <h3 class="text-base font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-piggy-bank text-emerald-400"></i>
                <span id="addFundsGoalTitle">Setor Dana ke Target</span>
            </h3>
            <button type="button" onclick="closeModal('addFundsModal')" class="text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="addFundsForm" method="POST" class="p-6 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Nominal Tabungan Baru (Rp)</label>
                <div class="relative">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 font-mono text-sm font-semibold">Rp</span>
                    <input type="number" name="amount" required min="1000" step="any" placeholder="1000000" class="w-full pl-11 pr-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white font-mono text-sm focus:outline-none focus:border-emerald-500">
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-900/80 border border-white/5 space-y-2">
                <label class="flex items-center gap-2.5 text-xs text-slate-300 cursor-pointer">
                    <input type="checkbox" name="record_as_transaction" value="1" checked class="rounded border-white/20 text-emerald-500 focus:ring-0">
                    <span>Catat otomatis sebagai transaksi di pos <strong>Investasi & Tabungan</strong></span>
                </label>
            </div>

            <div class="pt-2">
                <button type="submit" class="w-full py-3.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-sm shadow-lg shadow-emerald-500/20 transition">
                    Konfirmasi Tambah Tabungan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Goal -->
<div id="editGoalModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-md" onclick="closeModal('editGoalModal')"></div>
    <div class="relative w-full max-w-lg glass-card rounded-2xl shadow-2xl overflow-hidden border border-white/10 z-10">
        <div class="px-6 py-4 border-b border-white/10 flex items-center justify-between bg-slate-900/60">
            <h3 class="text-base font-bold text-white">Edit Target Finansial</h3>
            <button type="button" onclick="closeModal('editGoalModal')" class="text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="editGoalForm" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Nama Target</label>
                <input type="text" id="editGoalName" name="name" required class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Kategori Target</label>
                    <select name="category" id="editGoalCategory" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
                        <option value="emergency_fund">Dana Darurat</option>
                        <option value="asset">Pembelian Aset / Properti</option>
                        <option value="investment">Investasi Modal</option>
                        <option value="vacation">Liburan & Hiburan</option>
                        <option value="debt_payoff">Pelunasan Utang</option>
                        <option value="other">Lainnya</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Warna Aksen</label>
                    <select name="color" id="editGoalColor" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
                        <option value="#10b981">Hijau Emerald</option>
                        <option value="#6366f1">Indigo Modern</option>
                        <option value="#f59e0b">Kuning Emas</option>
                        <option value="#06b6d4">Biru Cyan</option>
                        <option value="#ec4899">Pink Fuchsia</option>
                        <option value="#8b5cf6">Ungu Violet</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Target Nominal (Rp)</label>
                    <input type="number" id="editGoalTarget" name="target_amount" required min="10000" step="any" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white font-mono text-sm focus:outline-none focus:border-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Sudah Terkumpul (Rp)</label>
                    <input type="number" id="editGoalCurrent" name="current_amount" required min="0" step="any" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white font-mono text-sm focus:outline-none focus:border-emerald-500">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Target Waktu Selesai</label>
                <input type="date" id="editGoalDate" name="target_date" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white font-mono text-sm focus:outline-none focus:border-emerald-500">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Catatan</label>
                <textarea id="editGoalNotes" name="notes" rows="2" class="w-full px-4 py-2.5 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500"></textarea>
            </div>

            <div class="pt-2">
                <button type="submit" class="w-full py-3.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-sm transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openAddFundsModal(id, name, target, current) {
        document.getElementById('addFundsForm').action = `/goals/${id}/add-funds`;
        document.getElementById('addFundsGoalTitle').innerText = `Setor Dana: ${name}`;
        openModal('addFundsModal');
    }

    function openEditGoalModal(goal) {
        document.getElementById('editGoalForm').action = `/goals/${goal.id}`;
        document.getElementById('editGoalName').value = goal.name;
        document.getElementById('editGoalCategory').value = goal.category;
        document.getElementById('editGoalColor').value = goal.color;
        document.getElementById('editGoalTarget').value = goal.target_amount;
        document.getElementById('editGoalCurrent').value = goal.current_amount;
        document.getElementById('editGoalDate').value = goal.target_date ? goal.target_date.split('T')[0] : '';
        document.getElementById('editGoalNotes').value = goal.notes || '';
        openModal('editGoalModal');
    }
</script>
@endsection
