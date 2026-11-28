<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class FinraBudgetRecommendationService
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
     * Compute 50/30/20 allocation breakdown and compare with actual user spending.
     *
     * @return array<string, mixed>
     */
    public function getBudgetRuleAnalysis(?string $month = null, User|int|null $user = null): array
    {
        $userId = $this->resolveUserId($user);
        $targetMonth = $month ? Carbon::parse($month) : Carbon::now();
        $start = $targetMonth->copy()->startOfMonth()->startOfDay()->toDateTimeString();
        $end = $targetMonth->copy()->endOfMonth()->endOfDay()->toDateTimeString();

        $incQuery = Transaction::where('type', 'income')->whereBetween('date', [$start, $end]);
        if ($userId) {
            $incQuery->where('user_id', $userId);
        }
        $income = (float) $incQuery->sum('amount');

        // Fallback to average monthly income if current month income is not recorded yet
        if ($income <= 0) {
            $pastIncQuery = Transaction::where('type', 'income')
                ->where('date', '>=', Carbon::now()->subMonths(3)->startOfDay()->toDateTimeString());
            if ($userId) {
                $pastIncQuery->where('user_id', $userId);
            }
            $pastIncomeAvg = (float) $pastIncQuery->avg('amount');
            $income = $pastIncomeAvg > 0 ? $pastIncomeAvg : 0.0;
        }

        // Ideal allocations (50-30-20 rule)
        $idealNeeds = $income * 0.50;
        $idealWants = $income * 0.30;
        $idealSavings = $income * 0.20;

        // Actual spending grouped by rule type
        $categories = TransactionCategory::with(['transactions' => function ($q) use ($start, $end, $userId) {
            $q->whereBetween('date', [$start, $end]);
            if ($userId) {
                $q->where('user_id', $userId);
            }
        }])->get();

        $actualNeeds = 0.0;
        $actualWants = 0.0;
        $actualSavings = 0.0;

        foreach ($categories as $cat) {
            $spent = (float) $cat->transactions->where('type', 'expense')->sum('amount');
            if ($cat->budget_rule_type === 'needs') {
                $actualNeeds += $spent;
            } elseif ($cat->budget_rule_type === 'wants') {
                $actualWants += $spent;
            } elseif ($cat->budget_rule_type === 'savings') {
                $actualSavings += $spent;
            }
        }

        // Also add actual savings from Net Balance if positive
        $totalExpense = $actualNeeds + $actualWants;
        $netSaved = max(0.0, $income - $totalExpense);
        $totalSavings = max($actualSavings, $netSaved);

        $actualNeedsPercent = $income > 0 ? round(($actualNeeds / $income) * 100, 1) : 0;
        $actualWantsPercent = $income > 0 ? round(($actualWants / $income) * 100, 1) : 0;
        $actualSavingsPercent = $income > 0 ? round(($totalSavings / $income) * 100, 1) : 0;

        // Recommendations
        $recommendations = [];
        if ($actualNeedsPercent > 50) {
            $gap = round($actualNeedsPercent - 50, 1);
            $recommendations[] = [
                'type' => 'needs_over',
                'title' => 'Pos Kebutuhan Melebihi 50%',
                'text' => "Kebutuhan pokok Anda menyerap {$actualNeedsPercent}% pendapatan (+{$gap}% di atas ideal). Pertimbangkan mencari alternatif tagihan yang lebih hemat atau efisiensi pengeluaran harian.",
                'badge' => 'warning',
            ];
        }

        if ($actualWantsPercent > 30) {
            $gap = round($actualWantsPercent - 30, 1);
            $recommendations[] = [
                'type' => 'wants_over',
                'title' => 'Pos Keinginan & Gaya Hidup Melebihi 30%',
                'text' => "Pengeluaran hiburan dan belanja mencapai {$actualWantsPercent}% pendapatan (+{$gap}%). Pangkas pos non-esensial ini untuk memperkuat tabungan dan investasi.",
                'badge' => 'danger',
            ];
        }

        if ($actualSavingsPercent < 20) {
            $recommendations[] = [
                'type' => 'savings_low',
                'title' => 'Alokasi Tabungan di Bawah 20%',
                'text' => "Alokasi tabungan saat ini {$actualSavingsPercent}%. Untuk mencapai kebebasan finansial dan dana darurat aman, prioritaskan menabung minimal 20% (Rp ".number_format($idealSavings, 0, ',', '.').') di awal bulan.',
                'badge' => 'info',
            ];
        } else {
            $recommendations[] = [
                'type' => 'savings_good',
                'title' => 'Alokasi Tabungan Sangat Sehat!',
                'text' => "Selamat! Anda berhasil mengamankan {$actualSavingsPercent}% pendapatan untuk tabungan & investasi (di atas standar 20%).",
                'badge' => 'success',
            ];
        }

        return [
            'income' => $income,
            'ideal' => [
                'needs' => $idealNeeds,
                'wants' => $idealWants,
                'savings' => $idealSavings,
            ],
            'actual' => [
                'needs' => $actualNeeds,
                'wants' => $actualWants,
                'savings' => $totalSavings,
                'needs_percent' => $actualNeedsPercent,
                'wants_percent' => $actualWantsPercent,
                'savings_percent' => $actualSavingsPercent,
            ],
            'recommendations' => $recommendations,
        ];
    }

    /**
     * Generate smart category budget suggestions tailored to income and historical spending.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getCategoryRecommendations(?string $month = null, User|int|null $user = null): Collection
    {
        $userId = $this->resolveUserId($user);
        $analysis = $this->getBudgetRuleAnalysis($month, $userId);
        $income = $analysis['income'];

        $categories = TransactionCategory::where('type', 'expense')->get();

        return $categories->map(function ($cat) use ($income, $userId) {
            // Check average past 2 months spent in this category
            $pastQuery = Transaction::where('category_id', $cat->id)
                ->where('type', 'expense')
                ->where('date', '>=', Carbon::now()->subMonths(2)->toDateString());
            if ($userId) {
                $pastQuery->where('user_id', $userId);
            }
            $pastAvg = (float) $pastQuery->sum('amount');
            $monthlyPastAvg = $pastAvg > 0 ? ($pastAvg / 2) : 0;

            // Ideal guideline share per rule type
            $recommendedLimit = match ($cat->budget_rule_type) {
                'needs' => match ($cat->slug) {
                    'makanan-minuman', 'food' => $income * 0.20,
                    'tempat-tinggal-utilitas', 'housing', 'tagihan-utilitas' => $income * 0.15,
                    'transportasi', 'transport' => $income * 0.10,
                    'kesehatan', 'health' => $income * 0.05,
                    default => $income * 0.05,
                },
                'wants' => match ($cat->slug) {
                    'hiburan-lifestyle', 'entertainment' => $income * 0.10,
                    'belanja-shopping', 'shopping' => $income * 0.12,
                    'liburan-travel', 'travel' => $income * 0.08,
                    default => $income * 0.08,
                },
                'savings' => $income * 0.20,
                default => $income * 0.05,
            };

            // Blend 70% guideline + 30% realistic historical average if history exists
            if ($monthlyPastAvg > 0) {
                $recommendedLimit = round(($recommendedLimit * 0.7) + ($monthlyPastAvg * 0.3), -4);
            } else {
                $recommendedLimit = round($recommendedLimit, -4);
            }

            return [
                'category_id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'color' => $cat->color,
                'icon' => $cat->icon,
                'rule_type' => $cat->budget_rule_type,
                'recommended_limit' => max(100000, $recommendedLimit),
                'past_avg' => $monthlyPastAvg,
            ];
        });
    }

    /**
     * Apply recommended budgets to the target month.
     */
    public function applyRecommendations(string $periodMonth, User|int|null $user = null): int
    {
        $userId = $this->resolveUserId($user);
        $recommendations = $this->getCategoryRecommendations($periodMonth, $userId);
        $count = 0;

        foreach ($recommendations as $rec) {
            Budget::updateOrCreate(
                [
                    'user_id' => $userId,
                    'category_id' => $rec['category_id'],
                    'period_month' => $periodMonth,
                ],
                [
                    'monthly_limit' => $rec['recommended_limit'],
                    'alert_threshold_percent' => 80,
                ]
            );
            $count++;
        }

        return $count;
    }
}
