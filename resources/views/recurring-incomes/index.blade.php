@extends('layouts.app')

@php
    $headerTitle = 'Pemasukan Otomatis & Terjadwal (Recurring Incomes)';
@endphp

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-white/5">
        <div>
            <h2 class="text-2xl font-extrabold text-white tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-arrows-rotate text-emerald-400"></i>
                <span>Jadwal Pemasukan Otomatis</span>
            </h2>
            <p class="text-xs text-slate-400 mt-0.5">
                Setel jadwal pemasukan berkala (harian, mingguan, atau bulanan). FINRA akan otomatis mencatat mutasi saat tanggal tiba.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <button onclick="openModal('addRecurringModal')" class="px-4 py-2 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 text-slate-950 font-bold text-xs shadow-lg shadow-emerald-500/20 transition flex items-center gap-2">
                <i class="fa-solid fa-plus"></i>
                <span>Tambah Jadwal Pemasukan</span>
            </button>
        </div>
    </div>

    <!-- Overview Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="glass-card p-5 rounded-2xl flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Jadwal Aktif</span>
                <div class="text-2xl font-black font-mono text-emerald-400 mt-1">
                    {{ $recurringIncomes->where('is_active', true)->count() }} Jadwal
                </div>
                <span class="text-[11px] text-slate-500">Dari total {{ $recurringIncomes->count() }} aturan</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/15 text-emerald-400 flex items-center justify-center text-xl">
                <i class="fa-solid fa-calendar-check"></i>
            </div>
        </div>

        <div class="glass-card p-5 rounded-2xl flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Estimasi Masuk / Bulan</span>
                <div class="text-2xl font-black font-mono text-white mt-1">
                    Rp {{ number_format($totalMonthlyEstimated, 0, ',', '.') }}
                </div>
                <span class="text-[11px] text-slate-500">Total proyeksi arus kas rutin</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-cyan-500/15 text-cyan-400 flex items-center justify-center text-xl">
                <i class="fa-solid fa-money-bill-trend-up"></i>
            </div>
        </div>

        <div class="glass-card p-5 rounded-2xl flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Status Eksekusi</span>
                <div class="text-sm font-bold text-emerald-400 flex items-center gap-1.5 mt-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>Otomatisasi Aktif</span>
                </div>
                <span class="text-[11px] text-slate-500 block mt-0.5">Dijalankan realtime & background scheduler</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-indigo-500/15 text-indigo-400 flex items-center justify-center text-xl">
                <i class="fa-solid fa-robot"></i>
            </div>
        </div>
    </div>

    <!-- Notification / Info Banner -->
    <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 flex items-start gap-3">
        <i class="fa-solid fa-circle-check text-emerald-400 mt-0.5 text-base"></i>
        <div class="text-xs text-slate-300 leading-relaxed">
            <span class="font-bold text-emerald-400">Sistem Otomatisasi Terintegrasi:</span>
            Setiap kali tiba tanggal yang Anda tetapkan, sistem FINRA akan langsung membuat mutasi pemasukan ke akun Anda tanpa perlu input manual. Anda juga dapat menekan tombol <strong>Sinkron Sekarang</strong> pada item jika ingin segera memproses tanggal jatuh tempo saat ini.
        </div>
    </div>

    <!-- Recurring Incomes Table / Card Grid -->
    <div class="glass-card rounded-2xl overflow-hidden border border-white/5">
        <div class="p-6 border-b border-white/5 flex items-center justify-between">
            <h3 class="text-base font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-list-check text-emerald-400"></i>
                <span>Daftar Aturan Pemasukan Terjadwal</span>
            </h3>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-900/60 text-slate-400 uppercase font-bold tracking-wider text-[10px] border-b border-white/5">
                    <tr>
                        <th class="px-6 py-4">Sumber / Nama</th>
                        <th class="px-6 py-4">Frekuensi & Waktu</th>
                        <th class="px-6 py-4">Kategori</th>
                        <th class="px-6 py-4 text-right">Nominal</th>
                        <th class="px-6 py-4 text-center">Jadwal Berikutnya</th>
                        <th class="px-6 py-4 text-center">Status</th>
                        <th class="px-6 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @forelse($recurringIncomes as $item)
                        @php
                            $daysOfWeekNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                        @endphp
                        <tr class="hover:bg-slate-900/40 transition">
                            <td class="px-6 py-4">
                                <div class="font-bold text-white text-sm flex items-center gap-2">
                                    <span>{{ $item->name }}</span>
                                </div>
                                <div class="text-[11px] text-slate-400 mt-0.5">
                                    Metode: <span class="capitalize text-slate-300">{{ str_replace('_', ' ', $item->payment_method) }}</span>
                                    @if($item->notes)
                                        &bull; {{ $item->notes }}
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                @if($item->frequency === 'monthly')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-cyan-500/15 text-cyan-400 border border-cyan-500/30">
                                        <i class="fa-solid fa-calendar-days text-[10px]"></i> Bulanan (Tiap Tgl {{ $item->day_of_month }})
                                    </span>
                                @elseif($item->frequency === 'weekly')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-purple-500/15 text-purple-400 border border-purple-500/30">
                                        <i class="fa-solid fa-calendar-week text-[10px]"></i> Mingguan (Tiap {{ $daysOfWeekNames[$item->day_of_week ?? 1] ?? 'Hari' }})
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                                        <i class="fa-solid fa-sun text-[10px]"></i> Harian (Tiap Hari)
                                    </span>
                                @endif
                                <div class="text-[10px] text-slate-500 mt-1">
                                    Mulai: {{ \Carbon\Carbon::parse($item->start_date)->format('d M Y') }}
                                    @if($item->end_date)
                                        &bull; Selesai: {{ \Carbon\Carbon::parse($item->end_date)->format('d M Y') }}
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($item->category)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold" style="background-color: {{ $item->category->color }}15; color: {{ $item->category->color }}; border: 1px solid {{ $item->category->color }}30">
                                        <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $item->category->color }}"></span>
                                        {{ $item->category->name }}
                                    </span>
                                @else
                                    <span class="text-slate-500 italic">Pemasukan Umum</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right font-mono font-bold whitespace-nowrap text-emerald-400 text-sm">
                                + Rp {{ number_format($item->amount, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                @if($item->is_active && $item->next_run_date)
                                    <span class="font-mono text-slate-200 bg-slate-900 px-2.5 py-1 rounded-lg border border-white/10 font-medium">
                                        {{ \Carbon\Carbon::parse($item->next_run_date)->format('d M Y') }}
                                    </span>
                                    @if($item->last_run_date)
                                        <span class="block text-[10px] text-slate-500 mt-1">
                                            Terakhir: {{ \Carbon\Carbon::parse($item->last_run_date)->format('d M Y') }}
                                        </span>
                                    @endif
                                @else
                                    <span class="text-slate-500 text-[11px] italic">Nonaktif / Berakhir</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <form action="{{ route('recurring-incomes.toggle', $item) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold transition {{ $item->is_active ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 hover:bg-emerald-500/30' : 'bg-slate-800 text-slate-400 border border-white/10 hover:bg-slate-700' }}" title="Klik untuk mengubah status aktif/nonaktif">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $item->is_active ? 'bg-emerald-400' : 'bg-slate-500' }}"></span>
                                        <span>{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                    </button>
                                </form>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5">
                                    <!-- Run Now / Sync Button -->
                                    <form action="{{ route('recurring-incomes.run-now', $item) }}" method="POST" title="Cek & Catat Sekarang">
                                        @csrf
                                        <button type="submit" class="p-1.5 text-slate-400 hover:text-emerald-400 hover:bg-emerald-500/10 rounded-lg transition" title="Sinkronkan Hari Ini">
                                            <i class="fa-solid fa-play text-xs"></i>
                                        </button>
                                    </form>

                                    <!-- Edit Button -->
                                    <button onclick="openEditModal({{ json_encode($item) }})" class="p-1.5 text-slate-400 hover:text-white hover:bg-slate-800 rounded-lg transition" title="Edit Jadwal">
                                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                                    </button>

                                    <!-- Delete Button -->
                                    <form action="{{ route('recurring-incomes.destroy', $item) }}" method="POST" onsubmit="return confirmAction(event, 'Hapus aturan pemasukan otomatis \'{{ addslashes($item->name) }}\'? Tindakan ini tidak dapat dibatalkan.', 'Hapus Jadwal Pemasukan')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 rounded-lg transition" title="Hapus">
                                            <i class="fa-solid fa-trash text-xs"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                <i class="fa-solid fa-arrows-rotate text-3xl mb-3 text-slate-600 block"></i>
                                <span class="text-sm font-semibold text-white block">Belum ada jadwal pemasukan otomatis</span>
                                <span class="text-xs text-slate-400 block mt-1">Tambahkan gaji bulanan, freelance mingguan, atau dividen harian Anda agar tercatat otomatis.</span>
                                <button onclick="openModal('addRecurringModal')" class="mt-4 px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-slate-950 font-bold text-xs inline-flex items-center gap-2 transition">
                                    <i class="fa-solid fa-plus"></i> Tambah Jadwal Pertama
                                </button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Jadwal Pemasukan -->
<div id="addRecurringModal" class="fixed inset-0 z-50 hidden bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="glass-card w-full max-w-lg rounded-2xl overflow-hidden shadow-2xl border border-white/10 animate-scale-up">
        <div class="p-6 border-b border-white/5 flex items-center justify-between">
            <h3 class="text-lg font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-calendar-plus text-emerald-400"></i>
                <span>Setel Pemasukan Otomatis</span>
            </h3>
            <button onclick="closeModal('addRecurringModal')" class="text-slate-400 hover:text-white transition">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form action="{{ route('recurring-incomes.store') }}" method="POST" class="p-6 space-y-4">
            @csrf

            <!-- Nama Sumber Pemasukan -->
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Nama / Sumber Pemasukan</label>
                <input type="text" name="name" required placeholder="Contoh: Gaji Bulanan, Freelance Desain, Uang Saku" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
            </div>

            <!-- Nominal & Kategori -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Nominal (Rp)</label>
                    <input type="number" name="amount" required min="1" step="any" placeholder="Contoh: 10000000" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white font-mono text-sm focus:outline-none focus:border-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Kategori Pemasukan</label>
                    <select name="category_id" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
                        <option value="">-- Tanpa Kategori Khusus --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Frekuensi Pemasukan -->
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Frekuensi Perulangan</label>
                <select name="frequency" id="addFrequency" onchange="toggleFrequencyFields('add')" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500 font-semibold">
                    <option value="monthly" selected>Bulanan (Tiap Tanggal Tertentu)</option>
                    <option value="weekly">Mingguan (Tiap Hari Tertentu)</option>
                    <option value="daily">Harian (Setiap Hari)</option>
                </select>
            </div>

            <!-- Tanggal Bulanan (Conditional) -->
            <div id="addDayOfMonthWrapper">
                <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Tanggal Masuk (1 - 31)</label>
                <div class="flex items-center gap-2">
                    <input type="number" name="day_of_month" id="addDayOfMonth" min="1" max="31" value="{{ date('j') }}" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white font-mono text-sm focus:outline-none focus:border-emerald-500">
                    <span class="text-xs text-slate-400 whitespace-nowrap">tiap bulan</span>
                </div>
                <p class="text-[11px] text-slate-500 mt-1">Jika bulan memiliki hari lebih sedikit (misal 28 Feb), otomatis disesuaikan ke hari terakhir bulan.</p>
            </div>

            <!-- Hari Mingguan (Conditional) -->
            <div id="addDayOfWeekWrapper" class="hidden">
                <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Hari Penerimaan</label>
                <select name="day_of_week" id="addDayOfWeek" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
                    <option value="1">Senin</option>
                    <option value="2">Selasa</option>
                    <option value="3">Rabu</option>
                    <option value="4">Kamis</option>
                    <option value="5">Jumat</option>
                    <option value="6">Sabtu</option>
                    <option value="0">Minggu</option>
                </select>
            </div>

            <!-- Metode Pembayaran & Tanggal Mulai -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Metode Masuk</label>
                    <select name="payment_method" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
                        <option value="bank_transfer">Transfer Bank (BCA/Mandiri/BRI)</option>
                        <option value="e_wallet">E-Wallet (GoPay/OVO/Dana)</option>
                        <option value="cash">Uang Tunai / Cash</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Mulai Berlaku Tanggal</label>
                    <input type="date" name="start_date" value="{{ date('Y-m-d') }}" required class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
                </div>
            </div>

            <!-- Catatan Tambahan -->
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Catatan Tambahan (Opsional)</label>
                <input type="text" name="notes" placeholder="Contoh: Transfer gaji PT ABC Payroll" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-white/5">
                <button type="button" onclick="closeModal('addRecurringModal')" class="px-5 py-2.5 rounded-xl border border-white/10 text-slate-300 text-xs font-semibold hover:bg-slate-800 transition">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 text-slate-950 font-bold text-xs shadow-lg shadow-emerald-500/20 transition">
                    Simpan & Aktifkan Jadwal
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Jadwal Pemasukan -->
<div id="editRecurringModal" class="fixed inset-0 z-50 hidden bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="glass-card w-full max-w-lg rounded-2xl overflow-hidden shadow-2xl border border-white/10 animate-scale-up">
        <div class="p-6 border-b border-white/5 flex items-center justify-between">
            <h3 class="text-lg font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-pen-to-square text-emerald-400"></i>
                <span>Edit Jadwal Pemasukan</span>
            </h3>
            <button onclick="closeModal('editRecurringModal')" class="text-slate-400 hover:text-white transition">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="editRecurringForm" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Nama / Sumber Pemasukan</label>
                <input type="text" id="editName" name="name" required class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Nominal (Rp)</label>
                    <input type="number" id="editAmount" name="amount" required min="1" step="any" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white font-mono text-sm focus:outline-none focus:border-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Kategori Pemasukan</label>
                    <select id="editCategoryId" name="category_id" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
                        <option value="">-- Tanpa Kategori Khusus --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Frekuensi Perulangan</label>
                <select name="frequency" id="editFrequency" onchange="toggleFrequencyFields('edit')" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500 font-semibold">
                    <option value="monthly">Bulanan (Tiap Tanggal Tertentu)</option>
                    <option value="weekly">Mingguan (Tiap Hari Tertentu)</option>
                    <option value="daily">Harian (Setiap Hari)</option>
                </select>
            </div>

            <div id="editDayOfMonthWrapper">
                <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Tanggal Masuk (1 - 31)</label>
                <div class="flex items-center gap-2">
                    <input type="number" name="day_of_month" id="editDayOfMonth" min="1" max="31" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white font-mono text-sm focus:outline-none focus:border-emerald-500">
                    <span class="text-xs text-slate-400 whitespace-nowrap">tiap bulan</span>
                </div>
            </div>

            <div id="editDayOfWeekWrapper" class="hidden">
                <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Hari Penerimaan</label>
                <select name="day_of_week" id="editDayOfWeek" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
                    <option value="1">Senin</option>
                    <option value="2">Selasa</option>
                    <option value="3">Rabu</option>
                    <option value="4">Kamis</option>
                    <option value="5">Jumat</option>
                    <option value="6">Sabtu</option>
                    <option value="0">Minggu</option>
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Metode Masuk</label>
                    <select id="editPaymentMethod" name="payment_method" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
                        <option value="bank_transfer">Transfer Bank (BCA/Mandiri/BRI)</option>
                        <option value="e_wallet">E-Wallet (GoPay/OVO/Dana)</option>
                        <option value="cash">Uang Tunai / Cash</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Mulai Berlaku Tanggal</label>
                    <input type="date" id="editStartDate" name="start_date" required class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Catatan Tambahan (Opsional)</label>
                <input type="text" id="editNotes" name="notes" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
            </div>

            <div class="flex items-center gap-2 pt-2">
                <input type="checkbox" id="editIsActive" name="is_active" value="1" class="rounded border-white/10 text-emerald-500 focus:ring-0">
                <label for="editIsActive" class="text-xs font-semibold text-slate-300">Jadwal Aktif</label>
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-white/5">
                <button type="button" onclick="closeModal('editRecurringModal')" class="px-5 py-2.5 rounded-xl border border-white/10 text-slate-300 text-xs font-semibold hover:bg-slate-800 transition">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-slate-950 font-bold text-xs shadow-lg shadow-emerald-500/20 transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleFrequencyFields(prefix) {
    const freq = document.getElementById(prefix + 'Frequency').value;
    const dayOfMonthWrapper = document.getElementById(prefix + 'DayOfMonthWrapper');
    const dayOfWeekWrapper = document.getElementById(prefix + 'DayOfWeekWrapper');

    if (freq === 'monthly') {
        dayOfMonthWrapper.classList.remove('hidden');
        dayOfWeekWrapper.classList.add('hidden');
    } else if (freq === 'weekly') {
        dayOfMonthWrapper.classList.add('hidden');
        dayOfWeekWrapper.classList.remove('hidden');
    } else {
        dayOfMonthWrapper.classList.add('hidden');
        dayOfWeekWrapper.classList.add('hidden');
    }
}

function openEditModal(item) {
    document.getElementById('editRecurringForm').action = `/recurring-incomes/${item.id}`;
    document.getElementById('editName').value = item.name;
    document.getElementById('editAmount').value = item.amount;
    document.getElementById('editCategoryId').value = item.category_id || '';
    document.getElementById('editFrequency').value = item.frequency;
    document.getElementById('editDayOfMonth').value = item.day_of_month || 1;
    document.getElementById('editDayOfWeek').value = item.day_of_week ?? 1;
    document.getElementById('editPaymentMethod').value = item.payment_method || 'bank_transfer';
    document.getElementById('editStartDate').value = item.start_date.substring(0, 10);
    document.getElementById('editNotes').value = item.notes || '';
    document.getElementById('editIsActive').checked = !!item.is_active;

    toggleFrequencyFields('edit');
    openModal('editRecurringModal');
}
</script>
@endsection
