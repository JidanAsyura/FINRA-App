<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950 text-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'FINRA' }} — Financial Analytics Assistant AI</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <!-- Font Awesome / Icons via CDN for smooth rich UI -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Chart.js via CDN as fallback / immediate availability -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <script>
        // Immediately apply saved theme to prevent flash of wrong mode
        (function() {
            const savedTheme = localStorage.getItem('finra_theme') || (window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark');
            if (savedTheme === 'light') {
                document.documentElement.classList.remove('dark');
                document.documentElement.classList.add('light');
            } else {
                document.documentElement.classList.add('dark');
                document.documentElement.classList.remove('light');
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        }
        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
        .glass-card {
            background: rgba(15, 23, 42, 0.75);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .glass-nav {
            background: rgba(2, 6, 23, 0.85);
            backdrop-filter: blur(16px);
            border-right: 1px solid rgba(255, 255, 255, 0.07);
        }
        .gradient-brand {
            background: linear-gradient(135deg, #10b981 0%, #3b82f6 50%, #8b5cf6 100%);
        }
        .gradient-brand-text {
            background: linear-gradient(135deg, #34d399 0%, #60a5fa 50%, #a78bfa 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        /* Custom scrollbars */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: rgba(15, 23, 42, 0.5);
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.2);
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(148, 163, 184, 0.4);
        }
    </style>
</head>
<body class="h-full flex flex-col antialiased selection:bg-emerald-500 selection:text-white bg-slate-950">

    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar Desktop -->
        <aside class="hidden lg:flex lg:flex-col lg:w-72 glass-nav z-30 shrink-0">
            <!-- Brand Logo -->
            <div class="h-20 flex items-center px-6 border-b border-white/5 justify-between">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group">
                    <div class="w-11 h-11 rounded-xl gradient-brand flex items-center justify-center shadow-lg shadow-emerald-500/20 group-hover:scale-105 transition-transform duration-300">
                        <i class="fa-solid fa-brain text-white text-xl"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="text-xl font-extrabold tracking-tight text-white font-mono">FINRA</span>
                            <span class="px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-emerald-500/20 text-emerald-400 rounded border border-emerald-500/30">AI</span>
                        </div>
                        <p class="text-[11px] text-slate-400 font-medium">Financial Analytics Assistant</p>
                    </div>
                </a>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 overflow-y-auto px-4 py-6 space-y-1.5">
                <div class="px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Menu Utama</div>

                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('dashboard') ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-chart-pie text-base w-5 text-center {{ request()->routeIs('dashboard') ? 'text-emerald-400' : 'text-slate-400' }}"></i>
                    <span>Dashboard & Metrik</span>
                </a>

                <a href="{{ route('transactions.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('transactions.index') ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-receipt text-base w-5 text-center {{ request()->routeIs('transactions.index') ? 'text-emerald-400' : 'text-slate-400' }}"></i>
                    <span>Pencatatan Transaksi</span>
                </a>

                <a href="{{ route('transactions.email-import') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('transactions.email-import') ? 'bg-indigo-500/15 text-indigo-400 border border-indigo-500/30 shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-envelope-open-text text-base w-5 text-center {{ request()->routeIs('transactions.email-import') ? 'text-indigo-400' : 'text-slate-400' }}"></i>
                    <div class="flex items-center justify-between flex-1">
                        <span>Import Email Mutasi</span>
                        <span class="px-1.5 py-0.5 text-[9px] font-bold uppercase rounded bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">Auto</span>
                    </div>
                </a>

                <a href="{{ route('recurring-incomes.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('recurring-incomes.*') ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-arrows-rotate text-base w-5 text-center {{ request()->routeIs('recurring-incomes.*') ? 'text-emerald-400' : 'text-slate-400' }}"></i>
                    <div class="flex items-center justify-between flex-1">
                        <span>Pemasukan Rutin</span>
                        <span class="px-1.5 py-0.5 text-[9px] font-bold uppercase rounded bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">Auto</span>
                    </div>
                </a>

                <a href="{{ route('budgets.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('budgets.*') ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-calculator text-base w-5 text-center {{ request()->routeIs('budgets.*') ? 'text-emerald-400' : 'text-slate-400' }}"></i>
                    <span>Anggaran Cerdas</span>
                </a>

                <a href="{{ route('forecast.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('forecast.*') ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-arrow-trend-up text-base w-5 text-center {{ request()->routeIs('forecast.*') ? 'text-emerald-400' : 'text-slate-400' }}"></i>
                    <span>Prediksi & Runway</span>
                </a>

                <a href="{{ route('goals.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('goals.*') ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-bullseye text-base w-5 text-center {{ request()->routeIs('goals.*') ? 'text-emerald-400' : 'text-slate-400' }}"></i>
                    <span>Target Finansial (Goals)</span>
                </a>

                <div class="pt-5 px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Strategi & Masa Depan</div>

                <a href="{{ route('financial-freedom.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('financial-freedom.*') ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-umbrella-beach text-base w-5 text-center {{ request()->routeIs('financial-freedom.*') ? 'text-emerald-400' : 'text-slate-400' }}"></i>
                    <span>Financial Freedom (FIRE)</span>
                </a>

                <a href="{{ route('investments.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('investments.*') ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-coins text-base w-5 text-center {{ request()->routeIs('investments.*') ? 'text-emerald-400' : 'text-slate-400' }}"></i>
                    <span>Rekomendasi Investasi</span>
                </a>

                <a href="{{ route('reports.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('reports.*') ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                    <i class="fa-solid fa-file-waveform text-base w-5 text-center {{ request()->routeIs('reports.*') ? 'text-emerald-400' : 'text-slate-400' }}"></i>
                    <span>Ringkasan & Laporan</span>
                </a>

                <div class="pt-5 px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">AI Intelligence</div>

                <a href="{{ route('chatbot.index') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('chatbot.*') ? 'bg-indigo-500/20 text-indigo-300 border border-indigo-500/40 shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-comments text-base w-5 text-center text-indigo-400"></i>
                        <span>Tanya FINRA AI</span>
                    </div>
                    <span class="flex h-2 w-2 relative">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-indigo-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-indigo-500"></span>
                    </span>
                </a>

                <a href="{{ route('alerts.index') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('alerts.*') ? 'bg-amber-500/15 text-amber-300 border border-amber-500/30 shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-triangle-exclamation text-base w-5 text-center text-amber-400"></i>
                        <span>Deteksi Anomali</span>
                    </div>
                    @php
                        $sidebarUnreadCount = \App\Models\FinancialAlert::where('is_read', false)->count();
                    @endphp
                    @if($sidebarUnreadCount > 0)
                        <span class="px-2 py-0.5 text-xs font-bold rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/40">
                            {{ $sidebarUnreadCount }}
                        </span>
                    @endif
                </a>
            </nav>

            <!-- Quick Action Button in Sidebar -->
            <div class="p-4 border-t border-white/5 space-y-3">
                <button onclick="openModal('quickAddTransactionModal')" class="w-full flex items-center justify-center gap-2.5 py-3 px-4 rounded-xl font-bold text-sm bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 shadow-lg shadow-emerald-500/20 hover:shadow-emerald-500/30 transition-all duration-200 active:scale-[0.98]">
                    <i class="fa-solid fa-plus text-xs"></i>
                    <span>Catat Transaksi</span>
                </button>

                @auth
                    <div class="pt-2 border-t border-white/5 flex items-center justify-between">
                        <div class="flex items-center gap-2.5 overflow-hidden">
                            @if(Auth::user()->avatar)
                                <img src="{{ Auth::user()->avatar }}" alt="Avatar" referrerpolicy="no-referrer" onerror="this.onerror=null; this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden');" class="w-8 h-8 rounded-xl object-cover shrink-0 border border-white/10">
                                <div class="hidden w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 flex items-center justify-center font-bold text-xs shrink-0 font-mono">
                                    {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                                </div>
                            @else
                                <div class="w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 flex items-center justify-center font-bold text-xs shrink-0 font-mono">
                                    {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                                </div>
                            @endif
                            <div class="overflow-hidden">
                                <h4 class="text-xs font-bold text-white truncate">{{ Auth::user()->name }}</h4>
                                <p class="text-[10px] text-slate-400 truncate">{{ Auth::user()->email }}</p>
                            </div>
                        </div>

                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="p-2 text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 rounded-xl transition" title="Keluar">
                                <i class="fa-solid fa-arrow-right-from-bracket text-xs"></i>
                            </button>
                        </form>
                    </div>
                @endauth
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Topbar Header -->
            <header class="h-16 sm:h-20 glass-card !border-x-0 !border-t-0 flex items-center justify-between px-3.5 sm:px-6 lg:px-10 z-20 shrink-0">
                <div class="flex items-center gap-2 sm:gap-4 min-w-0">
                    <!-- Mobile Menu Button -->
                    <button type="button" onclick="toggleMobileNav()" class="lg:hidden p-2 text-slate-400 hover:text-white hover:bg-slate-800 rounded-xl transition shrink-0" aria-label="Menu Navigasi">
                        <i class="fa-solid fa-bars text-base sm:text-lg"></i>
                    </button>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-xl lg:text-2xl font-bold text-white tracking-tight truncate">{{ $headerTitle ?? 'Dashboard Analitik' }}</h1>
                        <p class="text-xs text-slate-400 font-medium hidden md:block">FINRA Intelligence — Asisten Analitik Finansial & Proyeksi Cerdas</p>
                    </div>
                </div>

                <!-- Right Header Actions -->
                <div class="flex items-center gap-1.5 sm:gap-3">
                    <!-- Date Indicator -->
                    <div class="hidden md:flex items-center gap-2 px-3.5 py-1.5 rounded-lg bg-slate-900 border border-white/5 text-xs text-slate-300 font-mono">
                        <i class="fa-regular fa-calendar text-emerald-400"></i>
                        <span>{{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</span>
                    </div>

                    <!-- Alerts Bell -->
                    @php
                        $headerAlerts = \App\Models\FinancialAlert::where('is_read', false)->latest()->take(4)->get();
                        $unreadAlertCount = \App\Models\FinancialAlert::where('is_read', false)->count();
                    @endphp
                    <div class="relative" id="alertDropdownContainer">
                        <a href="{{ route('alerts.index') }}" class="relative p-2 sm:p-2.5 rounded-xl bg-slate-900/80 hover:bg-slate-800 border border-white/5 text-slate-300 hover:text-white transition flex items-center justify-center" aria-label="Notifikasi">
                            <i class="fa-regular fa-bell text-sm sm:text-base"></i>
                            @if($unreadAlertCount > 0)
                                <span class="absolute -top-1 -right-1 flex h-4 w-4 items-center justify-center rounded-full bg-amber-500 text-[9px] sm:text-[10px] font-bold text-slate-950 ring-2 ring-slate-950 animate-pulse">
                                    {{ $unreadAlertCount }}
                                </span>
                            @endif
                        </a>
                    </div>

                    <!-- Dark / Light Theme Toggle -->
                    <button type="button" onclick="toggleTheme()" class="p-2 sm:p-2.5 rounded-xl bg-slate-900/80 hover:bg-slate-800 border border-white/5 text-amber-400 hover:text-amber-300 transition flex items-center justify-center group" title="Beralih Mode Gelap / Terang">
                        <i class="fa-solid fa-moon text-sm sm:text-base theme-toggle-icon group-hover:rotate-12 transition-transform duration-300"></i>
                    </button>

                    <!-- Chat with FINRA Shortcut -->
                    <a href="{{ route('chatbot.index') }}" class="hidden sm:flex items-center gap-2 px-3.5 py-2 rounded-xl bg-indigo-500/15 hover:bg-indigo-500/25 border border-indigo-500/30 text-indigo-300 hover:text-indigo-200 text-xs font-semibold transition">
                        <i class="fa-solid fa-robot"></i>
                        <span>Tanya FINRA AI</span>
                    </a>

                    <!-- Scan Receipt Shortcut -->
                    <button onclick="openModal('receiptScannerModal')" class="flex items-center gap-1.5 sm:gap-2 p-2 sm:px-3.5 sm:py-2 rounded-xl bg-indigo-500/20 hover:bg-indigo-500/30 text-indigo-300 hover:text-white border border-indigo-500/30 text-xs font-semibold transition active:scale-95" title="Foto / Scan Struk Belanja">
                        <i class="fa-solid fa-camera text-indigo-400 text-sm sm:text-base"></i>
                        <span class="hidden md:inline">Scan Struk</span>
                    </button>

                    <!-- Topbar Quick Add Button -->
                    <button onclick="openModal('quickAddTransactionModal')" class="flex items-center gap-1.5 sm:gap-2 px-2.5 sm:px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs transition shadow-sm shadow-emerald-500/20 active:scale-95" title="Tambah Transaksi Cepat">
                        <i class="fa-solid fa-plus text-xs sm:text-sm"></i>
                        <span class="hidden sm:inline">Tambah</span>
                    </button>

                    @auth
                        <div class="flex items-center gap-2.5 pl-2 sm:pl-3 border-l border-white/10">
                            <div class="hidden sm:block text-right">
                                <span class="text-xs font-bold text-white block">{{ Auth::user()->name }}</span>
                                <span class="text-[10px] text-emerald-400 font-mono">Online</span>
                            </div>
                            @if(Auth::user()->avatar)
                                <img src="{{ Auth::user()->avatar }}" alt="Avatar" referrerpolicy="no-referrer" onerror="this.onerror=null; this.classList.add('hidden'); document.getElementById('userFallbackInitials')?.classList.remove('hidden');" class="w-8 h-8 rounded-xl object-cover border border-white/10">
                                <div id="userFallbackInitials" class="hidden w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 flex items-center justify-center font-bold text-xs font-mono">
                                    {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                                </div>
                            @else
                                <div class="w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 flex items-center justify-center font-bold text-xs font-mono">
                                    {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                                </div>
                            @endif
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="p-2 text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 rounded-xl transition text-xs" title="Keluar / Logout">
                                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                                </button>
                            </form>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs transition">
                            Masuk
                        </a>
                    @endauth
                </div>
            </header>

            <!-- Flash Toast Notifications (Automated Pop-ups) -->
            @if(session('success'))
                <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        showFinraToast(@json(session('success')), 'success');
                    });
                </script>
            @endif

            @if(session('error'))
                <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        showFinraToast(@json(session('error')), 'error');
                    });
                </script>
            @endif

            @if(session('info'))
                <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        showFinraToast(@json(session('info')), 'info');
                    });
                </script>
            @endif

            <!-- Main Scrollable Body (Added pb-24 for mobile bottom bar space) -->
            <main class="flex-1 overflow-y-auto px-4 sm:px-6 lg:px-10 py-4 sm:py-6 pb-24 lg:pb-8">
                {{ $slot ?? '' }}
                @yield('content')
            </main>
        </div>
    </div>

    <!-- Mobile Native-Style Bottom Navigation Bar (Visible on mobile/tablet, hidden on desktop) -->
    <nav class="lg:hidden fixed bottom-0 left-0 right-0 z-40 glass-nav !border-r-0 !border-t !border-white/10 px-2 py-1.5 backdrop-blur-xl shadow-2xl safe-bottom">
        <div class="flex items-center justify-around max-w-lg mx-auto">
            <!-- 1. Home / Dashboard -->
            <a href="{{ route('dashboard') }}" class="flex flex-col items-center gap-1 py-1 px-2.5 rounded-xl transition {{ request()->routeIs('dashboard') ? 'text-emerald-400 font-bold' : 'text-slate-400 hover:text-slate-200' }}">
                <i class="fa-solid fa-chart-pie text-base"></i>
                <span class="text-[10px] tracking-tight">Home</span>
            </a>

            <!-- 2. Transactions -->
            <a href="{{ route('transactions.index') }}" class="flex flex-col items-center gap-1 py-1 px-2.5 rounded-xl transition {{ request()->routeIs('transactions.*') ? 'text-emerald-400 font-bold' : 'text-slate-400 hover:text-slate-200' }}">
                <i class="fa-solid fa-receipt text-base"></i>
                <span class="text-[10px] tracking-tight">Transaksi</span>
            </a>

            <!-- 3. Floating Quick Add Button (Center Action) -->
            <div class="-mt-5">
                <button type="button" onclick="openModal('quickAddTransactionModal')" class="w-12 h-12 rounded-full bg-gradient-to-tr from-emerald-500 to-teal-400 text-slate-950 flex items-center justify-center text-lg shadow-lg shadow-emerald-500/40 active:scale-95 transition-transform" aria-label="Tambah Transaksi Cepat">
                    <i class="fa-solid fa-plus font-black"></i>
                </button>
            </div>

            <!-- 4. Budgets & Goals -->
            <a href="{{ route('budgets.index') }}" class="flex flex-col items-center gap-1 py-1 px-2.5 rounded-xl transition {{ request()->routeIs('budgets.*') ? 'text-emerald-400 font-bold' : 'text-slate-400 hover:text-slate-200' }}">
                <i class="fa-solid fa-calculator text-base"></i>
                <span class="text-[10px] tracking-tight">Anggaran</span>
            </a>

            <!-- 5. Chat AI Assistant -->
            <a href="{{ route('chatbot.index') }}" class="flex flex-col items-center gap-1 py-1 px-2.5 rounded-xl transition {{ request()->routeIs('chatbot.*') ? 'text-indigo-400 font-bold' : 'text-slate-400 hover:text-slate-200' }}">
                <i class="fa-solid fa-robot text-base"></i>
                <span class="text-[10px] tracking-tight">FINRA AI</span>
            </a>
        </div>
    </nav>

    <!-- Mobile Navigation Drawer -->
    <div id="mobileNavBackdrop" onclick="toggleMobileNav()" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm z-40 hidden transition-opacity"></div>
    <aside id="mobileNavDrawer" class="fixed top-0 bottom-0 left-0 w-72 glass-nav z-50 transform -translate-x-full transition-transform duration-300 flex flex-col">
        <div class="h-20 flex items-center justify-between px-6 border-b border-white/5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl gradient-brand flex items-center justify-center">
                    <i class="fa-solid fa-brain text-white text-lg"></i>
                </div>
                <span class="text-xl font-extrabold text-white font-mono">FINRA</span>
            </div>
            <button onclick="toggleMobileNav()" class="p-2 text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-4 py-6 space-y-1.5">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('dashboard') ? 'bg-emerald-500/15 text-emerald-400' : 'text-slate-300 hover:bg-slate-800' }}">
                <i class="fa-solid fa-chart-pie w-5"></i>
                <span>Dashboard & Metrik</span>
            </a>
            <a href="{{ route('transactions.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('transactions.index') ? 'bg-emerald-500/15 text-emerald-400' : 'text-slate-300 hover:bg-slate-800' }}">
                <i class="fa-solid fa-receipt w-5"></i>
                <span>Pencatatan Transaksi</span>
            </a>
            <a href="{{ route('transactions.email-import') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('transactions.email-import') ? 'bg-indigo-500/15 text-indigo-400' : 'text-slate-300 hover:bg-slate-800' }}">
                <i class="fa-solid fa-envelope-open-text w-5 text-amber-400"></i>
                <span>Import Email Mutasi</span>
            </a>
            <a href="{{ route('recurring-incomes.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('recurring-incomes.*') ? 'bg-emerald-500/15 text-emerald-400' : 'text-slate-300 hover:bg-slate-800' }}">
                <i class="fa-solid fa-arrows-rotate w-5 text-emerald-400"></i>
                <span>Pemasukan Rutin (Auto)</span>
            </a>
            <a href="{{ route('budgets.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('budgets.*') ? 'bg-emerald-500/15 text-emerald-400' : 'text-slate-300 hover:bg-slate-800' }}">
                <i class="fa-solid fa-calculator w-5"></i>
                <span>Anggaran Cerdas</span>
            </a>
            <a href="{{ route('forecast.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('forecast.*') ? 'bg-emerald-500/15 text-emerald-400' : 'text-slate-300 hover:bg-slate-800' }}">
                <i class="fa-solid fa-arrow-trend-up w-5"></i>
                <span>Prediksi & Runway</span>
            </a>
            <a href="{{ route('goals.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('goals.*') ? 'bg-emerald-500/15 text-emerald-400' : 'text-slate-300 hover:bg-slate-800' }}">
                <i class="fa-solid fa-bullseye w-5"></i>
                <span>Target Finansial</span>
            </a>
            <a href="{{ route('financial-freedom.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('financial-freedom.*') ? 'bg-emerald-500/15 text-emerald-400' : 'text-slate-300 hover:bg-slate-800' }}">
                <i class="fa-solid fa-umbrella-beach w-5"></i>
                <span>Financial Freedom (FIRE)</span>
            </a>
            <a href="{{ route('investments.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('investments.*') ? 'bg-emerald-500/15 text-emerald-400' : 'text-slate-300 hover:bg-slate-800' }}">
                <i class="fa-solid fa-coins w-5"></i>
                <span>Rekomendasi Investasi</span>
            </a>
            <a href="{{ route('reports.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('reports.*') ? 'bg-emerald-500/15 text-emerald-400' : 'text-slate-300 hover:bg-slate-800' }}">
                <i class="fa-solid fa-file-waveform w-5"></i>
                <span>Laporan & Visualisasi</span>
            </a>
            <a href="{{ route('chatbot.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('chatbot.*') ? 'bg-indigo-500/20 text-indigo-300' : 'text-slate-300 hover:bg-slate-800' }}">
                <i class="fa-solid fa-comments w-5 text-indigo-400"></i>
                <span>Tanya FINRA AI</span>
            </a>
            <a href="{{ route('alerts.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('alerts.*') ? 'bg-amber-500/15 text-amber-300' : 'text-slate-300 hover:bg-slate-800' }}">
                <i class="fa-solid fa-triangle-exclamation w-5 text-amber-400"></i>
                <span>Deteksi Anomali</span>
            </a>

            <!-- Mobile Theme Toggle -->
            <div class="pt-4 border-t border-white/5">
                <button type="button" onclick="toggleTheme()" class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-semibold bg-slate-900/60 text-slate-300 hover:text-white">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-moon text-amber-400 theme-toggle-icon"></i>
                        <span>Mode Gelap / Terang</span>
                    </span>
                    <span class="text-xs text-slate-400" id="mobileThemeText">Ganti</span>
                </button>
            </div>
        </nav>
    </aside>

    <!-- Global Quick Add Transaction Modal -->
    <div id="quickAddTransactionModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-3 sm:p-4">
        <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-md" onclick="closeModal('quickAddTransactionModal')"></div>
        <div class="relative w-full max-w-lg max-h-[90vh] flex flex-col glass-card rounded-2xl shadow-2xl overflow-hidden border border-white/10 z-10 animate-fade-in">
            <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-b border-white/10 flex items-center justify-between bg-slate-900/60 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-plus text-sm"></i>
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-white">Catat Transaksi Cepat</h3>
                        <p class="text-[11px] sm:text-xs text-slate-400">Kategori akan dideteksi secara cerdas oleh FINRA AI</p>
                    </div>
                </div>
                <button type="button" onclick="closeModal('quickAddTransactionModal')" class="text-slate-400 hover:text-white p-1">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form action="{{ route('transactions.store') }}" method="POST" class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1">
                @csrf
                <!-- Type Selection -->
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Tipe Transaksi</label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex items-center justify-center gap-2 p-3 rounded-xl border border-white/10 cursor-pointer hover:bg-slate-800 transition peer-checked:bg-rose-500/20 has-[:checked]:border-rose-500 has-[:checked]:bg-rose-500/10 has-[:checked]:text-rose-400">
                            <input type="radio" name="type" value="expense" checked class="hidden" onchange="updateSuggestCategory()">
                            <i class="fa-solid fa-arrow-down-long"></i>
                            <span class="font-bold text-sm">Pengeluaran</span>
                        </label>
                        <label class="flex items-center justify-center gap-2 p-3 rounded-xl border border-white/10 cursor-pointer hover:bg-slate-800 transition has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-500/10 has-[:checked]:text-emerald-400">
                            <input type="radio" name="type" value="income" class="hidden" onchange="updateSuggestCategory()">
                            <i class="fa-solid fa-arrow-up-long"></i>
                            <span class="font-bold text-sm">Pemasukan</span>
                        </label>
                    </div>
                </div>

                <!-- Description & Smart Categorization Suggestion -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider">Deskripsi Transaksi</label>
                        <span id="quickAiBadge" class="hidden text-[10px] font-semibold text-emerald-400 bg-emerald-500/15 px-2 py-0.5 rounded-full border border-emerald-500/30">
                            <i class="fa-solid fa-sparkles text-[9px] mr-1"></i> Terdeteksi Otomatis
                        </span>
                    </div>
                    <input type="text" id="quickDescription" name="description" required placeholder="Contoh: Makan Siang Nasi Padang, Starbucks, Bensin Pertamax..." oninput="debounceSuggest()" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 text-sm">
                </div>

                <!-- Nominal Amount -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Nominal (Rp)</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 font-mono text-sm font-semibold">Rp</span>
                            <input type="number" name="amount" required min="1" step="any" placeholder="50000" class="w-full pl-11 pr-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 font-mono text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Tanggal</label>
                        <input type="date" name="date" required value="{{ date('Y-m-d') }}" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white focus:outline-none focus:border-emerald-500 text-sm font-mono">
                    </div>
                </div>

                <!-- Category & Payment Method -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Kategori</label>
                        <select name="category_id" id="quickCategorySelect" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white focus:outline-none focus:border-emerald-500 text-sm">
                            <option value="">-- Biarkan AI Deteksi Otomatis --</option>
                            @php
                                $categoriesDropdown = \App\Models\TransactionCategory::orderBy('type')->orderBy('name')->get();
                            @endphp
                            @foreach($categoriesDropdown as $cat)
                                <option value="{{ $cat->id }}">[{{ strtoupper($cat->type) }}] {{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Metode Bayar</label>
                        <select name="payment_method" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white focus:outline-none focus:border-emerald-500 text-sm">
                            <option value="bank_transfer">Transfer Bank</option>
                            <option value="e_wallet">E-Wallet (GoPay, OVO, ShopeePay)</option>
                            <option value="cash">Tunai / Cash</option>
                            <option value="credit_card">Kartu Kredit</option>
                        </select>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button type="submit" class="w-full py-3.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-sm shadow-lg shadow-emerald-500/20 transition active:scale-[0.99] flex items-center justify-center gap-2">
                        <i class="fa-solid fa-check"></i>
                        <span>Simpan Transaksi</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Global Receipt Photo OCR Scanner Modal -->
    <div id="receiptScannerModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-3 sm:p-4">
        <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-md" onclick="closeModal('receiptScannerModal')"></div>
        <div class="relative w-full max-w-lg max-h-[90vh] flex flex-col glass-card rounded-2xl shadow-2xl overflow-hidden border border-white/10 z-10 animate-fade-in">
            <!-- Modal Header -->
            <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-b border-white/10 flex items-center justify-between bg-slate-900/60 shrink-0">
                <div class="flex items-center gap-2.5 sm:gap-3">
                    <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl gradient-brand flex items-center justify-center text-white shadow-md shrink-0">
                        <i class="fa-solid fa-camera text-sm sm:text-base"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm sm:text-base font-bold text-white">Scan Struk Belanja</h3>
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">
                                Vision AI
                            </span>
                        </div>
                        <p class="text-[11px] sm:text-xs text-slate-400">Jepret atau unggah foto struk kasir, FINRA ekstrak otomatis</p>
                    </div>
                </div>
                <button type="button" onclick="closeModal('receiptScannerModal')" class="text-slate-400 hover:text-white p-1">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Tab Switcher: Live Kamera vs Upload File -->
            <div class="px-4 sm:px-6 pt-3 sm:pt-4 pb-0 flex items-center gap-2 border-b border-white/5 shrink-0">
                <button type="button" id="tabCameraBtn" onclick="switchReceiptMode('camera')" class="flex items-center gap-2 pb-3 px-2.5 sm:px-3 text-xs font-bold border-b-2 border-emerald-500 text-emerald-400 transition">
                    <i class="fa-solid fa-camera"></i>
                    <span>Kamera Live</span>
                </button>
                <button type="button" id="tabUploadBtn" onclick="switchReceiptMode('upload')" class="flex items-center gap-2 pb-3 px-2.5 sm:px-3 text-xs font-semibold text-slate-400 hover:text-white border-b-2 border-transparent transition">
                    <i class="fa-solid fa-file-arrow-up"></i>
                    <span>Unggah File</span>
                </button>
            </div>

            <!-- Upload Area & Camera Trigger -->
            <div class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1">
                <!-- Mode 1: Live Video Camera Viewfinder -->
                <div id="receiptCameraSection" class="relative rounded-2xl overflow-hidden bg-slate-950 border border-white/10 aspect-[3/4] max-h-80 sm:max-h-96 flex flex-col items-center justify-center">
                    <video id="receiptCameraVideo" autoplay playsinline muted class="w-full h-full object-cover"></video>
                    
                    <!-- Guide Overlay (Struk Scanner Box Frame) -->
                    <div id="receiptCameraGuide" class="absolute inset-4 pointer-events-none border-2 border-dashed border-emerald-400/50 rounded-xl flex items-center justify-center">
                        <span class="text-[11px] text-emerald-300/80 bg-slate-950/80 px-2.5 py-1 rounded-full border border-emerald-500/20">
                            Posisikan struk belanja di dalam kotak ini
                        </span>
                    </div>

                    <!-- Camera Error Notice if permission denied -->
                    <div id="cameraPermissionError" class="hidden absolute inset-0 bg-slate-950/90 p-6 flex flex-col items-center justify-center text-center">
                        <i class="fa-solid fa-video-slash text-3xl text-rose-400 mb-2"></i>
                        <p class="text-xs font-bold text-white mb-1">Akses Kamera Ditolak / Tidak Ditemukan</p>
                        <p class="text-[11px] text-slate-400 max-w-xs mb-3">Mohon izinkan FINRA mengakses kamera di pengaturan browsermu, atau gunakan opsi unggah file.</p>
                        <button type="button" onclick="switchReceiptMode('upload')" class="px-3.5 py-1.5 rounded-xl bg-slate-800 text-slate-200 hover:text-white text-xs font-semibold">
                            Beralih ke Unggah File
                        </button>
                    </div>

                    <!-- Camera Action Controls Floating at bottom -->
                    <div id="cameraControls" class="absolute bottom-4 inset-x-0 flex items-center justify-center gap-4 z-10">
                        <button type="button" onclick="toggleCameraFacing()" id="switchCameraBtn" class="w-10 h-10 rounded-full bg-slate-900/80 hover:bg-slate-800 text-slate-300 hover:text-white border border-white/10 flex items-center justify-center shadow-lg transition active:scale-95" title="Ganti Kamera Depan/Belakang">
                            <i class="fa-solid fa-camera-rotate text-sm"></i>
                        </button>

                        <button type="button" onclick="captureLiveReceipt()" class="px-5 py-3 rounded-full bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs shadow-xl shadow-emerald-500/30 flex items-center gap-2 active:scale-90 transition">
                            <i class="fa-solid fa-circle-dot text-base text-rose-600 animate-pulse"></i>
                            <span>AMBIL FOTO STRUK</span>
                        </button>
                    </div>
                </div>

                <!-- Mode 2: File Upload Dropzone (Hidden when live camera mode is active) -->
                <div id="receiptUploadSection" class="hidden">
                    <div id="receiptDropzone" onclick="document.getElementById('receiptFileInput').click()" class="border-2 border-dashed border-white/15 hover:border-emerald-500/50 rounded-2xl p-6 text-center cursor-pointer transition bg-slate-900/40 hover:bg-slate-900/70 group">
                        <input type="file" id="receiptFileInput" accept="image/*" class="hidden" onchange="handleReceiptFileSelect(event)">
                        
                        <div id="receiptUploadPlaceholder" class="space-y-3">
                            <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-2xl group-hover:scale-110 transition">
                                <i class="fa-solid fa-receipt"></i>
                            </div>
                            <div>
                                <p class="text-sm font-bold text-white">Klik untuk Pilih Gambar dari Galeri</p>
                                <p class="text-xs text-slate-400 mt-1">Mendukung format JPG, PNG, WEBP (Struk Indomaret, Alfamart, Resto, SPBU, dll)</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Captured / Selected Image Preview Container -->
                <div id="receiptPreviewContainer" class="hidden relative">
                    <img id="receiptImagePreview" class="max-h-60 mx-auto rounded-xl object-contain border border-white/10 shadow-lg">
                    <button type="button" onclick="resetReceiptUpload();" class="absolute top-2 right-2 px-2.5 py-1 rounded-lg bg-rose-500/80 hover:bg-rose-500 text-white text-xs font-semibold shadow">
                        <i class="fa-solid fa-rotate-left mr-1"></i> Foto Ulang
                    </button>
                </div>

                <!-- Scanning Progress Animation -->
                <div id="receiptScanLoading" class="hidden p-4 rounded-xl bg-slate-900 border border-emerald-500/30 flex items-center gap-3 animate-pulse">
                    <div class="w-8 h-8 rounded-lg bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-wand-magic-sparkles animate-spin"></i>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-white">Gemini Vision sedang membaca struk...</p>
                        <p class="text-[11px] text-slate-400">Mendeteksi toko, nominal grand total, tanggal, dan kategori</p>
                    </div>
                </div>

                <!-- Error Notice -->
                <div id="receiptScanError" class="hidden p-3.5 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-300 text-xs flex items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation text-rose-400 shrink-0"></i>
                    <span id="receiptScanErrorMsg">Gagal memproses struk belanjaan.</span>
                </div>

                <!-- Review & Confirm Form (Shown after OCR) -->
                <form id="receiptConfirmForm" action="{{ route('transactions.store') }}" method="POST" class="hidden space-y-3 pt-2 border-t border-white/10">
                    @csrf
                    <input type="hidden" name="type" value="expense">

                    <div class="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-xs flex items-center gap-2">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Struk berhasil dibaca! Silakan periksa hasil ekstraksi sebelum disimpan.</span>
                    </div>

                    <!-- Merchant / Description -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1 uppercase tracking-wider">Nama Toko / Deskripsi</label>
                        <input type="text" id="receiptExtractedDesc" name="description" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-white/10 text-white text-xs focus:outline-none focus:border-emerald-500">
                    </div>

                    <!-- Nominal Amount & Date -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1 uppercase tracking-wider">Total Belanja (Rp)</label>
                            <input type="number" id="receiptExtractedAmount" name="amount" required min="1" step="any" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-white/10 text-white font-mono text-xs focus:outline-none focus:border-emerald-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1 uppercase tracking-wider">Tanggal Struk</label>
                            <input type="date" id="receiptExtractedDate" name="date" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-white/10 text-white text-xs font-mono focus:outline-none focus:border-emerald-500">
                        </div>
                    </div>

                    <!-- Category & Payment Method -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1 uppercase tracking-wider">Kategori</label>
                            <select id="receiptExtractedCategory" name="category_id" class="w-full px-3 py-2.5 rounded-xl bg-slate-900 border border-white/10 text-white text-xs focus:outline-none focus:border-emerald-500">
                                @foreach($categoriesDropdown as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1 uppercase tracking-wider">Metode Bayar</label>
                            <select id="receiptExtractedPayment" name="payment_method" class="w-full px-3 py-2.5 rounded-xl bg-slate-900 border border-white/10 text-white text-xs focus:outline-none focus:border-emerald-500">
                                <option value="cash">Tunai / Cash</option>
                                <option value="e_wallet">E-Wallet (GoPay, OVO, QRIS)</option>
                                <option value="bank_transfer">Debit / Transfer Bank</option>
                                <option value="credit_card">Kartu Kredit</option>
                            </select>
                        </div>
                    </div>

                    <!-- Item Notes -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1 uppercase tracking-wider">Catatan Belanjaan</label>
                        <textarea id="receiptExtractedNotes" name="notes" rows="2" class="w-full px-3.5 py-2 rounded-xl bg-slate-900 border border-white/10 text-white text-xs focus:outline-none focus:border-emerald-500"></textarea>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="w-full py-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs shadow-md shadow-emerald-500/20 transition active:scale-[0.99] flex items-center justify-center gap-2">
                            <i class="fa-solid fa-check"></i>
                            <span>Simpan Transaksi ke FINRA</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Global Edit Transaction Modal -->
    <div id="editTransactionModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-3 sm:p-4">
        <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-md" onclick="closeModal('editTransactionModal')"></div>
        <div class="relative w-full max-w-lg max-h-[90vh] flex flex-col glass-card rounded-2xl shadow-2xl overflow-hidden border border-white/10 z-10 animate-fade-in">
            <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-b border-white/10 flex items-center justify-between bg-slate-900/60 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-amber-500/20 text-amber-400 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-pen-to-square text-sm"></i>
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-white">Edit Transaksi</h3>
                        <p class="text-[11px] sm:text-xs text-slate-400">Perbarui data detail pengeluaran atau pemasukan</p>
                    </div>
                </div>
                <button type="button" onclick="closeModal('editTransactionModal')" class="text-slate-400 hover:text-white p-1">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form id="editTransactionForm" method="POST" class="p-4 sm:p-6 space-y-4 overflow-y-auto flex-1">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Tipe Transaksi</label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex items-center justify-center gap-2 p-3 rounded-xl border border-white/10 cursor-pointer has-[:checked]:border-rose-500 has-[:checked]:bg-rose-500/10 has-[:checked]:text-rose-400">
                            <input type="radio" name="type" value="expense" id="editTypeExpense" class="hidden">
                            <i class="fa-solid fa-arrow-down-long"></i>
                            <span class="font-bold text-sm">Pengeluaran</span>
                        </label>
                        <label class="flex items-center justify-center gap-2 p-3 rounded-xl border border-white/10 cursor-pointer has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-500/10 has-[:checked]:text-emerald-400">
                            <input type="radio" name="type" value="income" id="editTypeIncome" class="hidden">
                            <i class="fa-solid fa-arrow-up-long"></i>
                            <span class="font-bold text-sm">Pemasukan</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Deskripsi Transaksi</label>
                    <input type="text" id="editDescription" name="description" required class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Nominal (Rp)</label>
                        <input type="number" id="editAmount" name="amount" required min="1" step="any" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white font-mono text-sm focus:outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Tanggal</label>
                        <input type="date" id="editDate" name="date" required class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white font-mono text-sm focus:outline-none focus:border-emerald-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Kategori</label>
                        <select name="category_id" id="editCategorySelect" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
                            <option value="">-- Tanpa Kategori --</option>
                            @foreach($categoriesDropdown as $cat)
                                <option value="{{ $cat->id }}">[{{ strtoupper($cat->type) }}] {{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Metode Bayar</label>
                        <select name="payment_method" id="editPaymentMethod" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500">
                            <option value="bank_transfer">Transfer Bank</option>
                            <option value="e_wallet">E-Wallet</option>
                            <option value="cash">Tunai / Cash</option>
                            <option value="credit_card">Kartu Kredit</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Catatan</label>
                    <textarea id="editNotes" name="notes" rows="2" class="w-full px-4 py-2.5 rounded-xl bg-slate-900 border border-white/10 text-white text-sm focus:outline-none focus:border-emerald-500"></textarea>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full py-3.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-sm shadow-md transition">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Global Custom Confirmation Dialog Modal -->
    <div id="finraConfirmModal" class="fixed inset-0 z-50 hidden bg-slate-950/80 backdrop-blur-md flex items-center justify-center p-4">
        <div class="glass-card w-full max-w-md rounded-2xl overflow-hidden shadow-2xl border border-white/10 animate-scale-up p-6 text-center">
            <div id="finraConfirmIconContainer" class="w-16 h-16 mx-auto rounded-2xl flex items-center justify-center text-2xl mb-4 bg-rose-500/15 text-rose-400 border border-rose-500/30">
                <i id="finraConfirmIcon" class="fa-solid fa-trash-can"></i>
            </div>
            <h3 id="finraConfirmTitle" class="text-lg font-bold text-white mb-2">Konfirmasi Tindakan</h3>
            <p id="finraConfirmMessage" class="text-xs text-slate-300 leading-relaxed mb-6">Apakah Anda yakin ingin melanjutkan tindakan ini? Data yang dihapus tidak dapat dipulihkan.</p>
            <div class="flex items-center justify-center gap-3">
                <button type="button" onclick="closeFinraConfirm(false)" class="flex-1 py-2.5 px-4 rounded-xl border border-white/10 text-slate-300 text-xs font-semibold hover:bg-slate-800 transition">
                    Batal
                </button>
                <button type="button" id="finraConfirmBtn" onclick="closeFinraConfirm(true)" class="flex-1 py-2.5 px-4 rounded-xl bg-rose-500 hover:bg-rose-600 text-white font-bold text-xs shadow-lg shadow-rose-500/20 transition">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>

    <!-- Global Floating Toast Notification Container (Top-Right) -->
    <div id="finraToastContainer" class="fixed top-5 right-5 z-[9999] flex flex-col gap-3 pointer-events-none max-w-sm w-full px-4 sm:px-0"></div>

    <!-- Scripts for Navigation and Modal Helpers -->
    <script>
        function toggleMobileNav() {
            const drawer = document.getElementById('mobileNavDrawer');
            const backdrop = document.getElementById('mobileNavBackdrop');
            if (drawer.classList.contains('-translate-x-full')) {
                drawer.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                drawer.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }

        // --- Modern FINRA Toast Pop-up Engine ---
        function showFinraToast(message, type = 'success', duration = 4000) {
            const container = document.getElementById('finraToastContainer');
            if (!container) return;

            const toast = document.createElement('div');
            toast.className = 'pointer-events-auto transform transition-all duration-300 ease-out translate-y-[-20px] opacity-0 flex items-start gap-3 p-4 rounded-2xl shadow-2xl backdrop-blur-xl border border-white/10 text-xs font-semibold leading-relaxed ' +
                (type === 'success' ? 'bg-slate-900/90 text-emerald-300 border-emerald-500/30' :
                 type === 'error' ? 'bg-slate-900/90 text-rose-300 border-rose-500/30' :
                 'bg-slate-900/90 text-cyan-300 border-cyan-500/30');

            const iconClass = type === 'success' ? 'fa-solid fa-circle-check text-emerald-400 text-base mt-0.5' :
                              type === 'error' ? 'fa-solid fa-triangle-exclamation text-rose-400 text-base mt-0.5' :
                              'fa-solid fa-circle-info text-cyan-400 text-base mt-0.5';

            toast.innerHTML = `
                <i class="${iconClass}"></i>
                <div class="flex-1">
                    <div class="font-bold text-white text-[13px] mb-0.5">${type === 'success' ? 'Berhasil' : (type === 'error' ? 'Perhatian' : 'Informasi')}</div>
                    <div class="text-slate-300">${message}</div>
                </div>
                <button type="button" class="text-slate-400 hover:text-white transition p-1">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            `;

            const closeBtn = toast.querySelector('button');
            const removeToast = () => {
                toast.classList.add('opacity-0', 'translate-y-[-10px]', 'scale-95');
                setTimeout(() => toast.remove(), 300);
            };

            closeBtn.addEventListener('click', removeToast);
            container.appendChild(toast);

            // Animate in
            requestAnimationFrame(() => {
                toast.classList.remove('translate-y-[-20px]', 'opacity-0');
            });

            if (duration > 0) {
                setTimeout(removeToast, duration);
            }
        }

        // --- Modern Custom Confirmation Pop-up Engine ---
        let _finraConfirmCallback = null;

        function finraConfirm(options) {
            const modal = document.getElementById('finraConfirmModal');
            if (!modal) return false;

            const title = typeof options === 'string' ? 'Konfirmasi' : (options.title || 'Konfirmasi Tindakan');
            const message = typeof options === 'string' ? options : (options.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?');
            const confirmText = options.confirmText || 'Ya, Lanjutkan';
            const type = options.type || 'danger'; // danger | warning | info

            document.getElementById('finraConfirmTitle').textContent = title;
            document.getElementById('finraConfirmMessage').textContent = message;

            const iconContainer = document.getElementById('finraConfirmIconContainer');
            const icon = document.getElementById('finraConfirmIcon');
            const confirmBtn = document.getElementById('finraConfirmBtn');

            confirmBtn.textContent = confirmText;

            if (type === 'danger') {
                iconContainer.className = 'w-16 h-16 mx-auto rounded-2xl flex items-center justify-center text-2xl mb-4 bg-rose-500/15 text-rose-400 border border-rose-500/30';
                icon.className = 'fa-solid fa-trash-can';
                confirmBtn.className = 'flex-1 py-2.5 px-4 rounded-xl bg-rose-500 hover:bg-rose-600 text-white font-bold text-xs shadow-lg shadow-rose-500/20 transition';
            } else {
                iconContainer.className = 'w-16 h-16 mx-auto rounded-2xl flex items-center justify-center text-2xl mb-4 bg-amber-500/15 text-amber-400 border border-amber-500/30';
                icon.className = 'fa-solid fa-triangle-exclamation';
                confirmBtn.className = 'flex-1 py-2.5 px-4 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow-lg shadow-amber-500/20 transition';
            }

            modal.classList.remove('hidden');

            return new Promise((resolve) => {
                _finraConfirmCallback = resolve;
            });
        }

        function closeFinraConfirm(result) {
            const modal = document.getElementById('finraConfirmModal');
            if (modal) modal.classList.add('hidden');
            if (_finraConfirmCallback) {
                _finraConfirmCallback(result);
                _finraConfirmCallback = null;
            }
        }

        // Global Helper for form submission with Finra Confirmation
        async function confirmAction(e, message, title = 'Hapus Data') {
            e.preventDefault();
            const form = e.target.closest('form');
            const confirmed = await finraConfirm({
                title: title,
                message: message,
                confirmText: 'Ya, Hapus',
                type: 'danger'
            });

            if (confirmed && form) {
                form.submit();
            }
            return false;
        }

        function openModal(id) {
            const modal = document.getElementById(id);
            if (modal) modal.classList.remove('hidden');

            if (id === 'receiptScannerModal') {
                resetReceiptUpload();
                switchReceiptMode('camera');
            }
        }

        function closeModal(id) {
            const modal = document.getElementById(id);
            if (modal) modal.classList.add('hidden');

            if (id === 'receiptScannerModal') {
                stopLiveCamera();
            }
        }

        // Global Transaction Editor Helper
        function openEditModal(tx) {
            const form = document.getElementById('editTransactionForm');
            if (!form) return;

            form.action = `/transactions/${tx.id}`;
            document.getElementById('editDescription').value = tx.description || '';
            document.getElementById('editAmount').value = tx.amount || '';
            document.getElementById('editDate').value = (tx.date || '').split('T')[0];
            document.getElementById('editCategorySelect').value = tx.category_id || '';
            document.getElementById('editPaymentMethod').value = tx.payment_method || 'bank_transfer';
            document.getElementById('editNotes').value = tx.notes || '';

            if (tx.type === 'income') {
                document.getElementById('editTypeIncome').checked = true;
            } else {
                document.getElementById('editTypeExpense').checked = true;
            }

            openModal('editTransactionModal');
        }

        // Live Auto-Categorize Suggestion
        let suggestTimer;
        function debounceSuggest() {
            clearTimeout(suggestTimer);
            suggestTimer = setTimeout(updateSuggestCategory, 400);
        }

        async function updateSuggestCategory() {
            const desc = document.getElementById('quickDescription').value;
            const typeRadio = document.querySelector('input[name="type"]:checked');
            const type = typeRadio ? typeRadio.value : 'expense';
            const badge = document.getElementById('quickAiBadge');
            const select = document.getElementById('quickCategorySelect');

            if (!desc || desc.length < 3) {
                if (badge) badge.classList.add('hidden');
                return;
            }

            try {
                const res = await fetch(`/api/suggest-category?description=${encodeURIComponent(desc)}&type=${encodeURIComponent(type)}`);
                const data = await res.json();
                if (data.success && data.category) {
                    if (select) select.value = data.category.id;
                    if (badge) {
                        badge.innerHTML = `<i class="fa-solid fa-sparkles text-[9px] mr-1"></i> Disarankan: ${data.category.name}`;
                        badge.classList.remove('hidden');
                    }
                }
            } catch (err) {
                console.error('Error suggesting category:', err);
            }
        }

        // Receipt Photo Scanner Logic & Live Camera Engine
        let cameraStream = null;
        let currentFacingMode = 'environment'; // prioritize back camera for receipts
        let currentReceiptMode = 'camera'; // 'camera' or 'upload'

        function switchReceiptMode(mode) {
            currentReceiptMode = mode;
            const tabCam = document.getElementById('tabCameraBtn');
            const tabUp = document.getElementById('tabUploadBtn');
            const camSection = document.getElementById('receiptCameraSection');
            const upSection = document.getElementById('receiptUploadSection');

            if (mode === 'camera') {
                tabCam.className = 'flex items-center gap-2 pb-3 px-3 text-xs font-bold border-b-2 border-emerald-500 text-emerald-400 transition';
                tabUp.className = 'flex items-center gap-2 pb-3 px-3 text-xs font-semibold text-slate-400 hover:text-white border-b-2 border-transparent transition';
                camSection.classList.remove('hidden');
                upSection.classList.add('hidden');
                startLiveCamera();
            } else {
                tabUp.className = 'flex items-center gap-2 pb-3 px-3 text-xs font-bold border-b-2 border-emerald-500 text-emerald-400 transition';
                tabCam.className = 'flex items-center gap-2 pb-3 px-3 text-xs font-semibold text-slate-400 hover:text-white border-b-2 border-transparent transition';
                upSection.classList.remove('hidden');
                camSection.classList.add('hidden');
                stopLiveCamera();
            }
        }

        async function startLiveCamera() {
            stopLiveCamera();
            const video = document.getElementById('receiptCameraVideo');
            const permError = document.getElementById('cameraPermissionError');
            const camControls = document.getElementById('cameraControls');
            if (permError) permError.classList.add('hidden');
            if (camControls) camControls.classList.remove('hidden');

            try {
                const constraints = {
                    video: {
                        facingMode: { ideal: currentFacingMode },
                        width: { ideal: 1920 },
                        height: { ideal: 1080 }
                    },
                    audio: false
                };
                cameraStream = await navigator.mediaDevices.getUserMedia(constraints);
                video.srcObject = cameraStream;
                await video.play();
            } catch (err) {
                console.warn('getUserMedia error:', err);
                if (permError) permError.classList.remove('hidden');
                if (camControls) camControls.classList.add('hidden');
            }
        }

        function stopLiveCamera() {
            if (cameraStream) {
                cameraStream.getTracks().forEach(track => track.stop());
                cameraStream = null;
            }
            const video = document.getElementById('receiptCameraVideo');
            if (video) video.srcObject = null;
        }

        function toggleCameraFacing() {
            currentFacingMode = currentFacingMode === 'environment' ? 'user' : 'environment';
            startLiveCamera();
        }

        async function captureLiveReceipt() {
            const video = document.getElementById('receiptCameraVideo');
            if (!video || !video.videoWidth) return;

            // 1. Draw frame to temporary canvas
            const canvas = document.createElement('canvas');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

            const capturedBase64 = canvas.toDataURL('image/jpeg', 0.88);

            // 2. Stop live video & show captured image preview
            stopLiveCamera();
            document.getElementById('receiptCameraSection').classList.add('hidden');
            document.getElementById('receiptUploadSection').classList.add('hidden');

            const previewContainer = document.getElementById('receiptPreviewContainer');
            const previewImg = document.getElementById('receiptImagePreview');
            previewImg.src = capturedBase64;
            previewContainer.classList.remove('hidden');

            // 3. Process image with Gemini Vision
            await processReceiptImage(capturedBase64);
        }

        function resetReceiptUpload() {
            document.getElementById('receiptFileInput').value = '';
            document.getElementById('receiptPreviewContainer').classList.add('hidden');
            document.getElementById('receiptScanLoading').classList.add('hidden');
            document.getElementById('receiptScanError').classList.add('hidden');
            document.getElementById('receiptConfirmForm').classList.add('hidden');
            document.getElementById('receiptImagePreview').src = '';

            // Return to active mode
            switchReceiptMode(currentReceiptMode);
        }

        async function handleReceiptFileSelect(event) {
            const file = event.target.files[0];
            if (!file) return;

            const previewContainer = document.getElementById('receiptPreviewContainer');
            const previewImg = document.getElementById('receiptImagePreview');
            document.getElementById('receiptUploadSection').classList.add('hidden');

            const reader = new FileReader();
            reader.onload = async function(e) {
                previewImg.src = e.target.result;
                previewContainer.classList.remove('hidden');

                const compressedBase64 = await compressImage(previewImg, 1200, 0.85);
                await processReceiptImage(compressedBase64);
            };
            reader.readAsDataURL(file);
        }

        async function processReceiptImage(base64Data) {
            const loading = document.getElementById('receiptScanLoading');
            const errorBox = document.getElementById('receiptScanError');
            const errorMsg = document.getElementById('receiptScanErrorMsg');
            const confirmForm = document.getElementById('receiptConfirmForm');

            loading.classList.remove('hidden');
            errorBox.classList.add('hidden');
            confirmForm.classList.add('hidden');

            try {
                const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                const res = await fetch('{{ route("transactions.scan-receipt") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        image: base64Data
                    })
                });

                const data = await res.json();
                loading.classList.add('hidden');

                if (data.success && data.amount) {
                    document.getElementById('receiptExtractedDesc').value = data.description || ('Belanja di ' + (data.merchant || 'Toko'));
                    document.getElementById('receiptExtractedAmount').value = data.amount;
                    document.getElementById('receiptExtractedDate').value = data.date || new Date().toISOString().split('T')[0];
                    if (data.category_id) {
                        document.getElementById('receiptExtractedCategory').value = data.category_id;
                    }
                    if (data.payment_method) {
                        document.getElementById('receiptExtractedPayment').value = data.payment_method;
                    }

                    let notesSummary = '';
                    if (data.merchant) notesSummary += `Merchant: ${data.merchant}\n`;
                    if (data.items && data.items.length > 0) {
                        notesSummary += 'Item: ' + data.items.map(i => `${i.name || ''} (${i.qty || 1}x)`).join(', ');
                    } else if (data.notes) {
                        notesSummary += data.notes;
                    }
                    document.getElementById('receiptExtractedNotes').value = notesSummary.trim();

                    confirmForm.classList.remove('hidden');
                } else {
                    errorMsg.textContent = data.message || 'Struk tidak dapat dibaca dengan jelas. Silakan coba foto ulang.';
                    errorBox.classList.remove('hidden');
                }
            } catch (err) {
                console.error('Scan error:', err);
                loading.classList.add('hidden');
                errorMsg.textContent = 'Terjadi gangguan koneksi saat memindai struk. Silakan coba lagi.';
                errorBox.classList.remove('hidden');
            }
        }

        function compressImage(imgElement, maxDimension, quality) {
            return new Promise((resolve) => {
                if (imgElement.complete && imgElement.naturalWidth > 0) {
                    processCanvas();
                } else {
                    imgElement.onload = () => processCanvas();
                }

                function processCanvas() {
                    const canvas = document.createElement('canvas');
                    let width = imgElement.naturalWidth || 800;
                    let height = imgElement.naturalHeight || 600;

                    if (width > height && width > maxDimension) {
                        height = Math.round((height * maxDimension) / width);
                        width = maxDimension;
                    } else if (height > maxDimension) {
                        width = Math.round((width * maxDimension) / height);
                        height = maxDimension;
                    }

                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(imgElement, 0, 0, width, height);
                    resolve(canvas.toDataURL('image/jpeg', quality));
                }
            });
        }

        // Dark / Light Theme Toggle Engine
        function toggleTheme() {
            const isLight = document.documentElement.classList.contains('light');
            const newTheme = isLight ? 'dark' : 'light';

            if (newTheme === 'light') {
                document.documentElement.classList.remove('dark');
                document.documentElement.classList.add('light');
            } else {
                document.documentElement.classList.remove('light');
                document.documentElement.classList.add('dark');
            }

            localStorage.setItem('finra_theme', newTheme);
            updateThemeToggleIcons(newTheme);

            // Emit custom event for Chart.js re-render
            window.dispatchEvent(new CustomEvent('finra-theme-changed', { detail: { theme: newTheme } }));
        }

        function updateThemeToggleIcons(theme) {
            const icons = document.querySelectorAll('.theme-toggle-icon');
            icons.forEach(icon => {
                if (theme === 'light') {
                    icon.className = 'fa-solid fa-sun text-base text-amber-500 theme-toggle-icon group-hover:rotate-45 transition-transform duration-300';
                } else {
                    icon.className = 'fa-solid fa-moon text-base text-amber-400 theme-toggle-icon group-hover:rotate-12 transition-transform duration-300';
                }
            });

            const mobileText = document.getElementById('mobileThemeText');
            if (mobileText) {
                mobileText.textContent = theme === 'light' ? 'Mode Terang' : 'Mode Gelap';
            }
        }

        // Initialize Theme Icons on Load
        document.addEventListener('DOMContentLoaded', () => {
            const currentTheme = document.documentElement.classList.contains('light') ? 'light' : 'dark';
            updateThemeToggleIcons(currentTheme);
        });
    </script>

    @stack('scripts')
</body>
</html>
