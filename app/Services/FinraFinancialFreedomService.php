<?php

namespace App\Services;

use App\Models\FinancialGoal;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class FinraFinancialFreedomService
{
    public function __construct(
        protected FinraAnalyticsService $analyticsService
    ) {}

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
     * Compute comprehensive Financial Freedom (FIRE) metrics.
     *
     * @return array<string, mixed>
     */
    public function calculateFireMetrics(
        ?float $customMonthlyExpense = null,
        ?float $customMonthlyInvestment = null,
        ?float $customCurrentNetWorth = null,
        float $swrRate = 0.04, // 4% Safe Withdrawal Rate (Rule of 25x)
        float $expectedReturnRate = 0.10, // 10% expected annual investment return
        float $inflationRate = 0.035, // 3.5% inflation
        int $currentAge = 25,
        int $targetRetirementAge = 40,
        User|int|null $user = null
    ): array {
        $userId = $this->resolveUserId($user);
        $monthlySummary = $this->analyticsService->getMonthlySummary(user: $userId);
        $actualMonthlyExpense = (float) ($monthlySummary['expense'] ?? 0);
        $actualMonthlyIncome = (float) ($monthlySummary['income'] ?? 0);
        $actualMonthlySurplus = max(0, $actualMonthlyIncome - $actualMonthlyExpense);

        // Effective monthly expense
        $monthlyExpense = ($customMonthlyExpense !== null && $customMonthlyExpense > 0)
            ? $customMonthlyExpense
            : ($actualMonthlyExpense > 0 ? $actualMonthlyExpense : 5000000); // Default 5jt if empty

        // Effective monthly investment capacity
        $monthlyInvestment = ($customMonthlyInvestment !== null && $customMonthlyInvestment >= 0)
            ? $customMonthlyInvestment
            : ($actualMonthlySurplus > 0 ? $actualMonthlySurplus : 1500000); // Default 1.5jt if empty

        // Current saved capital / net worth
        if ($customCurrentNetWorth !== null && $customCurrentNetWorth >= 0) {
            $currentNetWorth = $customCurrentNetWorth;
        } else {
            // Calculate sum of existing goals savings + total income - expense surplus
            $goalsTotalQuery = FinancialGoal::query();
            if ($userId) {
                $goalsTotalQuery->where('user_id', $userId);
            }
            $goalsTotal = (float) $goalsTotalQuery->sum('current_amount');
            $balance = (float) ($monthlySummary['net_balance'] ?? 0);
            $currentNetWorth = max(0, $goalsTotal + max(0, $balance));
        }

        // Annual expense & FIRE Numbers
        $annualExpense = $monthlyExpense * 12;
        $standardFireNumber = $annualExpense / $swrRate; // e.g. annualExpense * 25
        $leanFireNumber = ($annualExpense * 0.70) / $swrRate; // 70% basic living
        $fatFireNumber = ($annualExpense * 1.75) / $swrRate; // 175% luxurious lifestyle

        // Safe Withdrawal Rate: Monthly passive income at standard FIRE
        $monthlyPassiveIncome = ($standardFireNumber * $swrRate) / 12;

        // Current Progress Percentage
        $progressPercentage = $standardFireNumber > 0
            ? min(100.0, round(($currentNetWorth / $standardFireNumber) * 100, 2))
            : 0;

        // Real return rate (Return minus inflation)
        $realAnnualReturn = max(0.01, $expectedReturnRate - $inflationRate);
        $monthlyRealReturn = $realAnnualReturn / 12;

        // Time to reach FIRE calculation (Compound Interest formula)
        $monthsToFire = 0;
        $projectedWealth = $currentNetWorth;
        $maxSimulationMonths = 600; // 50 years max

        if ($monthlyInvestment > 0 || $currentNetWorth > 0) {
            while ($projectedWealth < $standardFireNumber && $monthsToFire < $maxSimulationMonths) {
                $projectedWealth = ($projectedWealth * (1 + $monthlyRealReturn)) + $monthlyInvestment;
                $monthsToFire++;
            }
        } else {
            $monthsToFire = 999;
        }

        $yearsToFire = floor($monthsToFire / 12);
        $remainingMonths = $monthsToFire % 12;
        $projectedFireAge = $currentAge + $yearsToFire;

        // Milestones
        $milestones = [
            [
                'name' => '1 Bulan Dana Cadangan',
                'description' => 'Biaya hidup aman untuk 1 bulan pertama',
                'target_amount' => $monthlyExpense,
                'is_achieved' => $currentNetWorth >= $monthlyExpense,
            ],
            [
                'name' => 'Dana Darurat Siap (6 Bulan)',
                'description' => 'Bantalan finansial stabil menghadapi krisis',
                'target_amount' => $monthlyExpense * 6,
                'is_achieved' => $currentNetWorth >= ($monthlyExpense * 6),
            ],
            [
                'name' => 'Fondasi Investasi (10% FIRE)',
                'description' => 'Aset produktif mulai menghasilkan passive return konsisten',
                'target_amount' => $standardFireNumber * 0.10,
                'is_achieved' => $currentNetWorth >= ($standardFireNumber * 0.10),
            ],
            [
                'name' => 'Kemerdekaan Seperempat (25% FIRE)',
                'description' => 'Hasil investasi mampu menutupi 25% pengeluaran hidup tahunan',
                'target_amount' => $standardFireNumber * 0.25,
                'is_achieved' => $currentNetWorth >= ($standardFireNumber * 0.25),
            ],
            [
                'name' => 'Setengah Jalan (50% FIRE)',
                'description' => 'Titik Coast FIRE: Investasi bertumbuh masif secara eksponensial',
                'target_amount' => $standardFireNumber * 0.50,
                'is_achieved' => $currentNetWorth >= ($standardFireNumber * 0.50),
            ],
            [
                'name' => '100% Financial Freedom (FIRE)',
                'description' => 'Bebas finansial seutuhnya! Bekerja atas dasar passion, bukan keharusan',
                'target_amount' => $standardFireNumber,
                'is_achieved' => $currentNetWorth >= $standardFireNumber,
            ],
        ];

        // Trajectory projection for Chart.js (Up to 30 years or FIRE reached)
        $projectionYears = 25;
        $chartLabels = [];
        $chartPortfolioValues = [];
        $chartFireLine = [];
        $chartInvestedCapital = [];

        $simPort = $currentNetWorth;
        $simCapital = $currentNetWorth;

        for ($yr = 0; $yr <= $projectionYears; $yr++) {
            $chartLabels[] = 'Thn '.$yr.' ('.($currentAge + $yr).' th)';
            $chartPortfolioValues[] = round($simPort);
            $chartInvestedCapital[] = round($simCapital);
            $chartFireLine[] = round($standardFireNumber);

            // Advance 1 year
            for ($m = 0; $m < 12; $m++) {
                $simPort = ($simPort * (1 + $monthlyRealReturn)) + $monthlyInvestment;
                $simCapital += $monthlyInvestment;
            }
        }

        // Existing FIRE Goal in database (if any)
        $savedGoalQuery = FinancialGoal::where('category', 'financial_freedom');
        if ($userId) {
            $savedGoalQuery->where('user_id', $userId);
        }
        $savedGoal = $savedGoalQuery->first();

        return [
            'monthly_expense' => $monthlyExpense,
            'annual_expense' => $annualExpense,
            'monthly_investment' => $monthlyInvestment,
            'current_net_worth' => $currentNetWorth,
            'standard_fire_number' => $standardFireNumber,
            'lean_fire_number' => $leanFireNumber,
            'fat_fire_number' => $fatFireNumber,
            'monthly_passive_income' => $monthlyPassiveIncome,
            'progress_percentage' => $progressPercentage,
            'months_to_fire' => $monthsToFire,
            'years_to_fire' => $yearsToFire,
            'remaining_months' => $remainingMonths,
            'current_age' => $currentAge,
            'target_retirement_age' => $targetRetirementAge,
            'projected_fire_age' => $projectedFireAge,
            'expected_return_rate' => $expectedReturnRate * 100,
            'inflation_rate' => $inflationRate * 100,
            'swr_rate' => $swrRate * 100,
            'milestones' => $milestones,
            'chart_data' => [
                'labels' => $chartLabels,
                'portfolio' => $chartPortfolioValues,
                'invested' => $chartInvestedCapital,
                'fire_target' => $chartFireLine,
            ],
            'saved_goal' => $savedGoal,
        ];
    }
}
