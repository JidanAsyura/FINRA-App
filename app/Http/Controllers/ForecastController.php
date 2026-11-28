<?php

namespace App\Http\Controllers;

use App\Services\FinraForecastService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ForecastController extends Controller
{
    public function __construct(
        protected FinraForecastService $forecastService,
    ) {}

    /**
     * Display financial forecast and projections.
     */
    public function index(Request $request): View
    {
        $monthsAhead = (int) $request->input('months', 6);
        $expenseAdjustment = (float) $request->input('expense_adjustment', 0.0);

        $forecast = $this->forecastService->getProjections($monthsAhead, $expenseAdjustment);

        return view('forecast.index', compact('forecast', 'monthsAhead', 'expenseAdjustment'));
    }
}
