<?php

namespace App\Http\Controllers;

use App\Models\FinancialAlert;
use App\Models\FinancialGoal;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Services\FinraAnalyticsService;
use App\Services\FinraAnomalyDetectorService;
use App\Services\FinraForecastService;
use App\Services\FinraRecurringIncomeService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected FinraAnalyticsService $analyticsService,
        protected FinraForecastService $forecastService,
        protected FinraAnomalyDetectorService $anomalyService,
        protected FinraRecurringIncomeService $recurringService,
    ) {}

    /**
     * Display the main FINRA Financial Analytics Dashboard.
     */
    public function index(Request $request): View
    {
        $userId = Auth::id();
        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));

        // Process any due recurring incomes automatically on dashboard visit
        if ($userId) {
            $this->recurringService->processDueIncomes($userId);
        }

        // Scan budget alerts to ensure notifications are up-to-date
        $this->anomalyService->scanBudgetAlerts($selectedMonth, $userId);

        $summary = $this->analyticsService->getMonthlySummary($selectedMonth, $userId);
        $categories = $this->analyticsService->getCategoryExpenses($selectedMonth, $userId);
        $dailyTrend = $this->analyticsService->getDailyTrend($selectedMonth, $userId);
        $healthScore = $this->analyticsService->calculateFinancialHealthScore($selectedMonth, $userId);
        $forecast = $this->forecastService->getProjections(3, 0.0, $userId);

        $alertsQuery = FinancialAlert::where('is_read', false)->latest()->take(5);
        if ($userId) {
            $alertsQuery->where('user_id', $userId);
        }
        $alerts = $alertsQuery->get();

        $recentTransactionsQuery = Transaction::with('category')
            ->latest('date')
            ->latest('id')
            ->take(8);
        if ($userId) {
            $recentTransactionsQuery->where('user_id', $userId);
        }
        $recentTransactions = $recentTransactionsQuery->get();

        $goalsQuery = FinancialGoal::latest()->take(4);
        if ($userId) {
            $goalsQuery->where('user_id', $userId);
        }
        $goals = $goalsQuery->get();

        $allCategories = TransactionCategory::orderBy('name')->get();

        return view('dashboard.index', compact(
            'summary',
            'categories',
            'dailyTrend',
            'healthScore',
            'forecast',
            'alerts',
            'recentTransactions',
            'goals',
            'allCategories',
            'selectedMonth',
        ));
    }
}
