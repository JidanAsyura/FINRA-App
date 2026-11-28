<?php

namespace App\Services;

namespace App\Http\Controllers;

use App\Models\FinancialGoal;
use App\Services\FinraFinancialFreedomService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancialFreedomController extends Controller
{
    public function __construct(
        protected FinraFinancialFreedomService $freedomService
    ) {}

    /**
     * Display the Financial Freedom (FIRE) dashboard & simulator.
     */
    public function index(Request $request): View
    {
        $metrics = $this->freedomService->calculateFireMetrics(
            customMonthlyExpense: $request->filled('expense') ? (float) $request->expense : null,
            customMonthlyInvestment: $request->filled('investment') ? (float) $request->investment : null,
            customCurrentNetWorth: $request->filled('net_worth') ? (float) $request->net_worth : null,
            swrRate: $request->filled('swr') ? ((float) $request->swr / 100) : 0.04,
            expectedReturnRate: $request->filled('return_rate') ? ((float) $request->return_rate / 100) : 0.10,
            inflationRate: $request->filled('inflation') ? ((float) $request->inflation / 100) : 0.035,
            currentAge: (int) ($request->current_age ?? 25),
            targetRetirementAge: (int) ($request->retirement_age ?? 40),
        );

        return view('financial-freedom.index', compact('metrics'));
    }

    /**
     * AJAX endpoint for live dynamic recalculation in simulator.
     */
    public function calculate(Request $request): JsonResponse
    {
        $metrics = $this->freedomService->calculateFireMetrics(
            customMonthlyExpense: (float) $request->input('monthly_expense', 5000000),
            customMonthlyInvestment: (float) $request->input('monthly_investment', 1500000),
            customCurrentNetWorth: (float) $request->input('current_net_worth', 0),
            swrRate: ((float) $request->input('swr_rate', 4)) / 100,
            expectedReturnRate: ((float) $request->input('expected_return', 10)) / 100,
            inflationRate: ((float) $request->input('inflation_rate', 3.5)) / 100,
            currentAge: (int) $request->input('current_age', 25),
            targetRetirementAge: (int) $request->input('retirement_age', 40),
        );

        return response()->json([
            'status' => 'success',
            'data' => $metrics,
        ]);
    }

    /**
     * Save the calculated FIRE target as a Financial Goal.
     */
    public function saveGoal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_amount' => ['required', 'numeric', 'min:1000000'],
            'current_amount' => ['required', 'numeric', 'min:0'],
            'target_years' => ['nullable', 'numeric'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $years = (int) ($validated['target_years'] ?? 15);
        $targetDate = now()->addYears($years)->endOfYear();

        $userId = $request->user()?->id;

        FinancialGoal::updateOrCreate(
            [
                'user_id' => $userId,
                'category' => 'financial_freedom',
            ],
            [
                'name' => 'Target Financial Freedom (FIRE)',
                'target_amount' => $validated['target_amount'],
                'current_amount' => $validated['current_amount'],
                'target_date' => $targetDate,
                'color' => '#10b981',
                'icon' => 'fa-solid fa-umbrella-beach',
                'notes' => $validated['notes'] ?? 'Target kebebasan finansial berdasarkan aturan 25x pengeluaran tahunan.',
            ]
        );

        return redirect()->route('financial-freedom.index')
            ->with('success', 'Target Financial Freedom berhasil disimpan dan disinkronkan ke daftar Goals Anda!');
    }
}
