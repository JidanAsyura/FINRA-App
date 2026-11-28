@extends('layouts.app')

@php
    $headerTitle = 'Pencatatan & Analisis Transaksi';
@endphp

@section('content')
<div class="space-y-6">

    <!-- Header & Summary Stats -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-2 border-b border-white/5">
        <div>
            <h2 class="text-2xl font-extrabold text-white tracking-tight">Manajemen Transaksi</h2>
            <p class="text-xs text-slate-400 mt-0.5">Rekam pengeluaran dan pemasukan, klasifikasi otomatis AI, dan deteksi lonjakan anomali</p>
        </div>

        <div class="flex flex-wrap items-center gap-3 self-start md:self-auto">
            <button onclick="openModal('receiptScannerModal')" class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-500/20 hover:bg-indigo-500/30 text-indigo-300 hover:text-white border border-indigo-500/30 font-bold text-xs transition shadow-md shadow-indigo-500/10 active:scale-95">
                <i class="fa-solid fa-camera text-indigo-400"></i>
                <span>Foto Struk Belanja</span>
            </button>

            <a href="{{ route('transactions.email-import') }}" class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-slate-300 hover:text-white border border-white/10 font-bold text-xs transition shadow-md active:scale-95">
                <i class="fa-solid fa-envelope-open-text text-amber-400"></i>
                <span>Import Email Mutasi</span>
            </a>

            <button onclick="openModal('quickAddTransactionModal')" class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs transition shadow-md shadow-emerald-500/20 active:scale-95">
                <i class="fa-solid fa-plus"></i>
                <span>Catat Transaksi Manual</span>
            </button>
        </div>
    </div>

    <!-- Quick Stat Chips -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="glass-card p-4 rounded-xl flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Pemasukan</span>
                <div class="text-xl font-bold font-mono text-emerald-400 mt-1">
                    Rp {{ number_format($totalIncome, 0, ',', '.') }}
                </div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-500/15 text-emerald-400 flex items-center justify-center">
                <i class="fa-solid fa-arrow-down-left"></i>
            </div>
        </div>

        <div class="glass-card p-4 rounded-xl flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Pengeluaran</span>
                <div class="text-xl font-bold font-mono text-rose-400 mt-1">
                    Rp {{ number_format($totalExpense, 0, ',', '.') }}
                </div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-rose-500/15 text-rose-400 flex items-center justify-center">
                <i class="fa-solid fa-arrow-up-right"></i>
            </div>
        </div>

        <div class="glass-card p-4 rounded-xl flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Deteksi Anomali</span>
                <div class="text-xl font-bold font-mono text-amber-400 mt-1">
                    {{ $anomalyCount }} Transaksi
                </div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-500/15 text-amber-400 flex items-center justify-center">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
        </div>
    </div>

    <!-- Filters Bar Form -->
    <div class="glass-card p-4 rounded-2xl">
        <form method="GET" action="{{ route('transactions.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <!-- Search -->
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-xs"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari transaksi..." class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-900 border border-white/10 text-white placeholder-slate-500 text-xs focus:outline-none focus:border-emerald-500">
            </div>

            <!-- Type -->
            <div>
                <select name="type" class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-white/10 text-white text-xs focus:outline-none focus:border-emerald-500">
                    <option value="">Semua Tipe</option>
                    <option value="expense" {{ request('type') === 'expense' ? 'selected' : '' }}>Pengeluaran</option>
                    <option value="income" {{ request('type') === 'income' ? 'selected' : '' }}>Pemasukan</option>
                </select>
            </div>

            <!-- Category -->
            <div>
                <select name="category_id" class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-white/10 text-white text-xs focus:outline-none focus:border-emerald-500">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                            [{{ strtoupper($cat->type) }}] {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Month -->
            <div>
                <input type="month" name="month" value="{{ request('month') }}" class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-white/10 text-white text-xs font-mono focus:outline-none focus:border-emerald-500">
            </div>

            <!-- Action buttons & Anomaly toggle -->
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 px-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs transition">
                    Filter
                </button>
                @if(request()->hasAny(['search', 'type', 'category_id', 'month', 'anomaly_only']))
                    <a href="{{ route('transactions.index') }}" class="py-2 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 border border-white/10 text-slate-400 hover:text-white text-xs transition" title="Reset filter">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
                <label class="flex items-center gap-1.5 px-2.5 py-2 rounded-xl border border-amber-500/30 bg-amber-500/10 text-amber-300 text-xs font-semibold cursor-pointer whitespace-nowrap">
                    <input type="checkbox" name="anomaly_only" value="1" {{ request('anomaly_only') ? 'checked' : '' }} onchange="this.form.submit()" class="rounded border-amber-500 text-amber-500 focus:ring-0">
                    <span>Anomali</span>
                </label>
            </div>
        </form>
    </div>

    <!-- Transactions Table -->
    <div class="glass-card rounded-2xl overflow-hidden border border-white/5">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-900/60 text-slate-400 uppercase font-bold tracking-wider text-[10px] border-b border-white/5">
                    <tr>
                        <th class="px-6 py-4">Tanggal</th>
                        <th class="px-6 py-4">Deskripsi</th>
                        <th class="px-6 py-4">Kategori</th>
                        <th class="px-6 py-4">Metode Bayar</th>
                        <th class="px-6 py-4 text-right">Nominal</th>
                        <th class="px-6 py-4 text-center">Status / Anomali</th>
                        <th class="px-6 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5">
                    @forelse($transactions as $tx)
                        <tr class="hover:bg-slate-900/40 transition">
                            <td class="px-6 py-4 font-mono text-slate-400 whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($tx->date)->format('d M Y') }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-white">{{ $tx->description }}</div>
                                @if($tx->notes)
                                    <div class="text-[11px] text-slate-400 mt-0.5">{{ $tx->notes }}</div>
                                @endif
                                @if($tx->anomaly_reason)
                                    <div class="text-[11px] text-amber-300/90 mt-1 flex items-center gap-1">
                                        <i class="fa-solid fa-triangle-exclamation text-[10px]"></i>
                                        <span>{{ $tx->anomaly_reason }}</span>
                                    </div>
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
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/40">
                                        <i class="fa-solid fa-triangle-exclamation"></i> Lonjakan
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-medium bg-emerald-500/10 text-emerald-400">
                                        Normal
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-2">
                                    <button onclick="openEditModal({{ json_encode($tx) }})" class="p-1.5 text-slate-400 hover:text-white hover:bg-slate-800 rounded-lg transition" title="Edit">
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
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                Tidak ada transaksi yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transactions->hasPages())
            <div class="px-6 py-4 border-t border-white/5 bg-slate-900/40">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
