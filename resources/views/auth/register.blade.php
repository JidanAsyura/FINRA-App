<!DOCTYPE html>
<html lang="id" class="min-h-full bg-slate-950 text-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun — FINRA (Financial Analytics Assistant AI)</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <script>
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
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        .glass-card {
            background: rgba(15, 23, 42, 0.75);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .gradient-brand {
            background: linear-gradient(135deg, #10b981 0%, #3b82f6 50%, #8b5cf6 100%);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 py-10 bg-slate-950 selection:bg-emerald-500 selection:text-white relative overflow-x-hidden overflow-y-auto">

    <!-- Floating Theme Toggle in Top-Right -->
    <div class="fixed top-5 right-5 z-50">
        <button type="button" onclick="toggleAuthTheme()" class="p-3 rounded-2xl glass-card text-amber-400 hover:text-amber-300 transition flex items-center justify-center shadow-lg group" title="Beralih Mode Gelap / Terang">
            <i class="fa-solid fa-moon text-base theme-toggle-icon group-hover:rotate-12 transition-transform duration-300"></i>
        </button>
    </div>

    <!-- Atmospheric background glowing orbs -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none" aria-hidden="true">
        <div class="absolute -top-40 -right-40 w-96 h-96 bg-emerald-500/10 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-40 -left-40 w-96 h-96 bg-indigo-500/10 rounded-full blur-3xl"></div>
    </div>

    <div class="w-full max-w-md space-y-6 relative z-10 animate-fade-in my-4">

        <!-- App Brand Header -->
        <div class="text-center space-y-2">
            <a href="/" class="inline-flex items-center gap-3 group">
                <div class="w-12 h-12 rounded-2xl gradient-brand flex items-center justify-center shadow-xl shadow-emerald-500/20 group-hover:scale-105 transition-transform duration-300">
                    <i class="fa-solid fa-brain text-white text-2xl"></i>
                </div>
                <div class="text-left">
                    <div class="flex items-center gap-1.5">
                        <span class="text-2xl font-black tracking-tight text-white font-mono">FINRA</span>
                        <span class="px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-emerald-500/20 text-emerald-400 rounded border border-emerald-500/30">AI</span>
                    </div>
                    <p class="text-[11px] text-slate-400 font-medium">Financial Analytics Assistant</p>
                </div>
            </a>
            <h2 class="text-xl font-bold text-white pt-2">Buat Akun Baru</h2>
            <p class="text-xs text-slate-400">Mulai kelola keuangan Anda dengan asisten cerdas AI</p>
        </div>

        <!-- Main Card -->
        <div class="glass-card p-7 sm:p-8 rounded-3xl shadow-2xl border border-white/10 space-y-6">

            @if(session('error'))
                <div class="p-3.5 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-300 text-xs flex items-center gap-2.5">
                    <i class="fa-solid fa-circle-exclamation shrink-0"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <!-- 1. Google OAuth Quick Register -->
            <div class="space-y-2">
                <a href="{{ route('auth.google') }}" class="w-full flex items-center justify-center gap-3 py-3 px-4 rounded-xl bg-white hover:bg-slate-100 text-slate-900 font-bold text-sm border border-slate-200/80 shadow-lg shadow-white/5 transition-all duration-200 active:scale-[0.98]">
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                    </svg>
                    <span>Daftar Cepat dengan Google</span>
                </a>
                @if(isset($googleConfigured) && ! $googleConfigured)
                    <p class="text-[11px] text-amber-400/90 text-center">
                        Login Google memerlukan <code class="font-mono">GOOGLE_CLIENT_ID</code> &amp; <code class="font-mono">GOOGLE_CLIENT_SECRET</code> di <code class="font-mono">.env</code>.
                    </p>
                @endif
            </div>

            <!-- Divider -->
            <div class="flex items-center my-1">
                <div class="flex-1 border-t border-white/10" style="flex: 1 1 0%; border-top-width: 1px;"></div>
                <span class="px-3 text-[11px] text-slate-400 uppercase tracking-wider font-medium text-center shrink-0">atau daftar dengan email</span>
                <div class="flex-1 border-t border-white/10" style="flex: 1 1 0%; border-top-width: 1px;"></div>
            </div>

            <!-- Register Form -->
            <form action="{{ route('register.post') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Nama Lengkap</label>
                    <div class="relative">
                        <i class="fa-regular fa-user absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name" placeholder="Alex Pratama" class="w-full pl-11 pr-4 py-3 rounded-xl bg-slate-900/90 border border-white/10 text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 text-sm">
                    </div>
                    @error('name')
                        <p class="text-rose-400 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Email</label>
                    <div class="relative">
                        <i class="fa-regular fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="nama@email.com" class="w-full pl-11 pr-4 py-3 rounded-xl bg-slate-900/90 border border-white/10 text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 text-sm">
                    </div>
                    @error('email')
                        <p class="text-rose-400 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Kata Sandi (Min. 8 Karakter)</label>
                    <div class="relative">
                        <i class="fa-solid fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input id="password" type="password" name="password" required autocomplete="new-password" placeholder="••••••••" class="w-full pl-11 pr-11 py-3 rounded-xl bg-slate-900/90 border border-white/10 text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 text-sm">
                        <button type="button" onclick="togglePasswordVisibility('password', this)" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-200 p-1 transition" aria-label="Tampilkan kata sandi">
                            <i class="fa-regular fa-eye text-xs"></i>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-rose-400 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-slate-300 mb-1.5 uppercase tracking-wider">Konfirmasi Kata Sandi</label>
                    <div class="relative">
                        <i class="fa-solid fa-shield-halved absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="••••••••" class="w-full pl-11 pr-11 py-3 rounded-xl bg-slate-900/90 border border-white/10 text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 text-sm">
                        <button type="button" onclick="togglePasswordVisibility('password_confirmation', this)" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-200 p-1 transition" aria-label="Tampilkan konfirmasi kata sandi">
                            <i class="fa-regular fa-eye text-xs"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="w-full py-3.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-sm shadow-lg shadow-emerald-500/20 transition active:scale-[0.99] flex items-center justify-center gap-2">
                    <i class="fa-solid fa-user-plus text-xs"></i>
                    <span>Daftar Akun FINRA</span>
                </button>
            </form>

            <!-- Footer Link to Login -->
            <div class="text-center text-xs text-slate-400 pt-1">
                Sudah memiliki akun?
                <a href="{{ route('login') }}" class="text-emerald-400 font-bold hover:underline ml-1">Masuk sekarang</a>
            </div>

        </div>

    </div>

    <script>
        function togglePasswordVisibility(inputId, button) {
            const input = document.getElementById(inputId);
            const icon = button.querySelector('i');
            if (!input || !icon) {
                return;
            }
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            icon.className = isHidden ? 'fa-regular fa-eye-slash text-xs' : 'fa-regular fa-eye text-xs';
        }

        function toggleAuthTheme() {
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
            updateIcons(newTheme);
        }

        function updateIcons(theme) {
            const icon = document.querySelector('.theme-toggle-icon');
            if (icon) {
                icon.className = theme === 'light'
                    ? 'fa-solid fa-sun text-base text-amber-500 theme-toggle-icon group-hover:rotate-45 transition-transform duration-300'
                    : 'fa-solid fa-moon text-base text-amber-400 theme-toggle-icon group-hover:rotate-12 transition-transform duration-300';
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            const theme = document.documentElement.classList.contains('light') ? 'light' : 'dark';
            updateIcons(theme);
        });
    </script>
</body>
</html>
