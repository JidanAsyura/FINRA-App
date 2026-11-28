<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Keuangan Bulanan — {{ $user ? $user->name : 'FINRA' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    @vite(['resources/css/app.css'])

    <style>
        body {
            font-family: 'Plus Jakarta Sans', Arial, Helvetica, sans-serif;
            background-color: #0f172a;
            color: #000000;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            font-size: 11px;
        }

        .font-mono {
            font-family: 'JetBrains Mono', 'Courier New', Courier, monospace;
        }

        /* Printable Continuous Paper Sheet */
        .paper-sheet {
            background: #ffffff;
            width: 100%;
            max-width: 900px;
            margin: 25px auto;
            padding: 35px 45px;
            border: 1px solid #cbd5e1;
            box-shadow: 0 10px 30px -5px rgba(0, 0, 0, 0.4);
            min-height: 1050px;
            position: relative;
        }

        .table-ledger {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            line-height: 1.5;
        }

        .table-ledger th {
            font-weight: 700;
            padding: 5px 8px;
            color: #0f172a;
            border-bottom: 1.5px solid #475569;
        }

        .table-ledger td {
            padding: 4px 8px;
            color: #0f172a;
            vertical-align: top;
            border-bottom: 1px solid #f1f5f9;
        }

        .section-header-bar {
            background-color: #e2e8f0;
            padding: 6px 10px;
            font-weight: 700;
            font-size: 12px;
            margin-top: 18px;
            margin-bottom: 6px;
            border-radius: 2px;
        }

        .section-summary-bar {
            background-color: #e2e8f0;
            padding: 6px 10px;
            font-weight: 700;
            font-size: 11.5px;
            margin-top: 4px;
            margin-bottom: 22px;
            border-radius: 2px;
        }

        .calculation-grand-box {
            background-color: #f8fafc;
            border: 1.5px solid #0f172a;
            padding: 12px 18px;
            margin-top: 25px;
            margin-bottom: 25px;
            border-radius: 4px;
        }

        @media print {
            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .paper-sheet {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 15mm 15mm !important;
                border: none !important;
                box-shadow: none !important;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body class="py-6 px-4">

    <!-- Top Floating Toolbar (No Print) -->
    <div class="max-w-[900px] mx-auto mb-5 flex flex-wrap items-center justify-between gap-3 bg-slate-900/95 backdrop-blur-md p-3.5 rounded-2xl border border-white/10 text-white no-print shadow-2xl">
        <div class="flex items-center gap-3">
            <a href="{{ route('reports.index', ['month' => $selectedMonth]) }}" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold flex items-center gap-1.5 transition">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali ke Laporan</span>
            </a>
            <div class="h-4 w-px bg-white/10"></div>
            <div class="text-xs">
                <span class="text-slate-400">Periode:</span>
                <strong class="text-emerald-400 font-mono ml-1">{{ $summary['month_label'] }}</strong>
            </div>
        </div>

        <div class="flex items-center gap-2.5">
            <form method="GET" action="{{ route('reports.statement') }}" class="flex items-center gap-2">
                <input type="month" name="month" value="{{ $selectedMonth }}" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded-xl bg-slate-950 border border-white/10 text-white text-xs font-mono focus:outline-none focus:border-emerald-500">
            </form>

            <button onclick="window.print()" class="px-4 py-1.5 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-bold text-xs flex items-center gap-2 shadow-lg shadow-blue-500/20 transition active:scale-95">
                <i class="fa-solid fa-print"></i>
                <span>Cetak / Simpan PDF</span>
            </button>
        </div>
    </div>

    <!-- The Ledger Paper Document Matching Accounting Template -->
    <div class="paper-sheet">

        <!-- Top Timestamp & Date Banner -->
        <div class="flex items-center justify-between text-[11px] text-slate-800 font-mono pb-2">
            <span>{{ \Carbon\Carbon::now()->format('H:i') }}</span>
            <span>{{ \Carbon\Carbon::now()->format('d F, Y') }}</span>
        </div>

        <!-- Document Centered Header -->
        <div class="text-center pt-2 pb-5 space-y-1">
            <h1 class="text-base font-extrabold uppercase tracking-wide text-slate-900">
                {{ $user ? $user->name : 'FINRA Keuangan Pribadi' }}
            </h1>
            <h2 class="text-xl font-black text-sky-600 tracking-tight">
                Rekap Keuangan Bulanan
            </h2>
            <p class="text-[11px] font-bold text-rose-800">
                {{ $targetCarbon->copy()->startOfMonth()->format('l, F d, Y') }} - {{ $targetCarbon->copy()->endOfMonth()->format('l, F d, Y') }}
            </p>
        </div>

        <!-- 1. BAGIAN PENDAPATAN (INCOMES) -->
        <div class="mb-5">
            <div class="section-header-bar flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="text-sky-700 font-bold font-mono">4000-00-000</span>
                    <span class="text-sky-600 font-bold uppercase tracking-wide">Pendapatan & Arus Masuk (Income)</span>
                </div>
                <span class="text-slate-600 font-mono text-[10px]">{{ $incomes->count() }} Transaksi</span>
            </div>

            <table class="table-ledger">
                <thead>
                    <tr>
                        <th class="text-left w-[90px]">Tanggal</th>
                        <th class="text-left w-[40px]">Tp</th>
                        <th class="text-left w-[100px]">No. Ref.</th>
                        <th class="text-left">Keterangan Pendapatan</th>
                        <th class="text-left w-[120px]">Kategori / Sumber</th>
                        <th class="text-right w-[140px]">Nominal (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    @php $sumIncome = 0; @endphp
                    @forelse($incomes as $inc)
                        @php
                            $sumIncome += (float) $inc->amount;
                            $refNo = $inc->email_reference_id ? substr($inc->email_reference_id, 0, 10) : 'CR'.str_pad($inc->id, 6, '0', STR_PAD_LEFT);
                        @endphp
                        <tr>
                            <td class="font-mono text-slate-800">{{ \Carbon\Carbon::parse($inc->date)->format('n/j/Y') }}</td>
                            <td class="font-mono text-slate-700 font-bold">CR</td>
                            <td class="font-mono text-slate-800">{{ $refNo }}</td>
                            <td class="text-slate-900 font-semibold">{{ $inc->description }}</td>
                            <td class="text-slate-700">{{ $inc->category?->name ?? 'Pendapatan Lain' }}</td>
                            <td class="text-right font-mono font-bold text-slate-900">
                                Rp {{ number_format($inc->amount, 2, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center italic text-slate-500 py-3">
                                Tidak ada data pendapatan pada periode bulan ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="section-summary-bar flex items-center justify-between">
                <span class="font-bold text-slate-800 uppercase tracking-wider">Total Pendapatan :</span>
                <span class="font-mono font-bold text-slate-900 text-right text-xs">
                    Rp {{ number_format($summary['income'], 2, ',', '.') }}
                </span>
            </div>
        </div>

        <!-- 2. BAGIAN PENGELUARAN (EXPENSES) -->
        <div class="mb-5">
            <div class="section-header-bar flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="text-sky-700 font-bold font-mono">5000-00-000</span>
                    <span class="text-sky-600 font-bold uppercase tracking-wide">Pengeluaran & Beban Operasional (Expenses)</span>
                </div>
                <span class="text-slate-600 font-mono text-[10px]">{{ $expenses->count() }} Transaksi</span>
            </div>

            <table class="table-ledger">
                <thead>
                    <tr>
                        <th class="text-left w-[90px]">Tanggal</th>
                        <th class="text-left w-[40px]">Tp</th>
                        <th class="text-left w-[100px]">No. Ref.</th>
                        <th class="text-left">Keterangan Pengeluaran</th>
                        <th class="text-left w-[120px]">Kategori</th>
                        <th class="text-right w-[140px]">Nominal (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    @php $sumExpense = 0; @endphp
                    @forelse($expenses as $exp)
                        @php
                            $sumExpense += (float) $exp->amount;
                            $refNo = $exp->email_reference_id ? substr($exp->email_reference_id, 0, 10) : 'CD'.str_pad($exp->id, 6, '0', STR_PAD_LEFT);
                        @endphp
                        <tr>
                            <td class="font-mono text-slate-800">{{ \Carbon\Carbon::parse($exp->date)->format('n/j/Y') }}</td>
                            <td class="font-mono text-slate-700 font-bold">CD</td>
                            <td class="font-mono text-slate-800">{{ $refNo }}</td>
                            <td class="text-slate-900 font-medium">
                                {{ $exp->description }}
                                @if($exp->is_anomaly)
                                    <span class="text-[9px] font-mono text-rose-600 font-bold ml-1">[Anomali]</span>
                                @endif
                            </td>
                            <td class="text-slate-700">{{ $exp->category?->name ?? 'Umum' }}</td>
                            <td class="text-right font-mono font-bold text-slate-900">
                                Rp {{ number_format($exp->amount, 2, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center italic text-slate-500 py-3">
                                Tidak ada data pengeluaran pada periode bulan ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="section-summary-bar flex items-center justify-between">
                <span class="font-bold text-slate-800 uppercase tracking-wider">Total Pengeluaran :</span>
                <span class="font-mono font-bold text-slate-900 text-right text-xs">
                    Rp {{ number_format($summary['expense'], 2, ',', '.') }}
                </span>
            </div>
        </div>

        <!-- 3. RANGKUMAN KALKULASI: PENDAPATAN - PENGELUARAN = SISA (NET BALANCE) -->
        <div class="calculation-grand-box">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-3 pb-2 border-b border-slate-300 flex items-center justify-between">
                <span>Rangkuman Neraca Bersih Bulan Ini (Calculation Summary)</span>
                <span class="font-mono text-[10px] text-slate-500">Metode: Pendapatan - Pengeluaran = Sisa</span>
            </div>

            <div class="space-y-2 text-xs">
                <!-- Total Pendapatan -->
                <div class="flex items-center justify-between">
                    <span class="font-semibold text-slate-800">Total Pendapatan (Inflow) :</span>
                    <span class="font-mono font-bold text-slate-900 text-sm">
                        Rp {{ number_format($summary['income'], 2, ',', '.') }}
                    </span>
                </div>

                <!-- Total Pengeluaran -->
                <div class="flex items-center justify-between">
                    <span class="font-semibold text-slate-800">Total Pengeluaran (Outflow) :</span>
                    <span class="font-mono font-bold text-slate-900 text-sm">
                        (Rp {{ number_format($summary['expense'], 2, ',', '.') }})
                    </span>
                </div>

                <div class="border-t-2 border-slate-900 pt-2 flex items-center justify-between">
                    <div>
                        <span class="font-extrabold text-slate-900 uppercase tracking-wide text-xs">Sisa Bersih (Net Surplus / Defisit) :</span>
                        <span class="text-[10px] text-slate-500 block font-mono">
                            {{ $summary['net_balance'] >= 0 ? 'Surplus Operasional Bersih' : 'Defisit Pengeluaran Bulanan' }}
                        </span>
                    </div>
                    <div class="text-right">
                        <span class="font-mono font-black text-base {{ $summary['net_balance'] >= 0 ? 'text-slate-900' : 'text-rose-700' }}">
                            {{ $summary['net_balance'] < 0 ? '-' : '' }}Rp {{ number_format(abs($summary['net_balance']), 2, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Document Footer Separator & Page Indicator -->
        <div class="pt-6 mt-8 border-t border-slate-900 text-[11px] text-slate-700 flex justify-between items-center">
            <span>Halaman : 1</span>
            <span class="font-mono text-[10px] text-slate-500">FINRA AI Verification Audit Hash: {{ $auditHash }}</span>
        </div>

    </div>

</body>
</html>
