<?php

namespace App\Http\Controllers;

use App\Services\FinraFactorInvestingService;
use App\Services\FinraInvestmentService;
use App\Services\FinraMarketAnalysisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvestmentController extends Controller
{
    public function __construct(
        protected FinraInvestmentService $investmentService,
        protected FinraMarketAnalysisService $marketAnalysisService,
        protected FinraFactorInvestingService $factorService,
    ) {}

    /**
     * Display the investment recommendations & live market analysis dashboard.
     */
    public function index(Request $request): View
    {
        $selectedProfile = $request->query('profile', 'moderat');
        $forceRefresh = $request->boolean('refresh');
        $user = $request->user();

        $plan = $this->investmentService->generatePersonalizedPlan($selectedProfile);
        $marketAnalysis = $this->marketAnalysisService->analyzeMarket($forceRefresh);

        $selectedArchetype = $request->query('archetype');
        $factorEvaluation = $this->factorService->evaluateUserFactorProfile(
            $user,
            $selectedArchetype ? ['archetype_key' => $selectedArchetype, 'preference' => $selectedArchetype] : []
        );

        if ($selectedArchetype && $user && isset($factorEvaluation['archetype'])) {
            $this->factorService->saveUserProfile($user, $selectedArchetype, ['archetype_key' => $selectedArchetype]);
        }

        $specificPicks = $this->marketAnalysisService->generateSpecificPickRecommendations(
            $marketAnalysis['market_data'],
            $selectedProfile
        );

        return view('investments.index', compact('plan', 'marketAnalysis', 'factorEvaluation', 'specificPicks'));

    }

    /**
     * AJAX endpoint to save or evaluate user Fama-French Factor Profile.
     */
    public function saveFactorProfile(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'archetype_key' => ['required', 'string'],
            'horizon' => ['nullable', 'integer', 'min:1', 'max:30'],
            'risk_score' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $user = $request->user();
        if ($user) {
            $this->factorService->saveUserProfile($user, $validated['archetype_key'], $validated);
        }

        $evaluation = $this->factorService->evaluateUserFactorProfile(
            $user,
            ['preference' => $validated['archetype_key'], 'horizon' => $validated['horizon'] ?? 5]
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Profil Smart Beta Fama-French berhasil diperbarui!',
            'data' => $evaluation,
        ]);
    }

    /**
     * AJAX endpoint to force refresh real-time market data.
     */
    public function refreshMarket(Request $request): JsonResponse|RedirectResponse
    {
        $data = $this->marketAnalysisService->analyzeMarket(forceRefresh: true);

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Data pasar berhasil diperbarui secara real-time!',
                'data' => $data,
            ]);
        }

        return redirect()->route('investments.index')
            ->with('success', 'Data pasar & analisis AI berhasil diperbarui secara real-time!');
    }

    /**
     * AJAX endpoint for interactive compound interest simulation.
     */
    public function simulate(Request $request): JsonResponse
    {
        $initial = (float) $request->input('initial_amount', 10000000);
        $monthly = (float) $request->input('monthly_contribution', 2000000);
        $rate = (float) $request->input('annual_rate', 10.0);
        $years = (int) $request->input('years', 10);

        $result = $this->investmentService->calculateCompoundInterest(
            initialAmount: $initial,
            monthlyContribution: $monthly,
            annualRatePercent: $rate,
            years: $years
        );

        return response()->json([
            'status' => 'success',
            'data' => $result,
        ]);
    }
}
