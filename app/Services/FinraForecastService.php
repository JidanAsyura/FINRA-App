<?php

namespace App\Services;

use App\Models\FinancialGoal;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class FinraForecastService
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
     * Compute projection metrics for future months.
     *
     * @return array<string, mixed>
     */
    public function getProjections(int $monthsAhead = 6, float $expenseAdjustmentPercent = 0.0, User|int|null $user = null): array
    {
        $userId = $this->resolveUserId($user);

        // 1. Calculate baseline historical stats from past 3 months
        $threeMonthsAgo = Carbon::now()->subMonths(3)->startOfMonth()->startOfDay()->toDateTimeString();
        $now = Carbon::now()->endOfDay()->toDateTimeString();

        $incQuery = Transaction::where('type', 'income')->whereBetween('date', [$threeMonthsAgo, $now]);
        $expQuery = Transaction::where('type', 'expense')->whereBetween('date', [$threeMonthsAgo, $now]);
        if ($userId) {
            $incQuery->where('user_id', $userId);
            $expQuery->where('user_id', $userId);
        }

        $historicalIncome = (float) $incQuery->sum('amount');
        $historicalExpense = (float) $expQuery->sum('amount');

        // Check how many months of transactions exist up to 3 months
        $firstTxQuery = Transaction::orderBy('date', 'asc');
        if ($userId) {
            $firstTxQuery->where('user_id', $userId);
        }
        $firstTransaction = $firstTxQuery->first();

        $monthsSpan = 1;
        if ($firstTransaction && $firstTransaction->date) {
            $firstCarbon = Carbon::parse($firstTransaction->date)->startOfMonth();
            $diff = $firstCarbon->diffInMonths(Carbon::now()->startOfMonth()) + 1;
            $monthsSpan = max(1, min(3, (int) $diff));
        }

        $hasHistory = ($historicalIncome > 0 || $historicalExpense > 0);
        $avgMonthlyIncome = $hasHistory ? ($historicalIncome / $monthsSpan) : 0.0;
        $avgMonthlyExpense = $hasHistory ? ($historicalExpense / $monthsSpan) : 0.0;

        // Apply scenario adjustment (e.g. user simulates -15% expense)
        $adjustedMonthlyExpense = $avgMonthlyExpense * (1 + ($expenseAdjustmentPercent / 100));
        $monthlyNetSavings = $avgMonthlyIncome - $adjustedMonthlyExpense;

        // Current cumulative net balance
        $currentIncQuery = Transaction::where('type', 'income');
        $currentExpQuery = Transaction::where('type', 'expense');
        if ($userId) {
            $currentIncQuery->where('user_id', $userId);
            $currentExpQuery->where('user_id', $userId);
        }

        $currentTotalIncome = (float) $currentIncQuery->sum('amount');
        $currentTotalExpense = (float) $currentExpQuery->sum('amount');
        $currentSavings = max(0.0, $currentTotalIncome - $currentTotalExpense);

        // Runway calculation: current savings / monthly expense
        if ($adjustedMonthlyExpense > 0) {
            $runwayMonths = round($currentSavings / $adjustedMonthlyExpense, 1);
        } else {
            $runwayMonths = $currentSavings > 0 ? 99.0 : 0.0;
        }

        // Future trajectory array
        $trajectory = [];
        $runningBalance = $currentSavings;

        for ($i = 1; $i <= $monthsAhead; $i++) {
            $futureDate = Carbon::now()->addMonths($i);
            $runningBalance += $monthlyNetSavings;

            $trajectory[] = [
                'month_index' => $i,
                'month_name' => $futureDate->translatedFormat('F Y'),
                'month_short' => $futureDate->format('M Y'),
                'projected_income' => round($avgMonthlyIncome),
                'projected_expense' => round($adjustedMonthlyExpense),
                'projected_net' => round($monthlyNetSavings),
                'accumulated_savings' => round($runningBalance),
            ];
        }

        // Goals projection
        $goalsQuery = FinancialGoal::where('is_completed', false);
        if ($userId) {
            $goalsQuery->where('user_id', $userId);
        }

        $goals = $goalsQuery->get()->map(function ($goal) use ($monthlyNetSavings) {
            $remaining = max(0.0, (float) $goal->target_amount - (float) $goal->current_amount);
            $monthsNeeded = ($monthlyNetSavings > 0 && $remaining > 0)
                ? ceil($remaining / ($monthlyNetSavings * 0.5))
                : null;

            $estimatedDate = $monthsNeeded ? Carbon::now()->addMonths((int) $monthsNeeded)->format('d M Y') : 'Memerlukan Arus Kas Positif';

            return [
                'id' => $goal->id,
                'name' => $goal->name,
                'target_amount' => $goal->target_amount,
                'current_amount' => $goal->current_amount,
                'remaining' => $remaining,
                'percentage' => $goal->percentage,
                'months_needed' => $monthsNeeded,
                'estimated_completion_date' => $estimatedDate,
            ];
        });

        return [
            'baseline' => [
                'has_history' => $hasHistory,
                'months_tracked' => $monthsSpan,
                'avg_monthly_income' => round($avgMonthlyIncome),
                'avg_monthly_expense' => round($avgMonthlyExpense),
                'adjusted_monthly_expense' => round($adjustedMonthlyExpense),
                'monthly_net_savings' => round($monthlyNetSavings),
                'current_savings' => round($currentSavings),
                'runway_months' => $runwayMonths,
                'expense_adjustment_percent' => $expenseAdjustmentPercent,
            ],
            'trajectory' => $trajectory,
            'goals_forecast' => $goals,
        ];
    }
}
