<?php

use App\Http\Controllers\Api\ApiAuthController;
use App\Http\Controllers\Api\ApiFinraController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| FINRA REST API Routes (v1)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // Public Authentication Endpoints
    Route::prefix('auth')->group(function () {
        Route::post('/register', [ApiAuthController::class, 'register'])->middleware('throttle:register');
        Route::post('/login', [ApiAuthController::class, 'login'])->middleware('throttle:login');
        Route::post('/google', [ApiAuthController::class, 'googleLogin'])->middleware('throttle:login');
    });

    // Protected FINRA REST API Endpoints (Requires Sanctum Bearer Token)
    Route::middleware('auth:sanctum')->group(function () {

        // User Profile & Logout
        Route::get('/auth/user', [ApiAuthController::class, 'user']);
        Route::post('/auth/logout', [ApiAuthController::class, 'logout']);

        // Transactions REST API
        Route::get('/transactions', [ApiFinraController::class, 'getTransactions']);
        Route::post('/transactions', [ApiFinraController::class, 'storeTransaction']);
        Route::get('/transactions/{transaction}', [ApiFinraController::class, 'showTransaction']);
        Route::put('/transactions/{transaction}', [ApiFinraController::class, 'updateTransaction']);
        Route::delete('/transactions/{transaction}', [ApiFinraController::class, 'deleteTransaction']);
        Route::get('/categories', [ApiFinraController::class, 'getCategories']);

        // Analytics & Reports
        Route::get('/analytics/summary', [ApiFinraController::class, 'getAnalyticsSummary']);

        // Smart Budgets & 50/30/20 Rule
        Route::get('/budgets', [ApiFinraController::class, 'getBudgets']);
        Route::post('/budgets', [ApiFinraController::class, 'storeBudget']);
        Route::post('/budgets/apply-recommendations', [ApiFinraController::class, 'applyBudgetRecommendations']);

        // Forecast & Projections
        Route::get('/forecast', [ApiFinraController::class, 'getForecast']);

        // Financial Goals Tracking
        Route::get('/goals', [ApiFinraController::class, 'getGoals']);
        Route::post('/goals', [ApiFinraController::class, 'storeGoal']);
        Route::post('/goals/{goal}/add-funds', [ApiFinraController::class, 'addFundsToGoal']);

        // Conversational AI Chatbot
        Route::post('/chat', [ApiFinraController::class, 'chat']);

        // Anomaly Alerts
        Route::get('/alerts', [ApiFinraController::class, 'getAlerts']);

        // Financial Freedom (FIRE) REST API
        Route::get('/financial-freedom', [ApiFinraController::class, 'getFinancialFreedom']);

        // Smart Investment Recommendations REST API
        Route::get('/investments', [ApiFinraController::class, 'getInvestments']);
        Route::get('/investments/factor-investing', [ApiFinraController::class, 'getFactorInvesting']);
        Route::post('/investments/factor-profile', [ApiFinraController::class, 'saveFactorProfile']);

        // Real-Time Market Data & AI Analysis REST API
        Route::get('/market/analysis', [ApiFinraController::class, 'getMarketAnalysis']);
        Route::get('/market/quotes', [ApiFinraController::class, 'getMarketQuotes']);

        // Smart Email & Receipt Transaction REST API
        Route::post('/transactions/parse-email', [ApiFinraController::class, 'parseEmail']);
        Route::post('/transactions/import-email', [ApiFinraController::class, 'importEmailTransaction']);
        Route::post('/gmail/sync', [ApiFinraController::class, 'syncGmail']);
    });
});
