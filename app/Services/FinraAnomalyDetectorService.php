<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\FinancialAlert;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class FinraAnomalyDetectorService
{
    /**
     * Resolve the target user ID for data scoping.
     */
    protected function resolveUserId(User|int|null $user = null): ?int
    {
        if ($user instanceof User) {
            return $user->id;
        }

        if (is_numeric($user)) {
            return (int) $user;
        }

        return Auth::id();
    }

    /**
     * Inspect a single transaction for anomalies upon creation or update.
     */
    public function inspectTransaction(Transaction $transaction): bool
    {
        if ($transaction->type !== 'expense' || ! $transaction->category_id) {
            return false;
        }

        $userId = $transaction->user_id ?: Auth::id();

        // Get past 30-90 days transactions in this category for this user (excluding this one if editing)
        $historyQuery = Transaction::where('category_id', $transaction->category_id)
            ->where('type', 'expense')
            ->where('id', '!=', $transaction->id ?? 0)
            ->where('date', '>=', Carbon::now()->subMonths(3)->toDateString());

        if ($userId) {
            $historyQuery->where('user_id', $userId);
        }

        $history = $historyQuery->pluck('amount');

        if ($history->count() >= 3) {
            $avg = $history->avg();
            $stdDev = $this->calculateStandardDeviation($history->toArray(), $avg);

            // Anomaly if amount > 3x average or (avg + 2.5 * stdDev)
            $threshold = max($avg * 2.8, $avg + (2.2 * $stdDev));

            if ($transaction->amount >= $threshold && $transaction->amount > 250000) {
                $categoryName = $transaction->category?->name ?? 'Kategori';
                $formattedAmount = 'Rp '.number_format($transaction->amount, 0, ',', '.');
                $formattedAvg = 'Rp '.number_format($avg, 0, ',', '.');

                $reason = "Nominal transaksi ({$formattedAmount}) melonjak signifikan dibandingkan rata-rata riwayat kategori {$categoryName} ({$formattedAvg}).";

                $transaction->is_anomaly = true;
                $transaction->anomaly_reason = $reason;
                $transaction->saveQuietly();

                FinancialAlert::create([
                    'user_id' => $userId,
                    'type' => 'anomaly',
                    'severity' => 'warning',
                    'title' => "Lonjakan Pengeluaran: {$transaction->description}",
                    'message' => $reason,
                    'related_id' => $transaction->id,
                    'action_url' => '/transactions',
                ]);

                return true;
            }
        }

        return false;
    }

    /**
     * Scan budgets for the current month and generate warnings or exceeded alerts.
     */
    public function scanBudgetAlerts(?string $month = null, User|int|null $user = null): int
    {
        $userId = $this->resolveUserId($user);
        $targetMonth = $month ? Carbon::parse($month) : Carbon::now();
        $period = $targetMonth->format('Y-m');
        $start = $targetMonth->copy()->startOfMonth()->toDateString();
        $end = $targetMonth->copy()->endOfMonth()->toDateString();

        $budgetsQuery = Budget::with('category')->where('period_month', $period);
        if ($userId) {
            $budgetsQuery->where('user_id', $userId);
        }
        $budgets = $budgetsQuery->get();
        $alertsGenerated = 0;

        foreach ($budgets as $budget) {
            $spentQuery = Transaction::where('category_id', $budget->category_id)
                ->where('type', 'expense')
                ->whereBetween('date', [$start, $end]);
            if ($userId) {
                $spentQuery->where('user_id', $userId);
            }
            $spent = (float) $spentQuery->sum('amount');

            $limit = (float) $budget->monthly_limit;
            if ($limit <= 0) {
                continue;
            }

            $percentage = ($spent / $limit) * 100;
            $catName = $budget->category?->name ?? 'Kategori';

            if ($percentage >= 100) {
                // Check if alert already exists for this period & category
                $alertQuery = FinancialAlert::where('type', 'budget_exceeded')
                    ->where('related_id', $budget->id)
                    ->whereDate('created_at', '>=', $start);
                if ($userId) {
                    $alertQuery->where('user_id', $userId);
                }

                if (! $alertQuery->exists()) {
                    FinancialAlert::create([
                        'user_id' => $userId,
                        'type' => 'budget_exceeded',
                        'severity' => 'danger',
                        'title' => "Anggaran {$catName} Terlampaui!",
                        'message' => 'Pengeluaran telah mencapai Rp '.number_format($spent, 0, ',', '.').' ('.round($percentage).'% dari limit Rp '.number_format($limit, 0, ',', '.').').',
                        'related_id' => $budget->id,
                        'action_url' => '/budgets',
                    ]);
                    $alertsGenerated++;
                }
            } elseif ($percentage >= $budget->alert_threshold_percent) {
                $alertQuery = FinancialAlert::where('type', 'budget_warning')
                    ->where('related_id', $budget->id)
                    ->whereDate('created_at', '>=', $start);
                if ($userId) {
                    $alertQuery->where('user_id', $userId);
                }

                if (! $alertQuery->exists()) {
                    FinancialAlert::create([
                        'user_id' => $userId,
                        'type' => 'budget_warning',
                        'severity' => 'warning',
                        'title' => "Peringatan Anggaran: {$catName} Hampir Habis",
                        'message' => 'Pengeluaran telah mencapai '.round($percentage).'% dari batas anggaran Rp '.number_format($limit, 0, ',', '.').'.',
                        'related_id' => $budget->id,
                        'action_url' => '/budgets',
                    ]);
                    $alertsGenerated++;
                }
            }
        }

        return $alertsGenerated;
    }

    /**
     * Calculate sample standard deviation.
     *
     * @param  array<int, float|int>  $numbers
     */
    private function calculateStandardDeviation(array $numbers, float $mean): float
    {
        $count = count($numbers);
        if ($count <= 1) {
            return 0.0;
        }

        $variance = array_reduce($numbers, function ($carry, $item) use ($mean) {
            return $carry + pow($item - $mean, 2);
        }, 0) / ($count - 1);

        return sqrt($variance);
    }
}
