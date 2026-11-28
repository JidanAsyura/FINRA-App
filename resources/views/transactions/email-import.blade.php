@extends('layouts.app')

@php
    $headerTitle = 'Otomatisasi & Import Email Transaksi';
@endphp

@section('content')
<div class="space-y-6">

    <!-- Header Banner -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-2 border-b border-white/5">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-500/15 text-indigo-400 border border-indigo-500/30 text-xs font-bold tracking-wide uppercase mb-2">
                <i class="fa-solid fa-envelope-open-text text-amber-400"></i>
                <span>Smart Email & E-Receipt Intelligence</span>
            </div>
            <h2 class="text-2xl font-extrabold text-white tracking-tight">Otomatisasi Transaksi dari Email</h2>
            <p class="text-xs text-slate-400 mt-0.5">Ekstrak otomatis mutasi bank, QRIS, dan e-wallet tanpa input manual satu per satu</p>
        </div>

        <div class="flex items-center gap-3 self-start md:self-auto">
            <a href="{{ route('transactions.index') }}" class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-slate-300 hover:text-white border border-white/10 font-semibold text-xs transition">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali ke Transaksi</span>
            </a>
        </div>
    </div>

    <!-- Main 2-Column Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- Column 1: Smart AI Email / Receipt Scanner (7 Cols) -->
        <div class="lg:col-span-7 space-y-6">
            <div class="glass-card p-6 rounded-3xl border border-white/10 space-y-5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-indigo-500/20 text-indigo-400 flex items-center justify-center text-base shrink-0 border border-indigo-500/30">
                            <i class="fa-solid fa-wand-magic-sparkles"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-white">Smart Paste Email / Resi Bank</h3>
                            <p class="text-xs text-slate-400">Tempel teks notifikasi mutasi email, AI akan mengekstraknya secara instan</p>
                        </div>
                    </div>
                </div>

                <!-- Interactive Sample Chips -->
                <div>
                    <label class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block mb-2">Coba Contoh Template Email Bank & E-Wallet:</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" onclick="loadSample('bca_income')" class="px-3 py-1.5 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-300 border border-emerald-500/20 text-xs font-semibold transition active:scale-95">
                            🟢 BCA Transfer Masuk (Gaji)
                        </button>
                        <button type="button" onclick="loadSample('gopay_qris')" class="px-3 py-1.5 rounded-lg bg-teal-500/10 hover:bg-teal-500/20 text-teal-300 border border-teal-500/20 text-xs font-semibold transition active:scale-95">
                            🟣 GoPay QRIS (Kopi)
                        </button>
                        <button type="button" onclick="loadSample('mandiri_expense')" class="px-3 py-1.5 rounded-lg bg-blue-500/10 hover:bg-blue-500/20 text-blue-300 border border-blue-500/20 text-xs font-semibold transition active:scale-95">
                            🔵 Mandiri Livin' (Listrik)
                        </button>
                        <button type="button" onclick="loadSample('tokopedia_buy')" class="px-3 py-1.5 rounded-lg bg-purple-500/10 hover:bg-purple-500/20 text-purple-300 border border-purple-500/20 text-xs font-semibold transition active:scale-95">
                            🟠 Tokopedia Pembelian
                        </button>
                    </div>
                </div>

                <!-- Textarea Form -->
                <form id="emailParseForm" onsubmit="handleParseEmail(event)" class="space-y-4">
                    <div>
                        <textarea id="emailRawContent" rows="7" placeholder="Tempel teks notifikasi email mutasi Anda di sini... Contoh:&#10;&#10;M-Transfer Berhasil&#10;Tgl/Jam: 12/10/2026 14:30:15&#10;Rekening Tujuan: 1234567890 (PT KOPI KENANGAN)&#10;Jumlah: Rp 45.000,00&#10;No. Referensi: 987654321" class="w-full px-4 py-3 rounded-2xl bg-slate-900 border border-white/10 text-white placeholder-slate-500 text-xs font-mono focus:outline-none focus:border-indigo-500 transition leading-relaxed resize-y"></textarea>
                    </div>

                    <div class="flex items-center justify-between">
                        <button type="button" onclick="document.getElementById('emailRawContent').value = ''; hidePreview();" class="text-xs text-slate-400 hover:text-white transition">
                            Bersihkan Teks
                        </button>

                        <button type="submit" id="parseBtn" class="flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-500 to-purple-600 hover:from-indigo-400 hover:to-purple-500 text-white font-bold text-xs shadow-lg shadow-indigo-500/20 active:scale-95 transition">
                            <i class="fa-solid fa-bolt text-amber-300"></i>
                            <span id="parseBtnText">Analisis & Ekstrak dengan AI</span>
                        </button>
                    </div>
                </form>

                <!-- Extracted Preview Card (Hidden by default) -->
                <div id="parseResultCard" class="hidden p-5 rounded-2xl border border-indigo-500/30 bg-slate-900/80 space-y-4 animate-fade-in">
                    <div class="flex items-center justify-between border-b border-white/10 pb-3">
                        <div class="flex items-center gap-2">
                            <span id="previewTypeBadge" class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                                PEMASUKAN
                            </span>
                            <span id="previewProviderBadge" class="px-2.5 py-1 rounded-lg text-[10px] font-bold text-slate-300 bg-slate-800 border border-white/5">
                                Bank BCA
                            </span>
                        </div>
                        <span id="previewConfidence" class="text-[11px] font-mono text-emerald-400 font-bold">
                            Confidence: 95%
                        </span>
                    </div>

                    <form id="saveParsedForm" method="POST" action="{{ route('transactions.email-import.store') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="source" value="email_paste">
                        <input type="hidden" id="parsedType" name="type" value="expense">
                        <input type="hidden" id="parsedReferenceId" name="reference_id" value="">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Amount -->
                            <div>
                                <label class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Nominal (Rp):</label>
                                <input type="number" step="0.01" id="parsedAmount" name="amount" required class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-white/10 text-emerald-400 font-mono text-lg font-bold focus:outline-none focus:border-indigo-500">
                            </div>

                            <!-- Date -->
                            <div>
                                <label class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Tanggal Transaksi:</label>
                                <input type="date" id="parsedDate" name="date" required class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-white/10 text-white font-mono text-xs focus:outline-none focus:border-indigo-500">
                            </div>
                        </div>

                        <!-- Description -->
                        <div>
                            <label class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Keterangan / Merchant:</label>
                            <input type="text" id="parsedDescription" name="description" required class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-white/10 text-white text-xs font-semibold focus:outline-none focus:border-indigo-500">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Category Auto-Matched -->
                            <div>
                                <label class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Kategori (Deteksi Otomatis AI):</label>
                                <select id="parsedCategory" name="category_id" required class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-white/10 text-white text-xs focus:outline-none focus:border-indigo-500">
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }} ({{ ucfirst($cat->type) }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Payment Method -->
                            <div>
                                <label class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Metode Pembayaran:</label>
                                <select id="parsedPaymentMethod" name="payment_method" required class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-white/10 text-white text-xs focus:outline-none focus:border-indigo-500">
                                    <option value="bank_transfer">Transfer Bank / Virtual Account</option>
                                    <option value="qris">QRIS Standar Nasional</option>
                                    <option value="ewallet">E-Wallet (GoPay, OVO, ShopeePay)</option>
                                    <option value="credit_card">Kartu Kredit / Debit</option>
                                    <option value="cash">Tunai (Cash)</option>
                                </select>
                            </div>
                        </div>

                        <div class="pt-2 flex items-center justify-between">
                            <span class="text-[11px] text-slate-400">Data telah diverifikasi oleh AI parser.</span>
                            <button type="submit" class="flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs shadow-md shadow-emerald-500/20 active:scale-95 transition">
                                <i class="fa-solid fa-check"></i>
                                <span>Simpan ke Transaksi FINRA</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Column 2: Gmail Sync & Security (5 Cols) -->
        <div class="lg:col-span-5 space-y-6">

            <!-- Gmail Connection Card -->
            <div class="glass-card p-6 rounded-3xl border border-white/10 space-y-5">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-rose-500/20 text-rose-400 flex items-center justify-center text-base shrink-0 border border-rose-500/30">
                        <i class="fa-solid fa-envelope"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-white">Sinkronisasi Gmail Otomatis</h3>
                        <p class="text-xs text-slate-400">Integrasi langsung dengan kotak masuk Gmail Anda</p>
                    </div>
                </div>

                @if($user->google_access_token && $user->gmail_sync_enabled)
                    <!-- Connected State -->
                    <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-emerald-400 flex items-center gap-2">
                                <span class="h-2 w-2 rounded-full bg-emerald-400 animate-ping"></span>
                                <span>Gmail Terhubung</span>
                            </span>
                            <span class="text-[11px] font-mono text-slate-400">{{ $user->email }}</span>
                        </div>
                        <p class="text-xs text-slate-300">
                            FINRA dapat membaca email notifikasi mutasi transaksi perbankan dan e-wallet secara berkala.
                        </p>
                        <div class="text-[11px] text-slate-400 pt-1 border-t border-white/5">
                            Terakhir Sinkron: <span class="text-white font-mono font-bold">{{ $user->gmail_last_synced_at ? \Carbon\Carbon::parse($user->gmail_last_synced_at)->translatedFormat('d M Y, H:i') : 'Belum pernah' }}</span>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('transactions.email-import.sync-gmail') }}">
                        @csrf
                        <button type="submit" class="w-full flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-bold text-xs shadow-lg shadow-emerald-500/20 active:scale-95 transition">
                            <i class="fa-solid fa-rotate"></i>
                            <span>Tarik Email Mutasi dari Gmail Sekarang</span>
                        </button>
                    </form>

                    <div class="text-center">
                        <a href="{{ route('auth.google.gmail') }}" class="text-[11px] text-slate-400 hover:text-white underline">
                            Hubungkan Ulang / Perbarui Izin Gmail
                        </a>
                    </div>
                @else
                    <!-- Not Connected State -->
                    <div class="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/20 space-y-2">
                        <div class="flex items-center gap-2 text-xs font-bold text-amber-400">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            <span>Izin Baca Gmail Belum Diberikan</span>
                        </div>
                        <p class="text-xs text-slate-300 leading-relaxed">
                            @if($user->google_id)
                                Akun Google Anda (<strong class="text-white">{{ $user->email }}</strong>) sudah digunakan untuk login akun, namun Google mewajibkan konfirmasi persetujuan terpisah khusus untuk izin membaca email notifikasi transaksi.
                            @else
                                Hubungkan akun Google Anda dengan izin baca aman (*read-only*) agar FINRA dapat memindai email notifikasi mutasi secara otomatis di latar belakang.
                            @endif
                        </p>
                    </div>

                    <a href="{{ route('auth.google.gmail') }}" class="w-full flex items-center justify-center gap-2.5 px-5 py-3 rounded-2xl bg-white hover:bg-slate-100 text-slate-950 font-bold text-xs shadow-lg active:scale-95 transition">
                        <img src="https://www.google.com/favicon.ico" alt="Google" class="w-4 h-4">
                        <span>Beri Izin Baca Gmail (Read-Only)</span>
                    </a>
                @endif

                <!-- Security & Privacy Guarantee -->
                <div class="pt-3 border-t border-white/5 space-y-2 text-xs text-slate-400">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-300 block">Jaminan Keamanan & Privasi:</span>
                    <ul class="space-y-1.5 list-disc list-inside text-[11px] leading-relaxed">
                        <li><strong>Izin Read-Only:</strong> FINRA tidak dapat mengirim, mengedit, ataupun menghapus email Anda.</li>
                        <li><strong>Filter Khusus:</strong> Hanya email dengan subjek notifikasi bank/e-wallet yang diproses.</li>
                        <li><strong>Anti-Duplikasi:</strong> Email yang sama tidak akan pernah tercatat dua kali.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 3: Recent Email-Imported Transactions History -->
    <div class="glass-card rounded-3xl border border-white/10 overflow-hidden space-y-4 p-6">
        <div class="flex items-center justify-between pb-3 border-b border-white/5">
            <div>
                <h3 class="text-base font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left text-indigo-400"></i>
                    <span>Riwayat Transaksi Hasil Import Email & E-Receipt</span>
                </h3>
                <p class="text-xs text-slate-400">Daftar transaksi yang otomatis masuk melalui pemindai email</p>
            </div>
            <span class="text-xs font-mono font-bold text-indigo-400 px-3 py-1 rounded-full bg-indigo-500/10 border border-indigo-500/20">
                {{ $recentImports->count() }} Transaksi
            </span>
        </div>

        @if($recentImports->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-900/60 text-slate-400 uppercase font-bold tracking-wider text-[10px] border-b border-white/5">
                        <tr>
                            <th class="px-5 py-3.5">Tanggal</th>
                            <th class="px-5 py-3.5">Keterangan</th>
                            <th class="px-5 py-3.5">Kategori</th>
                            <th class="px-5 py-3.5">Sumber</th>
                            <th class="px-5 py-3.5 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        @foreach($recentImports as $tx)
                            <tr class="hover:bg-white/[0.02] transition">
                                <td class="px-5 py-3.5 font-mono text-slate-300 whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($tx->date)->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="font-bold text-white block">{{ $tx->description }}</span>
                                    @if($tx->email_reference_id)
                                        <span class="text-[10px] text-slate-400 font-mono">Ref: {{ $tx->email_reference_id }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-semibold bg-slate-800 text-slate-300 border border-white/5">
                                        {{ $tx->category->name ?? 'Lain-lain' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase font-mono {{ $tx->source === 'gmail_sync' ? 'bg-rose-500/15 text-rose-400 border border-rose-500/20' : 'bg-indigo-500/15 text-indigo-400 border border-indigo-500/20' }}">
                                        {{ $tx->source === 'gmail_sync' ? 'Gmail Sync' : 'Email Paste' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono font-bold {{ $tx->type === 'income' ? 'text-emerald-400' : 'text-rose-400' }} whitespace-nowrap">
                                    {{ $tx->type === 'income' ? '+' : '-' }} Rp {{ number_format($tx->amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="py-12 text-center space-y-3">
                <div class="w-12 h-12 rounded-2xl bg-slate-900 text-slate-500 flex items-center justify-center mx-auto text-xl">
                    <i class="fa-solid fa-inbox"></i>
                </div>
                <h4 class="text-sm font-bold text-white">Belum Ada Transaksi dari Email</h4>
                <p class="text-xs text-slate-400 max-w-sm mx-auto">
                    Gunakan pemindai di atas dengan menempelkan teks notifikasi transfer atau klik salah satu tombol contoh untuk menguji coba!
                </p>
            </div>
        @endif
    </div>

</div>

<!-- Interactive JS for Sample Loading and Parsing -->
<script>
const samples = {
    bca_income: `M-Transfer Berhasil\nTanggal: 12/10/2026 09:15:20\nJenis Transaksi: Transfer Masuk\nPengirim: PT GLOBAL TECH INDONESIA\nKeterangan: Gaji dan Bonus Project Oktober 2026\nJumlah: Rp 8.500.000,00\nNo. Referensi: BCA982347102`,
    gopay_qris: `Pembayaran QRIS Berhasil!\nMerchant: Kopi Kenangan Mall Kota Kasablanka\nMetode: GoPay Saldo\nWaktu: 12 Oktober 2026, 13:45 WIB\nTotal Pembayaran: Rp 42.000\nOrder ID: GP-883920194\nNMID: ID10200392019`,
    mandiri_expense: `Resi Pembayaran Livin' by Mandiri\nTanggal Transaksi: 12-10-2026 10:20:00\nNo Referensi: LIVIN88392104\nPenyedia Jasa: PLN Pascabayar (Listrik Rumah)\nNominal: Rp 450.000,00\nStatus: Sukses`,
    tokopedia_buy: `Tokopedia - Pembayaran Berhasil!\nNomor Invoice: INV/20261012/MPL/39201938\nToko: Erigo Official Store\nTotal Belanja: Rp 289.000\nMetode Pembayaran: BCA Virtual Account\nWaktu Transaksi: 12/10/2026`
};

function loadSample(key) {
    if (samples[key]) {
        document.getElementById('emailRawContent').value = samples[key];
        // Automatically trigger parse
        document.getElementById('parseBtn').click();
    }
}

function hidePreview() {
    document.getElementById('parseResultCard').classList.add('hidden');
}

async function handleParseEmail(e) {
    e.preventDefault();
    const content = document.getElementById('emailRawContent').value.trim();
    if (!content) {
        alert('Silakan tempel teks email transaksi terlebih dahulu.');
        return;
    }

    const btn = document.getElementById('parseBtn');
    const btnText = document.getElementById('parseBtnText');
    btn.disabled = true;
    btnText.textContent = 'Menganalisis Teks...';

    try {
        const response = await fetch("{{ route('transactions.email-import.parse') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ content: content })
        });

        const data = await response.json();

        if (data && data.amount > 0) {
            // Fill preview card
            const isIncome = data.type === 'income';
            const badge = document.getElementById('previewTypeBadge');
            badge.textContent = isIncome ? 'PEMASUKAN' : 'PENGELUARAN';
            badge.className = isIncome
                ? 'px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider bg-emerald-500/20 text-emerald-400 border border-emerald-500/30'
                : 'px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider bg-rose-500/20 text-rose-400 border border-rose-500/30';

            document.getElementById('previewProviderBadge').textContent = data.source_name || 'Transaksi';
            document.getElementById('previewConfidence').textContent = 'Confidence: ' + Math.round((data.confidence || 0.9) * 100) + '%';

            document.getElementById('parsedType').value = data.type;
            document.getElementById('parsedAmount').value = data.amount;
            document.getElementById('parsedDate').value = data.date;
            document.getElementById('parsedDescription').value = data.description;
            document.getElementById('parsedReferenceId').value = data.reference_id || '';

            if (data.category_id) {
                document.getElementById('parsedCategory').value = data.category_id;
            }
            if (data.payment_method) {
                document.getElementById('parsedPaymentMethod').value = data.payment_method;
            }

            document.getElementById('parseResultCard').classList.remove('hidden');
            document.getElementById('parseResultCard').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } else {
            alert('Tidak ditemukan data transaksi yang valid dalam teks tersebut. Pastikan teks memuat nominal dan informasi transaksi.');
        }
    } catch (err) {
        console.error(err);
        alert('Terjadi kesalahan saat memproses teks.');
    } finally {
        btn.disabled = false;
        btnText.textContent = 'Analisis & Ekstrak dengan AI';
    }
}
</script>
@endsection
