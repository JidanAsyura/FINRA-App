<?php

namespace App\Http\Controllers;

use App\Models\RecurringIncome;
use App\Models\TransactionCategory;
use App\Services\FinraRecurringIncomeService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RecurringIncomeController extends Controller
{
    public function __construct(
        protected FinraRecurringIncomeService $recurringService,
    ) {}

    /**
     * Display a listing of recurring incomes and process due items.
     */
    public function index(): View
    {
        $userId = Auth::id();

        // Process any due recurring transactions first
        $this->recurringService->processDueIncomes($userId);

        $recurringIncomes = RecurringIncome::where('user_id', $userId)
            ->with('category')
            ->orderBy('is_active', 'desc')
            ->orderBy('next_run_date', 'asc')
            ->get();

        $categories = TransactionCategory::where('type', 'income')->get();

        $totalMonthlyEstimated = $recurringIncomes->where('is_active', true)->sum(function ($item) {
            if ($item->frequency === 'daily') {
                return $item->amount * 30;
            }
            if ($item->frequency === 'weekly') {
                return $item->amount * 4.33;
            }

            return $item->amount;
        });

        return view('recurring-incomes.index', compact('recurringIncomes', 'categories', 'totalMonthlyEstimated'));
    }

    /**
     * Store a newly created recurring income in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1',
            'category_id' => 'nullable|exists:transaction_categories,id',
            'frequency' => 'required|in:daily,weekly,monthly',
            'day_of_month' => 'nullable|integer|between:1,31',
            'day_of_week' => 'nullable|integer|between:0,6',
            'payment_method' => 'required|string|max:50',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'notes' => 'nullable|string|max:500',
        ]);

        $validated['user_id'] = Auth::id();
        $validated['is_active'] = true;

        $startDate = Carbon::parse($validated['start_date']);

        $recurring = new RecurringIncome($validated);
        $recurring->next_run_date = $this->recurringService->computeInitialRunDate($recurring, $startDate)->toDateString();
        $recurring->save();

        // Immediately evaluate if today is already on or past the first execution date
        $result = $this->recurringService->processDueIncomes(Auth::id());

        $message = "Jadwal pemasukan otomatis '{$recurring->name}' berhasil disimpan.";
        if ($result['processed_count'] > 0) {
            $message .= " Dan {$result['processed_count']} transaksi untuk hari ini telah langsung dicatat!";
        }

        return redirect()->route('recurring-incomes.index')->with('success', $message);
    }

    /**
     * Update the specified recurring income in storage.
     */
    public function update(Request $request, RecurringIncome $recurringIncome): RedirectResponse
    {
        if ($recurringIncome->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1',
            'category_id' => 'nullable|exists:transaction_categories,id',
            'frequency' => 'required|in:daily,weekly,monthly',
            'day_of_month' => 'nullable|integer|between:1,31',
            'day_of_week' => 'nullable|integer|between:0,6',
            'payment_method' => 'required|string|max:50',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_active' => 'nullable|boolean',
            'notes' => 'nullable|string|max:500',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $recurringIncome->fill($validated);

        if ($recurringIncome->isDirty(['frequency', 'day_of_month', 'day_of_week', 'start_date'])) {
            $refDate = $recurringIncome->last_run_date ? Carbon::parse($recurringIncome->last_run_date)->addDay() : Carbon::parse($recurringIncome->start_date);
            $recurringIncome->next_run_date = $this->recurringService->computeInitialRunDate($recurringIncome, $refDate)->toDateString();
        }

        $recurringIncome->save();

        $this->recurringService->processDueIncomes(Auth::id());

        return redirect()->route('recurring-incomes.index')->with('success', 'Jadwal pemasukan otomatis berhasil diperbarui.');
    }

    /**
     * Toggle active status.
     */
    public function toggle(RecurringIncome $recurringIncome): RedirectResponse
    {
        if ($recurringIncome->user_id !== Auth::id()) {
            abort(403);
        }

        $recurringIncome->is_active = ! $recurringIncome->is_active;
        $recurringIncome->save();

        if ($recurringIncome->is_active) {
            $this->recurringService->processDueIncomes(Auth::id());
        }

        return redirect()->route('recurring-incomes.index')->with('success', 'Status jadwal berhasil diubah.');
    }

    /**
     * Trigger manual sync now.
     */
    public function runNow(RecurringIncome $recurringIncome): RedirectResponse
    {
        if ($recurringIncome->user_id !== Auth::id()) {
            abort(403);
        }

        $txs = $this->recurringService->generatePendingTransactions($recurringIncome, Carbon::today());

        if (count($txs) > 0) {
            return redirect()->route('recurring-incomes.index')->with('success', count($txs).' pemasukan otomatis berhasil dicatat ke mutasi transaksi.');
        }

        return redirect()->route('recurring-incomes.index')->with('info', 'Tidak ada pemasukan tertunda untuk hari ini. Jadwal berikutnya: '.($recurringIncome->next_run_date ? Carbon::parse($recurringIncome->next_run_date)->format('d M Y') : '-'));
    }

    /**
     * Remove the specified recurring income from storage.
     */
    public function destroy(int|string|RecurringIncome $recurringIncome): RedirectResponse
    {
        $model = $recurringIncome instanceof RecurringIncome
            ? $recurringIncome
            : RecurringIncome::findOrFail($recurringIncome);

        if ($model->user_id !== Auth::id()) {
            abort(403);
        }

        $model->delete();

        return redirect()->route('recurring-incomes.index')->with('success', 'Jadwal pemasukan otomatis telah dihapus.');
    }
}
