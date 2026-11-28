<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\Budget;
use App\Models\FinancialGoal;
use App\Models\FinancialAlert;
use App\Models\ChatMessage;
use Carbon\Carbon;

$user = User::firstOrCreate(
    ['email' => 'demo@finra.ai'],
    ['name' => 'Jidan Asyura Hartana', 'password' => bcrypt('password123')]
);

echo "User ID: " . $user->id . "\n";

// Budgets
Budget::where('user_id', $user->id)->delete();
$foodCat = TransactionCategory::where('slug', 'food_drinks')->first() ?? TransactionCategory::first();
$transCat = TransactionCategory::where('slug', 'transportation')->first() ?? TransactionCategory::skip(1)->first();
$billCat = TransactionCategory::where('slug', 'bills_utilities')->first() ?? TransactionCategory::skip(2)->first();

Budget::create([
    'user_id' => $user->id,
    'category_id' => $foodCat->id,
    'period_month' => Carbon::now()->format('Y-m'),
    'monthly_limit' => 2500000,
    'alert_threshold_percent' => 80
]);

Budget::create([
    'user_id' => $user->id,
    'category_id' => $transCat->id,
    'period_month' => Carbon::now()->format('Y-m'),
    'monthly_limit' => 1000000,
    'alert_threshold_percent' => 80
]);

Budget::create([
    'user_id' => $user->id,
    'category_id' => $billCat->id,
    'period_month' => Carbon::now()->format('Y-m'),
    'monthly_limit' => 3000000,
    'alert_threshold_percent' => 85
]);

// Goals
FinancialGoal::where('user_id', $user->id)->delete();
FinancialGoal::create([
    'user_id' => $user->id,
    'name' => 'Dana Darurat 6 Bulan',
    'category' => 'emergency_fund',
    'target_amount' => 30000000,
    'current_amount' => 18500000,
    'target_date' => Carbon::now()->addMonths(8)->toDateString(),
    'color' => '#10b981',
    'is_completed' => false,
    'notes' => 'Alokasi aman untuk perlindungan finansial keluarga.'
]);

FinancialGoal::create([
    'user_id' => $user->id,
    'name' => 'Portofolio Saham Fama-French',
    'category' => 'investment',
    'target_amount' => 50000000,
    'current_amount' => 15000000,
    'target_date' => Carbon::now()->addMonths(14)->toDateString(),
    'color' => '#6366f1',
    'is_completed' => false,
    'notes' => 'Akumulasi saham faktor Value & High Profitability.'
]);

// Alerts
FinancialAlert::where('user_id', $user->id)->delete();
FinancialAlert::create([
    'user_id' => $user->id,
    'type' => 'budget_warning',
    'severity' => 'warning',
    'title' => 'Peringatan Anggaran 80% — Makanan & Minuman',
    'message' => 'Pengeluaran kategori Makanan & Minuman bulan ini telah mencapai Rp 2.050.000 (82% dari batas Rp 2.500.000).',
    'is_read' => false
]);
FinancialAlert::create([
    'user_id' => $user->id,
    'type' => 'saving_insight',
    'severity' => 'success',
    'title' => 'Alokasi Kas Ideal (Rule 50/30/20)',
    'message' => 'Rasio tabungan dan investasi Anda mencapai 33.3%, melebihi ambang batas minimum 20%.',
    'is_read' => false
]);

// Chat messages
ChatMessage::where('user_id', $user->id)->delete();
$sid = 'session_demo_1';
ChatMessage::create([
    'user_id' => $user->id,
    'session_id' => $sid,
    'role' => 'user',
    'message' => 'Halo FINRA, tadi siang saya makan ayam bakar sama es teh habis 35 ribu tolong catat ya.'
]);
ChatMessage::create([
    'user_id' => $user->id,
    'session_id' => $sid,
    'role' => 'assistant',
    'message' => "Siap! Transaksi berhasil diproses:\n• Nominal: Rp 35.000\n• Kategori: Makanan & Minuman\n• Status: Berhasil dicatat ke database\n\nPagu anggaran Makanan & Minuman kini berada di 82% dari batas pagu bulanan (Early Warning Alert aktif)."
]);
ChatMessage::create([
    'user_id' => $user->id,
    'session_id' => $sid,
    'role' => 'user',
    'message' => 'Bagaimana status kesehatan alokasi kas saya menurut formula 50/30/20?'
]);
ChatMessage::create([
    'user_id' => $user->id,
    'session_id' => $sid,
    'role' => 'assistant',
    'message' => "Berdasarkan analisis deterministik FINRA bulan Oktober 2026:\n• Kebutuhan Pokok (Needs): 48.2% (Ideal ≤ 50%)\n• Keinginan (Wants): 18.5% (Ideal ≤ 30%)\n• Tabungan & Investasi: 33.3% (Ideal ≥ 20%)\n\nKondisi finansial Anda berada di kategori SEHAT PRIMA."
]);

echo "Successfully seeded all rich demo data!\n";
