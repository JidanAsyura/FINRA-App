<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\TransactionCategory;
use App\Services\FinraAnalyticsService;
use App\Services\FinraAnomalyDetectorService;
use App\Services\FinraBudgetRecommendationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function __construct(
        protected FinraBudgetRecommendationService $budgetService,
        protected FinraAnalyticsService $analyticsService,
        protected FinraAnomalyDetectorService $anomalyDetector,
    ) {}

    /**
     * Display budgets, 50/30/20 smart analysis, and recommendations.
     */
    public function index(Request $request): View
    {
        $userId = Auth::id();
        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));

        // Scan alerts
        $this->anomalyDetector->scanBudgetAlerts($selectedMonth, $userId);

        $categoryExpenses = $this->analyticsService->getCategoryExpenses($selectedMonth, $userId);
        $budgetRuleAnalysis = $this->budgetService->getBudgetRuleAnalysis($selectedMonth, $userId);
        $recommendations = $this->budgetService->getCategoryRecommendations($selectedMonth, $userId);
        $expenseCategories = TransactionCategory::where('type', 'expense')->orderBy('name')->get();

        return view('budgets.index', compact(
            'selectedMonth',
            'categoryExpenses',
            'budgetRuleAnalysis',
            'recommendations',
            'expenseCategories',
        ));
    }

    /**
     * Store or update a budget limit for a category and month.
     */
    public function store(Request $request): RedirectResponse
    {
        $userId = Auth::id();
        $validated = $request->validate([
            'category_id' => ['required', 'exists:transaction_categories,id'],
            'period_month' => ['required', 'string', 'regex:/^\d{4}-\d{2}$/'],
            'monthly_limit' => ['required', 'numeric', 'min:10000'],
            'alert_threshold_percent' => ['required', 'integer', 'min:50', 'max:100'],
        ]);

        Budget::updateOrCreate(
            [
                'user_id' => $userId,
                'category_id' => $validated['category_id'],
                'period_month' => $validated['period_month'],
            ],
            [
                'monthly_limit' => $validated['monthly_limit'],
                'alert_threshold_percent' => $validated['alert_threshold_percent'],
            ]
        );

        $this->anomalyDetector->scanBudgetAlerts($validated['period_month'], $userId);

        return redirect()->back()->with('success', 'Anggaran kategori berhasil disimpan!');
    }

    /**
     * Apply AI recommended budgets for the selected month.
     */
    public function applyRecommendations(Request $request): RedirectResponse
    {
        $userId = Auth::id();
        $period = $request->input('period_month', Carbon::now()->format('Y-m'));

        $count = $this->budgetService->applyRecommendations($period, $userId);
        $this->anomalyDetector->scanBudgetAlerts($period, $userId);

        return redirect()->back()->with('success', "Berhasil menerapkan {$count} rekomendasi anggaran cerdas FINRA untuk periode {$period}!");
    }
}
