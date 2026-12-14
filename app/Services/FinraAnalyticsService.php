<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\FinancialGoal;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FinraAnalyticsService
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
     * Get monthly metrics including income, expense, net balance, and savings rate.
     *
     * @return array<string, mixed>
     */
    public function getMonthlySummary(?string $month = null, User|int|null $user = null): array
    {
        $userId = $this->resolveUserId($user);
        $targetMonth = $month ? Carbon::parse($month) : Carbon::now();
        $startOfMonth = $targetMonth->copy()->startOfMonth()->toDateString();
        $endOfMonth = $targetMonth->copy()->endOfMonth()->toDateString();

        $incomeQuery = Transaction::where('type', 'income')
            ->whereBetween('date', [$startOfMonth, $endOfMonth]);
        if ($userId) {
            $incomeQuery->where('user_id', $userId);
        }
        $income = (float) $incomeQuery->sum('amount');

        $expenseQuery = Transaction::where('type', 'expense')
            ->whereBetween('date', [$startOfMonth, $endOfMonth]);
        if ($userId) {
            $expenseQuery->where('user_id', $userId);
        }
        $expense = (float) $expenseQuery->sum('amount');

        $netBalance = $income - $expense;
        $savingsRate = $income > 0 ? round(($netBalance / $income) * 100, 1) : 0;

        // Previous month comparison
        $prevMonth = $targetMonth->copy()->subMonth();
        $prevStart = $prevMonth->copy()->startOfMonth()->toDateString();
        $prevEnd = $prevMonth->copy()->endOfMonth()->toDateString();

        $prevIncomeQuery = Transaction::where('type', 'income')->whereBetween('date', [$prevStart, $prevEnd]);
        if ($userId) {
            $prevIncomeQuery->where('user_id', $userId);
        }
        $prevIncome = (float) $prevIncomeQuery->sum('amount');

        $prevExpenseQuery = Transaction::where('type', 'expense')->whereBetween('date', [$prevStart, $prevEnd]);
        if ($userId) {
            $prevExpenseQuery->where('user_id', $userId);
        }
        $prevExpense = (float) $prevExpenseQuery->sum('amount');

        $expenseChangePercent = $prevExpense > 0
            ? round((($expense - $prevExpense) / $prevExpense) * 100, 1)
            : 0;

        $incomeChangePercent = $prevIncome > 0
            ? round((($income - $prevIncome) / $prevIncome) * 100, 1)
            : 0;

        // Daily average expense
        $daysCount = $targetMonth->isCurrentMonth() ? max(1, Carbon::now()->day) : $targetMonth->daysInMonth;
        $dailyBurnRate = $expense > 0 ? round($expense / $daysCount, 2) : 0;

        return [
            'period_month' => $targetMonth->format('Y-m'),
            'month_label' => $targetMonth->translatedFormat('F Y'),
            'income' => $income,
            'expense' => $expense,
            'net_balance' => $netBalance,
            'savings_rate' => $savingsRate,
            'prev_income' => $prevIncome,
            'prev_expense' => $prevExpense,
            'expense_change_percent' => $expenseChangePercent,
            'income_change_percent' => $incomeChangePercent,
            'daily_burn_rate' => $dailyBurnRate,
            'days_counted' => $daysCount,
        ];
    }

    /**
     * Get expense breakdown grouped by category for a given month.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getCategoryExpenses(?string $month = null, User|int|null $user = null): Collection
    {
        $userId = $this->resolveUserId($user);
        $targetMonth = $month ? Carbon::parse($month) : Carbon::now();
        $period = $targetMonth->format('Y-m');
        $startOfMonth = $targetMonth->copy()->startOfMonth()->toDateString();
        $endOfMonth = $targetMonth->copy()->endOfMonth()->toDateString();

        $categories = TransactionCategory::where('type', 'expense')->get();

        $budgetQuery = Budget::where('period_month', $period);
        if ($userId) {
            $budgetQuery->where('user_id', $userId);
        }
        $budgets = $budgetQuery->get()->keyBy('category_id');

        $totalExpenseQuery = Transaction::where('type', 'expense')
            ->whereBetween('date', [$startOfMonth, $endOfMonth]);
        if ($userId) {
            $totalExpenseQuery->where('user_id', $userId);
        }
        $totalExpense = (float) $totalExpenseQuery->sum('amount');

        return $categories->map(function ($cat) use ($startOfMonth, $endOfMonth, $budgets, $totalExpense, $userId) {
            $spentQuery = Transaction::where('category_id', $cat->id)
                ->where('type', 'expense')
                ->whereBetween('date', [$startOfMonth, $endOfMonth]);
            if ($userId) {
                $spentQuery->where('user_id', $userId);
            }
            $spent = (float) $spentQuery->sum('amount');

            $budgetObj = $budgets->get($cat->id);
            $limit = $budgetObj ? (float) $budgetObj->monthly_limit : null;
            $percentOfBudget = $limit && $limit > 0 ? round(($spent / $limit) * 100, 1) : null;
            $percentOfTotal = $totalExpense > 0 ? round(($spent / $totalExpense) * 100, 1) : 0;

            return [
                'id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'color' => $cat->color,
                'icon' => $cat->icon,
                'rule_type' => $cat->budget_rule_type,
                'spent' => $spent,
                'budget_limit' => $limit,
                'percent_of_budget' => $percentOfBudget,
                'percent_of_total' => $percentOfTotal,
                'is_over_budget' => $limit ? ($spent > $limit) : false,
            ];
        })->filter(fn ($item) => $item['spent'] > 0 || $item['budget_limit'] !== null)
            ->sortByDesc('spent')
            ->values();
    }

    /**
     * Get daily cashflow trend for the current/selected month.
     *
     * @return array<string, mixed>
     */
    public function getDailyTrend(?string $month = null, User|int|null $user = null): array
    {
        $userId = $this->resolveUserId($user);
        $targetMonth = $month ? Carbon::parse($month) : Carbon::now();
        $startOfMonth = $targetMonth->copy()->startOfMonth();
        $endOfMonth = $targetMonth->isCurrentMonth() ? Carbon::now() : $targetMonth->copy()->endOfMonth();

        $days = [];
        $incomeData = [];
        $expenseData = [];

        $current = $startOfMonth->copy();
        while ($current->lte($endOfMonth)) {
            $dateStr = $current->toDateString();
            $label = $current->format('d M');

            $incQ = Transaction::where('type', 'income')->where('date', $dateStr);
            $expQ = Transaction::where('type', 'expense')->where('date', $dateStr);
            if ($userId) {
                $incQ->where('user_id', $userId);
                $expQ->where('user_id', $userId);
            }

            $days[] = $label;
            $incomeData[] = (float) $incQ->sum('amount');
            $expenseData[] = (float) $expQ->sum('amount');

            $current->addDay();
        }

        return [
            'labels' => $days,
            'income' => $incomeData,
            'expense' => $expenseData,
        ];
    }

    /**
     * Calculate 0-100 financial health score.
     *
     * @return array<string, mixed>
     */
    public function calculateFinancialHealthScore(?string $month = null, User|int|null $user = null): array
    {
        $userId = $this->resolveUserId($user);
        $summary = $this->getMonthlySummary($month, $user);
        $categories = $this->getCategoryExpenses($month, $user);

        $goalsQuery = FinancialGoal::query();
        if ($userId) {
            $goalsQuery->where('user_id', $userId);
        }
        $goals = $goalsQuery->get();

        $score = 50; // base score
        $insights = [];

        // 1. Savings rate criteria (up to +25 or -25)
        $savingsRate = $summary['savings_rate'];
        if ($savingsRate >= 20) {
            $score += 25;
            $insights[] = "Tingkat tabungan sangat sehat ({$savingsRate}% dari pendapatan).";
        } elseif ($savingsRate >= 10) {
            $score += 15;
            $insights[] = "Tingkat tabungan cukup baik ({$savingsRate}%). Targetkan minimal 20% untuk kestabilan.";
        } elseif ($savingsRate > 0) {
            $score += 5;
            $insights[] = "Tingkat tabungan rendah ({$savingsRate}%). Coba evaluasi pengeluaran non-esensial.";
        } else {
            $score -= 20;
            $insights[] = 'Arus kas negatif (pengeluaran melebihi pemasukan bulan ini).';
        }

        // 2. Budget adherence (up to +15 or -15)
        $overBudgetCnt = $categories->where('is_over_budget', true)->count();
        if ($categories->whereNotNull('budget_limit')->count() > 0) {
            if ($overBudgetCnt === 0) {
                $score += 15;
                $insights[] = 'Disiplin anggaran sangat baik, tidak ada pos anggaran yang terlampaui.';
            } else {
                $score -= ($overBudgetCnt * 5);
                $insights[] = "Terdapat {$overBudgetCnt} kategori pengeluaran yang melebihi batas anggaran.";
            }
        }

        // 3. Goals activity (up to +10)
        $activeGoals = $goals->where('is_completed', false);
        if ($activeGoals->count() > 0) {
            $avgProgress = $activeGoals->avg('percentage');
            if ($avgProgress > 40) {
                $score += 10;
                $insights[] = "Progres target finansial berjalan positif (rata-rata {$avgProgress}%).";
            } else {
                $score += 5;
                $insights[] = 'Ada target finansial aktif, pertahankan konsistensi menabung.';
            }
        }

        $finalScore = max(10, min(100, $score));

        $grade = match (true) {
            $finalScore >= 85 => 'Sangat Baik (A)',
            $finalScore >= 70 => 'Baik (B)',
            $finalScore >= 55 => 'Cukup (C)',
            default => 'Perlu Perhatian (D)',
        };

        $color = match (true) {
            $finalScore >= 85 => '#10b981',
            $finalScore >= 70 => '#3b82f6',
            $finalScore >= 55 => '#f59e0b',
            default => '#ef4444',
        };

        return [
            'score' => $finalScore,
            'grade' => $grade,
            'color' => $color,
            'insights' => $insights,
        ];
    }

    /**
     * Get distinct transaction years for annual filter.
     *
     * @return array<int>
     */
    public function getAvailableYears(User|int|null $user = null): array
    {
        $userId = $this->resolveUserId($user);
        $query = Transaction::query();
        if ($userId) {
            $query->where('user_id', $userId);
        }

        $yearExpr = DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%Y', date) AS INTEGER)"
            : 'YEAR(date)';

        $years = $query->selectRaw("DISTINCT {$yearExpr} as year")
            ->orderByDesc('year')
            ->pluck('year')
            ->filter()
            ->map(fn ($y) => (int) $y)
            ->toArray();

        if (empty($years)) {
            $years = [(int) Carbon::now()->year];
        }

        return $years;
    }

    /**
     * Get complete annual performance analytics for all years or a specific year.
     *
     * @return array<string, mixed>
     */
    public function getAnnualAnalytics(?int $selectedYear = null, User|int|null $user = null): array
    {
        $userId = $this->resolveUserId($user);
        $availableYears = $this->getAvailableYears($user);
        $targetYear = $selectedYear ?: ($availableYears[0] ?? (int) Carbon::now()->year);

        // 1. Annual Breakdown for all years (table & multi-year trend)
        $txQuery = Transaction::query();
        if ($userId) {
            $txQuery->where('user_id', $userId);
        }

        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $yearExpr = $isSqlite ? "CAST(strftime('%Y', date) AS INTEGER)" : 'YEAR(date)';
        $monthExpr = $isSqlite ? "CAST(strftime('%m', date) AS INTEGER)" : 'MONTH(date)';

        $allAnnualRows = $txQuery->selectRaw("
            {$yearExpr} as year,
            SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income,
            SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expense,
            COUNT(*) as total_transactions
        ")
            ->groupBy('year')
            ->orderBy('year', 'asc')
            ->get();

        $annualHistory = [];
        foreach ($allAnnualRows as $row) {
            $y = (int) $row->year;
            $inc = (float) $row->total_income;
            $exp = (float) $row->total_expense;
            $net = $inc - $exp;
            $sr = $inc > 0 ? round(($net / $inc) * 100, 1) : 0.0;

            // Top categories for this year
            $topCats = Transaction::with('category')
                ->whereYear('date', $y)
                ->where('type', 'expense')
                ->when($userId, fn ($q) => $q->where('user_id', $userId))
                ->selectRaw('category_id, SUM(amount) as total_amount')
                ->groupBy('category_id')
                ->orderByDesc('total_amount')
                ->take(3)
                ->get()
                ->map(fn ($c) => [
                    'name' => $c->category?->name ?? 'Lain-lain',
                    'amount' => (float) $c->total_amount,
                ]);

            $annualHistory[] = [
                'year' => $y,
                'income' => $inc,
                'expense' => $exp,
                'net_savings' => $net,
                'savings_rate' => $sr,
                'transaction_count' => (int) $row->total_transactions,
                'top_categories' => $topCats,
            ];
        }

        // 2. Deep Dive for Selected Target Year (Monthly trend 1-12)
        $monthQuery = Transaction::whereYear('date', $targetYear);
        if ($userId) {
            $monthQuery->where('user_id', $userId);
        }

        $monthlyBreakdown = $monthQuery->selectRaw("
            {$monthExpr} as month_num,
            SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as income,
            SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expense
        ")
            ->groupBy('month_num')
            ->orderBy('month_num', 'asc')
            ->get()
            ->keyBy('month_num');

        $monthsLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $monthlyChartIncome = [];
        $monthlyChartExpense = [];
        $monthlyChartNet = [];

        for ($m = 1; $m <= 12; $m++) {
            $mRow = $monthlyBreakdown->get($m);
            $mInc = (float) ($mRow?->income ?? 0);
            $mExp = (float) ($mRow?->expense ?? 0);
            $monthlyChartIncome[] = $mInc;
            $monthlyChartExpense[] = $mExp;
            $monthlyChartNet[] = $mInc - $mExp;
        }

        // Summary for target year
        $yearSummary = collect($annualHistory)->firstWhere('year', $targetYear) ?? [
            'year' => $targetYear,
            'income' => 0.0,
            'expense' => 0.0,
            'net_savings' => 0.0,
            'savings_rate' => 0.0,
            'transaction_count' => 0,
            'top_categories' => collect(),
        ];

        // Top 10 expenses in target year
        $topExpensesYear = Transaction::with('category')
            ->whereYear('date', $targetYear)
            ->where('type', 'expense')
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->orderByDesc('amount')
            ->take(10)
            ->get();

        return [
            'available_years' => $availableYears,
            'selected_year' => $targetYear,
            'year_summary' => $yearSummary,
            'annual_history' => $annualHistory,
            'monthly_trend' => [
                'labels' => $monthsLabels,
                'incomes' => $monthlyChartIncome,
                'expenses' => $monthlyChartExpense,
                'nets' => $monthlyChartNet,
            ],
            'top_expenses_year' => $topExpensesYear,
        ];
    }
}
