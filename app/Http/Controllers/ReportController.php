<?php

namespace App\Http\Controllers;

use App\Models\FinancialGoal;
use App\Models\Transaction;
use App\Services\FinraAnalyticsService;
use App\Services\FinraBudgetRecommendationService;
use App\Services\FinraFactorInvestingService;
use App\Services\FinraForecastService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        protected FinraAnalyticsService $analyticsService,
        protected FinraBudgetRecommendationService $budgetService,
    ) {}

    /**
     * Display periodic financial reports with rich visualizations.
     */
    public function index(Request $request): View
    {
        $userId = Auth::id();
        $periodType = $request->input('period_type', 'monthly'); // 'monthly' or 'annual'
        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));
        $selectedYear = (int) $request->input('year', Carbon::now()->year);

        // Fetch annual analytics
        $annualData = $this->analyticsService->getAnnualAnalytics($selectedYear, $userId);

        $summary = $this->analyticsService->getMonthlySummary($selectedMonth, $userId);
        $categories = $this->analyticsService->getCategoryExpenses($selectedMonth, $userId);
        $dailyTrend = $this->analyticsService->getDailyTrend($selectedMonth, $userId);
        $budgetRuleAnalysis = $this->budgetService->getBudgetRuleAnalysis($selectedMonth, $userId);
        $healthScore = $this->analyticsService->calculateFinancialHealthScore($selectedMonth, $userId);

        $start = Carbon::parse($selectedMonth)->startOfMonth()->toDateString();
        $end = Carbon::parse($selectedMonth)->endOfMonth()->toDateString();

        $topExpensesQuery = Transaction::with('category')
            ->where('type', 'expense')
            ->whereBetween('date', [$start, $end])
            ->orderByDesc('amount')
            ->take(10);
        if ($userId) {
            $topExpensesQuery->where('user_id', $userId);
        }
        $topExpenses = $topExpensesQuery->get();

        $goalsQuery = FinancialGoal::query();
        if ($userId) {
            $goalsQuery->where('user_id', $userId);
        }
        $goals = $goalsQuery->get();

        return view('reports.index', compact(
            'periodType',
            'selectedMonth',
            'selectedYear',
            'annualData',
            'summary',
            'categories',
            'dailyTrend',
            'budgetRuleAnalysis',
            'healthScore',
            'topExpenses',
            'goals',
        ));
    }

    /**
     * Render the formal Executive Monthly Financial Statement (Audit & Review Report).
     */
    public function statement(
        Request $request,
        FinraForecastService $forecastService,
        FinraFactorInvestingService $factorService
    ): View {
        $user = $request->user();
        $userId = $user ? $user->id : Auth::id();
        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));
        $targetCarbon = Carbon::parse($selectedMonth);

        $summary = $this->analyticsService->getMonthlySummary($selectedMonth, $userId);
        $categories = $this->analyticsService->getCategoryExpenses($selectedMonth, $userId);
        $budgetRuleAnalysis = $this->budgetService->getBudgetRuleAnalysis($selectedMonth, $userId);
        $healthScore = $this->analyticsService->calculateFinancialHealthScore($selectedMonth, $userId);
        $forecast = $forecastService->getProjections(3, 0.0, $userId);
        $factorProfile = $factorService->evaluateUserFactorProfile($user);

        $start = $targetCarbon->copy()->startOfMonth()->toDateString();
        $end = $targetCarbon->copy()->endOfMonth()->toDateString();

        // Income breakdown by category/source
        $incomes = Transaction::with('category')
            ->where('type', 'income')
            ->whereBetween('date', [$start, $end])
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->orderBy('date', 'desc')
            ->get();

        // All expenses or top expenses
        $expenses = Transaction::with('category')
            ->where('type', 'expense')
            ->whereBetween('date', [$start, $end])
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->orderBy('date', 'desc')
            ->get();

        // Anomaly / Flagged Transactions
        $anomalies = $expenses->where('is_anomaly', true);

        // Goals snapshot
        $goals = FinancialGoal::when($userId, fn ($q) => $q->where('user_id', $userId))->get();

        // Ledger Accounts Calculation (Rekap Keuangan Bulanan)
        $accountConfig = [
            'cash' => [
                'code' => '1100-00-020',
                'name' => 'Kas Operasional (Tunai / Cash)',
            ],
            'bank_transfer' => [
                'code' => '1200-00-010',
                'name' => 'Bank & Mutasi Rekening (Transfer)',
            ],
            'e_wallet' => [
                'code' => '1200-00-025',
                'name' => 'Kas Digital / E-Wallet & QRIS',
            ],
        ];

        // All transactions in chronological order for mutation ledger
        $monthTransactions = Transaction::with('category')
            ->whereBetween('date', [$start, $end])
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->orderBy('date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $ledgerAccounts = [];
        foreach ($accountConfig as $accKey => $cfg) {
            // Real cumulative opening balance strictly from user transactions before this month
            $prevIncome = (float) Transaction::where('date', '<', $start)
                ->where('payment_method', $accKey)
                ->where('type', 'income')
                ->when($userId, fn ($q) => $q->where('user_id', $userId))
                ->sum('amount');

            $prevExpense = (float) Transaction::where('date', '<', $start)
                ->where('payment_method', $accKey)
                ->where('type', 'expense')
                ->when($userId, fn ($q) => $q->where('user_id', $userId))
                ->sum('amount');

            $openingBalance = $prevIncome - $prevExpense;
            $runningBalance = $openingBalance;
            $totalDebet = 0.0;
            $totalKredit = 0.0;
            $accountEntries = [];

            $txs = $monthTransactions->filter(function ($t) use ($accKey) {
                return ($t->payment_method ?: 'cash') === $accKey;
            });

            foreach ($txs as $t) {
                $debet = $t->type === 'income' ? (float) $t->amount : 0.0;
                $kredit = $t->type === 'expense' ? (float) $t->amount : 0.0;
                $runningBalance += ($debet - $kredit);
                $totalDebet += $debet;
                $totalKredit += $kredit;

                // Formulate reference & type code like standard Indonesian accounting
                $tpCode = $t->type === 'income' ? 'CR' : 'CD';
                $refNo = $t->email_reference_id
                    ? substr($t->email_reference_id, 0, 10)
                    : ($t->type === 'income' ? 'CR'.str_pad($t->id, 6, '0', STR_PAD_LEFT) : 'CD'.str_pad($t->id, 6, '0', STR_PAD_LEFT));

                $accountEntries[] = [
                    'date' => Carbon::parse($t->date)->format('n/j/Y'),
                    'tp' => $tpCode,
                    'ref' => $refNo,
                    'description' => $t->description ?: ($t->category?->name ?? 'Mutasi Umum'),
                    'debet' => $debet,
                    'kredit' => $kredit,
                    'saldo' => $runningBalance,
                    'is_anomaly' => $t->is_anomaly,
                ];
            }

            // Only display accounts that have transactions in this month or an active non-zero balance
            if (count($accountEntries) > 0 || abs($openingBalance) > 0) {
                $ledgerAccounts[$accKey] = [
                    'code' => $cfg['code'],
                    'name' => $cfg['name'],
                    'opening_balance' => $openingBalance,
                    'ending_balance' => $runningBalance,
                    'total_debet' => $totalDebet,
                    'total_kredit' => $totalKredit,
                    'mutasi_net' => $totalDebet - $totalKredit,
                    'entries' => $accountEntries,
                ];
            }
        }

        // Generate formal verification hash for audit integrity
        $auditHash = strtoupper(substr(hash('sha256', ($user?->email ?? 'guest').$selectedMonth.$summary['income'].$summary['expense']), 0, 16));

        return view('reports.statement', compact(
            'selectedMonth',
            'summary',
            'categories',
            'budgetRuleAnalysis',
            'healthScore',
            'forecast',
            'factorProfile',
            'incomes',
            'expenses',
            'anomalies',
            'goals',
            'ledgerAccounts',
            'user',
            'auditHash',
            'targetCarbon'
        ));
    }
}
