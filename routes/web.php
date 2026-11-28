<?php

use App\Http\Controllers\AlertController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmailTransactionImportController;
use App\Http\Controllers\FinancialFreedomController;
use App\Http\Controllers\FinancialGoalController;
use App\Http\Controllers\ForecastController;
use App\Http\Controllers\InvestmentController;
use App\Http\Controllers\RecurringIncomeController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authentication Routes (Web & Google OAuth)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');

    // Google OAuth login start
    Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
});

// Google OAuth Callback (Accessible for both guests and authenticated users connecting Gmail)
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');

Route::middleware('auth')->group(function () {
    // Google Gmail Scope Connection
    Route::get('/auth/google/gmail', [AuthController::class, 'connectGmail'])->name('auth.google.gmail');
    Route::get('/auth/google/gmail/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.gmail.callback');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

/*
|--------------------------------------------------------------------------
| Protected FINRA Web Application Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    // Main Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Transactions (Recording, Categorization & Analysis)
    Route::prefix('transactions')->name('transactions.')->group(function () {
        Route::get('/', [TransactionController::class, 'index'])->name('index');
        Route::post('/', [TransactionController::class, 'store'])->name('store');
        Route::put('/{transaction}', [TransactionController::class, 'update'])->name('update');
        Route::delete('/{transaction}', [TransactionController::class, 'destroy'])->name('destroy');

        // Smart Email & Receipt Transaction Import
        Route::get('/email-import', [EmailTransactionImportController::class, 'index'])->name('email-import');
        Route::post('/email-import/parse', [EmailTransactionImportController::class, 'parse'])->name('email-import.parse');
        Route::post('/email-import/store', [EmailTransactionImportController::class, 'store'])->name('email-import.store');
        Route::post('/email-import/sync-gmail', [EmailTransactionImportController::class, 'syncGmail'])->name('email-import.sync-gmail');
        Route::post('/scan-receipt', [TransactionController::class, 'scanReceipt'])->name('scan-receipt');
    });
    Route::get('/api/suggest-category', [TransactionController::class, 'suggestCategory'])->name('transactions.suggest-category');

    // Recurring / Scheduled Automated Incomes
    Route::prefix('recurring-incomes')->name('recurring-incomes.')->group(function () {
        Route::get('/', [RecurringIncomeController::class, 'index'])->name('index');
        Route::post('/', [RecurringIncomeController::class, 'store'])->name('store');
        Route::put('/{recurringIncome}', [RecurringIncomeController::class, 'update'])->name('update');
        Route::post('/{recurringIncome}/toggle', [RecurringIncomeController::class, 'toggle'])->name('toggle');
        Route::post('/{recurringIncome}/run-now', [RecurringIncomeController::class, 'runNow'])->name('run-now');
        Route::delete('/{recurringIncome}', [RecurringIncomeController::class, 'destroy'])->name('destroy');
        Route::get('/{recurringIncome}/delete', [RecurringIncomeController::class, 'destroy'])->name('destroy.get');
    });

    // Smart Budgeting & Recommendations
    Route::prefix('budgets')->name('budgets.')->group(function () {
        Route::get('/', [BudgetController::class, 'index'])->name('index');
        Route::post('/', [BudgetController::class, 'store'])->name('store');
        Route::post('/apply-recommendations', [BudgetController::class, 'applyRecommendations'])->name('apply-recommendations');
    });

    // Financial Forecast & Projections
    Route::get('/forecast', [ForecastController::class, 'index'])->name('forecast.index');

    // Target Financial Freedom (FIRE - Financial Independence Retire Early)
    Route::prefix('financial-freedom')->name('financial-freedom.')->group(function () {
        Route::get('/', [FinancialFreedomController::class, 'index'])->name('index');
        Route::post('/calculate', [FinancialFreedomController::class, 'calculate'])->name('calculate');
        Route::post('/save', [FinancialFreedomController::class, 'saveGoal'])->name('save');
    });

    // Smart AI Investment Recommendations & Portfolio Strategy
    Route::prefix('investments')->name('investments.')->group(function () {
        Route::get('/', [InvestmentController::class, 'index'])->name('index');
        Route::post('/refresh-market', [InvestmentController::class, 'refreshMarket'])->name('refresh-market');
        Route::post('/simulate', [InvestmentController::class, 'simulate'])->name('simulate');
        Route::post('/save-factor-profile', [InvestmentController::class, 'saveFactorProfile'])->name('save-factor-profile');
    });

    // Financial Goals Tracking
    Route::prefix('goals')->name('goals.')->group(function () {
        Route::get('/', [FinancialGoalController::class, 'index'])->name('index');
        Route::post('/', [FinancialGoalController::class, 'store'])->name('store');
        Route::put('/{goal}', [FinancialGoalController::class, 'update'])->name('update');
        Route::post('/{goal}/add-funds', [FinancialGoalController::class, 'addFunds'])->name('add-funds');
        Route::delete('/{goal}', [FinancialGoalController::class, 'destroy'])->name('destroy');
    });

    // Automated Reports & Visualizations
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/statement', [ReportController::class, 'statement'])->name('reports.statement');

    // Interactive Financial Q&A Chatbot
    Route::prefix('chatbot')->name('chatbot.')->group(function () {
        Route::get('/', [ChatbotController::class, 'index'])->name('index');
        Route::post('/clear', [ChatbotController::class, 'clear'])->name('clear');
    });
    Route::post('/api/chat/send', [ChatbotController::class, 'sendMessage'])->name('chatbot.send');

    // Anomaly & Financial Alerts
    Route::prefix('alerts')->name('alerts.')->group(function () {
        Route::get('/', [AlertController::class, 'index'])->name('index');
        Route::post('/read-all', [AlertController::class, 'markAllAsRead'])->name('read-all');
        Route::get('/{alert}/read', [AlertController::class, 'markAsRead'])->name('read');
    });
});
