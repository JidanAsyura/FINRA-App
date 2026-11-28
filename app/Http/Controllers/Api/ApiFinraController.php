<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Models\FinancialAlert;
use App\Models\FinancialGoal;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Services\FinraAnalyticsService;
use App\Services\FinraAnomalyDetectorService;
use App\Services\FinraBudgetRecommendationService;
use App\Services\FinraCategorizerService;
use App\Services\FinraChatbotService;
use App\Services\FinraEmailTransactionParserService;
use App\Services\FinraFactorInvestingService;
use App\Services\FinraFinancialFreedomService;
use App\Services\FinraForecastService;
use App\Services\FinraGmailSyncService;
use App\Services\FinraInvestmentService;
use App\Services\FinraMarketAnalysisService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiFinraController extends Controller
{
    public function __construct(
        protected FinraAnalyticsService $analyticsService,
        protected FinraBudgetRecommendationService $budgetService,
        protected FinraForecastService $forecastService,
        protected FinraAnomalyDetectorService $anomalyDetector,
        protected FinraCategorizerService $categorizerService,
        protected FinraChatbotService $chatbotService,
        protected FinraFinancialFreedomService $freedomService,
        protected FinraInvestmentService $investmentService,
        protected FinraMarketAnalysisService $marketAnalysisService,
        protected FinraEmailTransactionParserService $emailParserService,
        protected FinraGmailSyncService $gmailSyncService,
        protected FinraFactorInvestingService $factorService,
    ) {}

    /**
     * REST API: Get transactions with search, filter, and pagination.
     */
    public function getTransactions(Request $request): JsonResponse
    {
        $userId = $request->user()?->id;
        $query = Transaction::with('category')->latest('date')->latest('id');

        if ($userId) {
            $query->where('user_id', $userId);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('month')) {
            $target = Carbon::parse($request->month);
            $query->whereBetween('date', [
                $target->copy()->startOfMonth()->toDateString(),
                $target->copy()->endOfMonth()->toDateString(),
            ]);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if ($request->boolean('anomaly_only')) {
            $query->where('is_anomaly', true);
        }

        $transactions = $query->paginate((int) $request->input('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $transactions,
        ]);
    }

    /**
     * REST API: Store a new transaction with automatic categorization & anomaly check.
     */
    public function storeTransaction(Request $request): JsonResponse
    {
        $userId = $request->user()?->id;
        $validated = $request->validate([
            'type' => ['required', 'in:income,expense'],
            'amount' => ['required', 'numeric', 'min:1'],
            'date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:transaction_categories,id'],
            'payment_method' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['user_id'] = $userId;

        if (empty($validated['category_id'])) {
            $inferred = $this->categorizerService->inferCategory($validated['description'], $validated['type']);
            if ($inferred) {
                $validated['category_id'] = $inferred->id;
            }
        }

        $transaction = Transaction::create($validated);
        $isSpike = $this->anomalyDetector->inspectTransaction($transaction);

        return response()->json([
            'success' => true,
            'message' => 'Transaksi berhasil dicatat.',
            'is_anomaly_spike' => $isSpike,
            'data' => $transaction->load('category'),
        ], 201);
    }

    /**
     * REST API: Detail of a transaction.
     */
    public function showTransaction(Request $request, Transaction $transaction): JsonResponse
    {
        if ($transaction->user_id && $transaction->user_id !== $request->user()?->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $transaction->load('category'),
        ]);
    }

    /**
     * REST API: Update a transaction.
     */
    public function updateTransaction(Request $request, Transaction $transaction): JsonResponse
    {
        if ($transaction->user_id && $transaction->user_id !== $request->user()?->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'type' => ['required', 'in:income,expense'],
            'amount' => ['required', 'numeric', 'min:1'],
            'date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:transaction_categories,id'],
            'payment_method' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $transaction->update($validated);
        $this->anomalyDetector->inspectTransaction($transaction);

        return response()->json([
            'success' => true,
            'message' => 'Transaksi berhasil diperbarui.',
            'data' => $transaction->load('category'),
        ]);
    }

    /**
     * REST API: Delete a transaction.
     */
    public function deleteTransaction(Request $request, Transaction $transaction): JsonResponse
    {
        if ($transaction->user_id && $transaction->user_id !== $request->user()?->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $transaction->delete();

        return response()->json([
            'success' => true,
            'message' => 'Transaksi berhasil dihapus.',
        ]);
    }

    /**
     * REST API: List categories.
     */
    public function getCategories(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => TransactionCategory::orderBy('name')->get(),
        ]);
    }

    /**
     * REST API: Get monthly summary, burn rate, and health score.
     */
    public function getAnalyticsSummary(Request $request): JsonResponse
    {
        $userId = $request->user()?->id;
        $month = $request->input('month', Carbon::now()->format('Y-m'));

        $summary = $this->analyticsService->getMonthlySummary($month, $userId);
        $categories = $this->analyticsService->getCategoryExpenses($month, $userId);
        $healthScore = $this->analyticsService->calculateFinancialHealthScore($month, $userId);
        $dailyTrend = $this->analyticsService->getDailyTrend($month, $userId);

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => $summary,
                'category_breakdown' => $categories,
                'health_score' => $healthScore,
                'daily_trend' => $dailyTrend,
            ],
        ]);
    }

    /**
     * REST API: Get budgets & 50/30/20 rule recommendations.
     */
    public function getBudgets(Request $request): JsonResponse
    {
        $userId = $request->user()?->id;
        $month = $request->input('month', Carbon::now()->format('Y-m'));

        $categories = $this->analyticsService->getCategoryExpenses($month, $userId);
        $analysis = $this->budgetService->getBudgetRuleAnalysis($month, $userId);
        $recommendations = $this->budgetService->getCategoryRecommendations($month, $userId);

        return response()->json([
            'success' => true,
            'data' => [
                'period_month' => $month,
                'rule_50_30_20' => $analysis,
                'recommendations' => $recommendations,
                'category_budgets' => $categories,
            ],
        ]);
    }

    /**
     * REST API: Store or update budget.
     */
    public function storeBudget(Request $request): JsonResponse
    {
        $userId = $request->user()?->id;
        $validated = $request->validate([
            'category_id' => ['required', 'exists:transaction_categories,id'],
            'period_month' => ['required', 'string', 'regex:/^\d{4}-\d{2}$/'],
            'monthly_limit' => ['required', 'numeric', 'min:10000'],
            'alert_threshold_percent' => ['required', 'integer', 'min:50', 'max:100'],
        ]);

        $budget = Budget::updateOrCreate(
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

        return response()->json([
            'success' => true,
            'message' => 'Anggaran berhasil disimpan.',
            'data' => $budget->load('category'),
        ]);
    }

    /**
     * REST API: Apply 1-click smart budget recommendations.
     */
    public function applyBudgetRecommendations(Request $request): JsonResponse
    {
        $userId = $request->user()?->id;
        $period = $request->input('period_month', Carbon::now()->format('Y-m'));
        $count = $this->budgetService->applyRecommendations($period, $userId);

        return response()->json([
            'success' => true,
            'message' => "Berhasil menerapkan {$count} rekomendasi anggaran cerdas.",
            'period_month' => $period,
        ]);
    }

    /**
     * REST API: Forecast & Runway projection.
     */
    public function getForecast(Request $request): JsonResponse
    {
        $userId = $request->user()?->id;
        $months = (int) $request->input('months', 6);
        $adjustment = (float) $request->input('expense_adjustment', 0.0);

        $forecast = $this->forecastService->getProjections($months, $adjustment, $userId);

        return response()->json([
            'success' => true,
            'data' => $forecast,
        ]);
    }

    /**
     * REST API: Financial goals.
     */
    public function getGoals(Request $request): JsonResponse
    {
        $userId = $request->user()?->id;
        $query = FinancialGoal::latest();
        if ($userId) {
            $query->where('user_id', $userId);
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    /**
     * REST API: Store goal.
     */
    public function storeGoal(Request $request): JsonResponse
    {
        $userId = $request->user()?->id;
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string'],
            'target_amount' => ['required', 'numeric', 'min:10000'],
            'current_amount' => ['nullable', 'numeric', 'min:0'],
            'target_date' => ['nullable', 'date'],
            'color' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['user_id'] = $userId;
        $validated['current_amount'] = $validated['current_amount'] ?? 0;
        $validated['is_completed'] = $validated['current_amount'] >= $validated['target_amount'];

        $goal = FinancialGoal::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Target finansial berhasil dibuat.',
            'data' => $goal,
        ], 201);
    }

    /**
     * REST API: Add funds to goal.
     */
    public function addFundsToGoal(Request $request, FinancialGoal $goal): JsonResponse
    {
        $userId = $request->user()?->id;
        if ($goal->user_id && $goal->user_id !== $userId) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1000'],
            'record_as_transaction' => ['nullable', 'boolean'],
        ]);

        $newAmount = (float) $goal->current_amount + (float) $validated['amount'];
        $isCompleted = $newAmount >= (float) $goal->target_amount;

        $goal->update([
            'current_amount' => $newAmount,
            'is_completed' => $isCompleted,
        ]);

        if ($request->boolean('record_as_transaction')) {
            $cat = TransactionCategory::where('slug', 'investasi-tabungan')->first();
            Transaction::create([
                'user_id' => $userId,
                'category_id' => $cat?->id,
                'type' => 'expense',
                'amount' => $validated['amount'],
                'date' => Carbon::now()->toDateString(),
                'description' => "Alokasi Tabungan: {$goal->name}",
                'payment_method' => 'bank_transfer',
                'notes' => "Setoran langsung ke target finansial #{$goal->id}",
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Dana berhasil ditambahkan ke target.',
            'data' => $goal,
        ]);
    }

    /**
     * REST API: Chat with FINRA AI.
     */
    public function chat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'session_id' => ['nullable', 'string'],
        ]);

        $user = $request->user();
        $sessionId = $validated['session_id'] ?? ($user?->id ? 'user_'.$user->id : 'api_guest');
        $reply = $this->chatbotService->reply($validated['message'], (string) $sessionId, $user);

        return response()->json([
            'success' => true,
            'data' => $reply,
        ]);
    }

    /**
     * REST API: Get financial alerts.
     */
    public function getAlerts(Request $request): JsonResponse
    {
        $userId = $request->user()?->id;
        $query = FinancialAlert::latest()->take(20);
        if ($userId) {
            $query->where('user_id', $userId);
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    /**
     * REST API: Get Financial Freedom (FIRE) metrics & simulation.
     */
    public function getFinancialFreedom(Request $request): JsonResponse
    {
        $userId = $request->user()?->id;
        $metrics = $this->freedomService->calculateFireMetrics(
            customMonthlyExpense: $request->filled('expense') ? (float) $request->expense : null,
            customMonthlyInvestment: $request->filled('investment') ? (float) $request->investment : null,
            customCurrentNetWorth: $request->filled('net_worth') ? (float) $request->net_worth : null,
            swrRate: $request->filled('swr') ? ((float) $request->swr / 100) : 0.04,
            expectedReturnRate: $request->filled('return_rate') ? ((float) $request->return_rate / 100) : 0.10,
            inflationRate: $request->filled('inflation') ? ((float) $request->inflation / 100) : 0.035,
            currentAge: (int) ($request->current_age ?? 25),
            targetRetirementAge: (int) ($request->retirement_age ?? 40),
            user: $userId
        );

        return response()->json([
            'success' => true,
            'data' => $metrics,
        ]);
    }

    /**
     * REST API: Get smart AI investment recommendations & compound interest simulation.
     */
    public function getInvestments(Request $request): JsonResponse
    {
        $profile = $request->query('profile', 'moderat');
        $plan = $this->investmentService->generatePersonalizedPlan($profile);
        $factorEvaluation = $this->factorService->evaluateUserFactorProfile(
            $request->user(),
            $request->filled('archetype') ? ['preference' => $request->archetype] : []
        );

        return response()->json([
            'success' => true,
            'data' => [
                'traditional_plan' => $plan,
                'fama_french_factor_plan' => $factorEvaluation,
            ],
        ]);
    }

    /**
     * REST API: Get Fama-French Five-Factor analysis & archetypes.
     */
    public function getFactorInvesting(Request $request): JsonResponse
    {
        $evaluation = $this->factorService->evaluateUserFactorProfile(
            $request->user(),
            $request->all()
        );

        return response()->json([
            'success' => true,
            'data' => $evaluation,
        ]);
    }

    /**
     * REST API: Save user Fama-French Factor Profile.
     */
    public function saveFactorProfile(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'archetype_key' => ['required', 'string'],
            'horizon' => ['nullable', 'integer', 'min:1', 'max:30'],
            'risk_score' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $user = $request->user();
        $saved = null;
        if ($user) {
            $saved = $this->factorService->saveUserProfile($user, $validated['archetype_key'], $validated);
        }

        $evaluation = $this->factorService->evaluateUserFactorProfile($user, [
            'preference' => $validated['archetype_key'],
            'horizon' => $validated['horizon'] ?? 5,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Profil Smart Beta Fama-French berhasil disimpan.',
            'data' => [
                'profile' => $saved,
                'evaluation' => $evaluation,
            ],
        ]);
    }

    /**
     * REST API: Get live market analysis, sentiment score, and destination matrix.
     */
    public function getMarketAnalysis(Request $request): JsonResponse
    {
        $forceRefresh = $request->boolean('refresh');
        $analysis = $this->marketAnalysisService->analyzeMarket($forceRefresh);

        return response()->json([
            'success' => true,
            'data' => $analysis,
        ]);
    }

    /**
     * REST API: Get real-time market quotes (IHSG, bluechips, forex, gold, crypto).
     */
    public function getMarketQuotes(Request $request): JsonResponse
    {
        $forceRefresh = $request->boolean('refresh');
        $analysis = $this->marketAnalysisService->analyzeMarket($forceRefresh);

        return response()->json([
            'success' => true,
            'data' => $analysis['market_data'] ?? [],
        ]);
    }

    /**
     * REST API: Parse email receipt or text into structured transaction.
     */
    public function parseEmail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'min:5'],
            'subject' => ['nullable', 'string'],
            'sender' => ['nullable', 'string'],
        ]);

        $result = $this->emailParserService->parse(
            $validated['content'],
            $validated['subject'] ?? null,
            $validated['sender'] ?? null
        );

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }

    /**
     * REST API: Import parsed transaction directly.
     */
    public function importEmailTransaction(Request $request): JsonResponse
    {
        $userId = $request->user()?->id;
        $validated = $request->validate([
            'category_id' => ['required', 'exists:transaction_categories,id'],
            'type' => ['required', 'in:income,expense'],
            'amount' => ['required', 'numeric', 'min:1'],
            'date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'payment_method' => ['required', 'string'],
            'reference_id' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', 'string', 'in:email_paste,gmail_sync'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $transaction = Transaction::create([
            'user_id' => $userId,
            'category_id' => $validated['category_id'],
            'type' => $validated['type'],
            'amount' => $validated['amount'],
            'date' => $validated['date'],
            'description' => $validated['description'],
            'payment_method' => $validated['payment_method'],
            'source' => $validated['source'] ?? 'email_paste',
            'email_reference_id' => $validated['reference_id'] ?? null,
            'notes' => $validated['notes'] ?? 'Diimpor via REST API Email Parser',
        ]);

        $this->anomalyDetector->inspectTransaction($transaction);

        return response()->json([
            'success' => true,
            'message' => 'Transaksi berhasil diimpor.',
            'data' => $transaction->load('category'),
        ], 201);
    }

    /**
     * REST API: Synchronize transactions from connected Gmail account.
     */
    public function syncGmail(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $result = $this->gmailSyncService->syncUserGmail($user);

        return response()->json($result);
    }
}
