@extends('layouts.app')

@php
    $headerTitle = 'Deteksi Anomali & Peringatan Keuangan';
@endphp

@section('content')
<div class="space-y-6">

    <!-- Header & Action Button -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-white/5">
        <div>
            <h2 class="text-2xl font-extrabold text-white tracking-tight flex items-center gap-2">
                <span>Pusat Peringatan & Deteksi Anomali</span>
                @if($unreadCount > 0)
                    <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/40">
                        {{ $unreadCount }} Belum Dibaca
                    </span>
                @endif
            </h2>
            <p class="text-xs text-slate-400 mt-0.5">Notifikasi otomatis lonjakan pengeluaran tidak biasa, limit anggaran menipis, atau target tercapai</p>
        </div>

        @if($unreadCount > 0)
            <form action="{{ route('alerts.read-all') }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 border border-white/10 text-slate-300 hover:text-white text-xs font-semibold transition flex items-center gap-2">
                    <i class="fa-solid fa-check-double text-emerald-400"></i>
                    <span>Tandai Semua Dibaca</span>
                </button>
            </form>
        @endif
    </div>

    <!-- Alert Cards List -->
    <div class="space-y-3">
        @forelse($alerts as $alt)
            <div class="glass-card p-5 rounded-2xl border transition duration-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4 {{ ! $alt->is_read ? 'border-amber-500/30 bg-amber-500/5' : 'border-white/5' }}">
                <div class="flex items-start gap-4">
                    <!-- Icon -->
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 mt-0.5 text-base {{ $alt->severity === 'danger' ? 'bg-rose-500/20 text-rose-400' : ($alt->severity === 'warning' ? 'bg-amber-500/20 text-amber-400' : 'bg-indigo-500/20 text-indigo-400') }}">
                        @if($alt->type === 'anomaly')
                            <i class="fa-solid fa-arrow-trend-up"></i>
                        @elseif($alt->type === 'budget_exceeded')
                            <i class="fa-solid fa-circle-exclamation"></i>
                        @else
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        @endif
                    </div>

                    <!-- Content -->
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <h4 class="text-sm font-bold text-white">{{ $alt->title }}</h4>
                            @if(! $alt->is_read)
                                <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                            @endif
                            <span class="text-[10px] text-slate-500 font-mono">{{ $alt->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-xs text-slate-300 max-w-2xl leading-relaxed">{{ $alt->message }}</p>
                    </div>
                </div>

                <!-- Action Links -->
                <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
                    @if($alt->action_url)
                        <a href="{{ route('alerts.read', $alt) }}" class="px-3.5 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 border border-white/10 text-xs font-semibold text-white transition flex items-center gap-1.5">
                            <span>Periksa</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    @else
                        @if(! $alt->is_read)
                            <a href="{{ route('alerts.read', $alt) }}" class="px-3 py-1 rounded-xl bg-slate-900 border border-white/10 text-[11px] text-slate-400 hover:text-white transition">
                                Tandai Dibaca
                            </a>
                        @endif
                    @endif
                </div>
            </div>
        @empty
            <div class="p-12 text-center glass-card rounded-2xl">
                <i class="fa-solid fa-bell-slash text-3xl text-slate-600 mb-3 block"></i>
                <h4 class="text-base font-bold text-white mb-1">Tidak Ada Peringatan Keuangan</h4>
                <p class="text-xs text-slate-400">Pengeluaran Anda terpantau normal dan tidak ada anomali atau batas anggaran yang terlampaui saat ini.</p>
            </div>
        @endforelse
    </div>

    @if($alerts->hasPages())
        <div class="glass-card p-4 rounded-2xl border border-white/5">
            {{ $alerts->links() }}
        </div>
    @endif

</div>
@endsection
