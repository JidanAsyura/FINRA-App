@extends('layouts.app')

@section('content')
<div class="h-[calc(100vh-140px)] flex flex-col lg:flex-row gap-4 lg:gap-5">

    <!-- Left / Top: Live Context Sidebar (Collapsible) -->
    <div id="chatbotSidebar" class="lg:w-72 shrink-0 glass-card rounded-2xl flex flex-col justify-between overflow-hidden transition-all duration-300">
        <!-- Mobile Toggle Header for Context -->
        <div onclick="document.getElementById('chatbotContextBody').classList.toggle('hidden')" class="lg:hidden p-3.5 flex items-center justify-between border-b border-white/5 cursor-pointer bg-slate-900/40">
            <div class="flex items-center gap-2 text-xs font-bold text-white">
                <i class="fa-solid fa-chart-pie text-emerald-400"></i>
                <span>Ringkasan Konteks Akun (Ketuk untuk Lihat)</span>
            </div>
            <i class="fa-solid fa-chevron-down text-slate-400 text-xs"></i>
        </div>

        <div id="chatbotContextBody" class="hidden lg:flex flex-col justify-between p-3.5 sm:p-4 flex-1 overflow-y-auto">
        <div class="space-y-4">
            <!-- FINRA Bot Profile Card -->
            <div class="flex items-center gap-3.5 pb-4 border-b border-white/5">
                <div class="w-12 h-12 rounded-2xl gradient-brand flex items-center justify-center text-white text-xl shadow-lg shadow-emerald-500/20 shrink-0">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="font-extrabold text-white text-base font-mono">FINRA AI</h3>
                        <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">
                            Gemini Pro
                        </span>
                    </div>
                    <p class="text-xs text-emerald-400 font-semibold flex items-center gap-1.5 mt-0.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>Multi-Turn Financial Advisor</span>
                    </p>
                </div>
            </div>

            <!-- Live Financial Snapshot -->
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-2">Konteks Keuangan Anda (Bulan Ini)</span>
                <div class="space-y-2 text-xs">
                    <div class="p-2.5 rounded-xl bg-slate-900/80 border border-white/5 flex items-center justify-between">
                        <span class="text-slate-400">Pemasukan:</span>
                        <span class="font-mono font-bold text-emerald-400">Rp {{ number_format($context['income'], 0, ',', '.') }}</span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-slate-900/80 border border-white/5 flex items-center justify-between">
                        <span class="text-slate-400">Pengeluaran:</span>
                        <span class="font-mono font-bold text-rose-400">Rp {{ number_format($context['expense'], 0, ',', '.') }}</span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-slate-900/80 border border-white/5 flex items-center justify-between">
                        <span class="text-slate-400">Arus Kas Bersih:</span>
                        <span class="font-mono font-bold {{ $context['net_balance'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">Rp {{ number_format($context['net_balance'], 0, ',', '.') }}</span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-slate-900/80 border border-white/5 flex items-center justify-between">
                        <span class="text-slate-400">Health Score:</span>
                        <span class="font-mono font-bold text-indigo-400">{{ $context['health_score'] }}/100 ({{ $context['health_grade'] }})</span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-slate-900/80 border border-white/5 flex items-center justify-between">
                        <span class="text-slate-400">Pos Terbesar:</span>
                        <span class="font-bold text-slate-200">{{ $context['top_category'] }}</span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-slate-900/80 border border-white/5 flex items-center justify-between">
                        <span class="text-slate-400">Cadangan Runway:</span>
                        <span class="font-mono font-bold text-cyan-400">{{ $context['runway_months'] }} Bulan</span>
                    </div>
                </div>
            </div>

            <!-- Bot Capabilities -->
            <div class="p-3.5 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-300 text-[11px] leading-relaxed">
                <i class="fa-solid fa-sparkles mr-1 text-indigo-400"></i>
                FINRA AI didukung oleh model Gemini yang mampu mensimulasikan perandaian skenario keuangan bebas (*what-if analysis*), kredit cicilan, alokasi bonus/THR, dan pertanyaan finansial personal.
            </div>
        </div>

        <div class="pt-4 border-t border-white/5">
            <form action="{{ route('chatbot.clear') }}" method="POST" onsubmit="return confirmAction(event, 'Bersihkan semua riwayat percakapan Anda dengan FINRA AI? Riwayat tanya-jawab sebelumnya akan dihapus permanen.', 'Bersihkan Riwayat Chat')">
                @csrf
                <button type="submit" class="w-full py-2 px-3 rounded-xl bg-slate-900 hover:bg-rose-950/40 border border-white/5 hover:border-rose-500/30 text-slate-400 hover:text-rose-300 text-xs font-semibold transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-trash-can text-xs"></i>
                    <span>Bersihkan Riwayat Chat</span>
                </button>
            </form>
        </div>
        </div>
    </div>

    <!-- Right: Chat Stream & Message Input -->
    <div class="flex-1 glass-card rounded-2xl flex flex-col overflow-hidden border border-white/5">
        <!-- Chat Header -->
        <div class="px-5 py-3.5 border-b border-white/5 flex items-center justify-between bg-slate-900/40">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleChatSidebar()" id="btnToggleSidebar" class="hidden lg:flex p-2 rounded-xl bg-slate-900/80 hover:bg-slate-800 border border-white/10 text-slate-400 hover:text-white transition items-center justify-center text-xs" title="Tampilkan / Sembunyikan Panel Ringkasan">
                    <i class="fa-solid fa-table-columns" id="iconToggleSidebar"></i>
                </button>
                <div class="w-8 h-8 rounded-lg bg-emerald-500/20 text-emerald-400 flex items-center justify-center">
                    <i class="fa-solid fa-comments text-sm"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-white">Konsultasi Bebas & Simulasi Finansial</h3>
                    <p class="text-[11px] text-slate-400">Ajukan perandaian atau pertanyaan bebas apa pun seputar kondisi keuangan akun Anda</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-medium bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                    <i class="fa-solid fa-database text-[9px]"></i> Riwayat Tersimpan
                </span>
            </div>
        </div>

        <!-- Chat Stream Body -->
        <div id="chatMessagesContainer" class="flex-1 overflow-y-auto p-6 space-y-4">
            <!-- Default Welcome Bot Message -->
            <div class="flex items-start gap-3 max-w-4xl lg:max-w-5xl">
                <div class="w-8 h-8 rounded-xl gradient-brand flex items-center justify-center text-white text-sm shrink-0 mt-0.5 shadow-md">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                </div>
                <div class="py-2.5 px-3 rounded-2xl bg-slate-900/90 border border-white/10 text-xs text-slate-200 leading-snug space-y-2 shadow-sm">
                    <p class="font-bold text-white">Halo {{ Auth::user()?->name ?? 'Sobat Finra' }}! Saya Finra AI.</p>
                    <p>
                        Saya telah memuat data pemasukan, pengeluaran, dan budget akunmu bulan ini. Kamu bebas bertanya apa saja:
                        skenario perandaian (*"Misal aku punya uang 10 juta...", "Kalau bulan depan kredit HP 5 juta aman ga?"*), saran alokasi investasi, hingga audit pos pengeluaran yang bocor.
                    </p>
                    <p class="text-slate-400 text-[11px]">Silakan pilih saran pertanyaan di bawah atau ketik langsung pertanyaanmu!</p>
                </div>
            </div>

            <!-- Existing Message History from DB -->
            @foreach($messages as $msg)
                @if($msg->role === 'user')
                    <div class="flex items-end justify-end gap-2">
                        <div class="py-2 px-2.5 rounded-2xl rounded-br-sm bg-emerald-500 text-slate-950 text-xs font-medium w-fit max-w-[70%] shadow-sm leading-snug whitespace-pre-line break-words">{{ $msg->message }}</div>
                        <div class="w-6 h-6 rounded-full bg-slate-800 border border-white/10 flex items-center justify-center text-slate-300 text-[10px] shrink-0 mb-0.5">
                            <i class="fa-solid fa-user"></i>
                        </div>
                    </div>
                @else
                    <div class="flex items-start gap-3 pr-16">
                        <div class="w-8 h-8 rounded-xl gradient-brand flex items-center justify-center text-white text-sm shrink-0 mt-0.5 shadow-md">
                            <i class="fa-solid fa-wand-magic-sparkles"></i>
                        </div>
                        <div class="py-2.5 px-3 rounded-2xl bg-slate-900/90 border border-white/10 text-xs text-slate-200 leading-snug shadow-sm message-content min-w-0 flex-1">
                            {!! nl2br(e($msg->message)) !!}
                        </div>
                    </div>
                @endif
            @endforeach

            <!-- Typing Indicator (Hidden by default) -->
            <div id="typingIndicator" class="hidden flex items-start gap-3">
                <div class="w-8 h-8 rounded-xl gradient-brand flex items-center justify-center text-white text-sm shrink-0 mt-0.5">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                </div>
                <div class="px-4 py-3 rounded-2xl bg-slate-900 border border-white/10 text-xs text-slate-400 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-bounce"></span>
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-bounce [animation-delay:0.2s]"></span>
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-bounce [animation-delay:0.4s]"></span>
                    <span class="ml-2 text-[11px] text-slate-400 font-medium">Finra AI sedang berpikir & menganalisis skenario...</span>
                </div>
            </div>
        </div>

        <!-- Suggestion Chips Bar -->
        <div id="suggestionBar" class="px-6 py-2.5 border-t border-white/5 bg-slate-950/60 overflow-x-auto">
            <div class="flex items-center gap-2 whitespace-nowrap" id="suggestionChips">
                <span class="text-[10px] font-bold uppercase text-slate-500 mr-1 shrink-0">Inspirasi Pertanyaan:</span>
                @foreach($suggestions as $sug)
                    <button type="button" onclick="sendQuickPrompt('{{ addslashes($sug) }}')" class="px-3 py-1 rounded-full text-[11px] bg-slate-900 hover:bg-slate-800 border border-white/10 text-slate-300 hover:text-white transition active:scale-95 shrink-0">
                        {{ $sug }}
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Message Input Bar Form -->
        <div class="p-4 border-t border-white/5 bg-slate-900/60">
            <form id="chatForm" onsubmit="handleChatSubmit(event)" class="flex items-center gap-3">
                <input type="text" id="chatInput" placeholder="Tanyakan apa saja seputar keuanganmu atau perandaian..." required autocomplete="off" class="flex-1 px-4 py-3 rounded-xl bg-slate-900 border border-white/10 text-white placeholder-slate-500 text-xs focus:outline-none focus:border-emerald-500 transition">
                <button type="submit" id="chatSubmitBtn" class="px-5 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs transition shadow-md shadow-emerald-500/20 active:scale-95 flex items-center gap-2 shrink-0">
                    <i class="fa-solid fa-paper-plane"></i>
                    <span class="hidden sm:inline">Kirim</span>
                </button>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    const messagesContainer = document.getElementById('chatMessagesContainer');
    const chatInput = document.getElementById('chatInput');
    const typingIndicator = document.getElementById('typingIndicator');
    const submitBtn = document.getElementById('chatSubmitBtn');
    const suggestionChips = document.getElementById('suggestionChips');
    const chatbotSidebar = document.getElementById('chatbotSidebar');

    function toggleChatSidebar() {
        if (!chatbotSidebar) return;
        chatbotSidebar.classList.toggle('lg:hidden');
        localStorage.setItem('finra_chatbot_sidebar_collapsed', chatbotSidebar.classList.contains('lg:hidden'));
    }

    // Restore saved sidebar state
    if (localStorage.getItem('finra_chatbot_sidebar_collapsed') === 'true' && chatbotSidebar) {
        chatbotSidebar.classList.add('lg:hidden');
    }

    function scrollToBottom() {
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

    scrollToBottom();

    function formatMarkdown(text) {
        if (!text) return '';
        let escaped = text
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');

        // Bold **text**
        escaped = escaped.replace(/\*\*(.*?)\*\*/g, '<strong class="font-bold text-white">$1</strong>');
        // Italic *text*
        escaped = escaped.replace(/\*(.*?)\*/g, '<em class="text-slate-300">$1</em>');
        // Bullet points • or -
        escaped = escaped.replace(/(?:^|\n)[-•]\s+(.*)/g, '<li class="ml-4 list-disc text-slate-300">$1</li>');
        // Newlines
        escaped = escaped.replace(/\n/g, '<br>');

        return escaped;
    }

    // Format server-rendered messages on initial load
    document.querySelectorAll('.message-content').forEach(el => {
        el.innerHTML = formatMarkdown(el.textContent.trim());
    });

    function sendQuickPrompt(promptText) {
        chatInput.value = promptText;
        handleChatSubmit(new Event('submit'));
    }

    async function handleChatSubmit(e) {
        if (e && e.preventDefault) e.preventDefault();
        const text = chatInput.value.trim();
        if (!text) return;

        // 1. Append user bubble
        const userBubble = document.createElement('div');
        userBubble.className = 'flex items-end justify-end gap-2';
        userBubble.innerHTML = `
            <div class="py-2 px-2.5 rounded-2xl rounded-br-sm bg-emerald-500 text-slate-950 text-xs font-medium w-fit max-w-[70%] shadow-sm leading-snug whitespace-pre-line break-words">${escapeHtml(text)}</div>
            <div class="w-6 h-6 rounded-full bg-slate-800 border border-white/10 flex items-center justify-center text-slate-300 text-[10px] shrink-0 mb-0.5">
                <i class="fa-solid fa-user"></i>
            </div>
        `;
        messagesContainer.appendChild(userBubble);
        chatInput.value = '';
        scrollToBottom();

        // 2. Move typing indicator below latest user message and show it
        messagesContainer.appendChild(typingIndicator);
        typingIndicator.classList.remove('hidden');
        submitBtn.disabled = true;
        scrollToBottom();

        // 3. Send request
        try {
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const res = await fetch('{{ route("chatbot.send") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ message: text })
            });

            const data = await res.json();
            typingIndicator.classList.add('hidden');
            submitBtn.disabled = false;

            if (data.success && data.reply) {
                const botBubble = document.createElement('div');
                botBubble.className = 'flex items-start gap-3 pr-16';
                botBubble.innerHTML = `
                    <div class="w-8 h-8 rounded-xl gradient-brand flex items-center justify-center text-white text-sm shrink-0 mt-0.5 shadow-md">
                        <i class="fa-solid fa-wand-magic-sparkles"></i>
                    </div>
                    <div class="py-2.5 px-3 rounded-2xl bg-slate-900/90 border border-white/10 text-xs text-slate-200 leading-snug shadow-sm min-w-0 flex-1">
                        ${formatMarkdown(data.reply.text)}
                    </div>
                `;
                messagesContainer.appendChild(botBubble);
                scrollToBottom();

                // Dynamically update suggestion chips if provided
                if (data.reply.suggestions && data.reply.suggestions.length > 0) {
                    let chipsHtml = '<span class="text-[10px] font-bold uppercase text-slate-500 mr-1 shrink-0">Lanjutan Diskusi:</span>';
                    data.reply.suggestions.forEach(s => {
                        chipsHtml += `<button type="button" onclick="sendQuickPrompt('${escapeHtml(s)}')" class="px-3 py-1 rounded-full text-[11px] bg-slate-900 hover:bg-slate-800 border border-white/10 text-slate-300 hover:text-white transition active:scale-95 shrink-0">${escapeHtml(s)}</button>`;
                    });
                    suggestionChips.innerHTML = chipsHtml;
                }
            }
        } catch (err) {
            console.error('Chat error:', err);
            typingIndicator.classList.add('hidden');
            submitBtn.disabled = false;

            const errorBubble = document.createElement('div');
            errorBubble.className = 'flex items-start gap-3 max-w-2xl';
            errorBubble.innerHTML = `
                <div class="w-8 h-8 rounded-xl bg-rose-500/20 text-rose-400 flex items-center justify-center text-sm shrink-0 mt-0.5">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div class="p-3.5 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-xs text-rose-300">
                    Maaf, Finra AI mengalami kendala sesaat dalam memproses jawaban. Silakan coba kembali.
                </div>
            `;
            messagesContainer.appendChild(errorBubble);
            scrollToBottom();
        }
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.innerText = text;
        return div.innerHTML;
    }
</script>
@endpush
