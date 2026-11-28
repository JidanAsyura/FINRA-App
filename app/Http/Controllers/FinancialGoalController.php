<?php

namespace App\Http\Controllers;

use App\Models\FinancialGoal;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FinancialGoalController extends Controller
{
    /**
     * Display a listing of financial goals.
     */
    public function index(): View
    {
        $userId = Auth::id();
        $query = FinancialGoal::latest();
        if ($userId) {
            $query->where('user_id', $userId);
        }
        $goals = $query->get();

        $totalTarget = (float) $goals->sum('target_amount');
        $totalSaved = (float) $goals->sum('current_amount');
        $overallProgress = $totalTarget > 0 ? round(($totalSaved / $totalTarget) * 100, 1) : 0;
        $completedCount = $goals->where('is_completed', true)->count();

        return view('goals.index', compact('goals', 'totalTarget', 'totalSaved', 'overallProgress', 'completedCount'));
    }

    /**
     * Store a new financial goal.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string'],
            'target_amount' => ['required', 'numeric', 'min:10000'],
            'current_amount' => ['nullable', 'numeric', 'min:0'],
            'target_date' => ['nullable', 'date'],
            'color' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['user_id'] = Auth::id();
        $validated['current_amount'] = $validated['current_amount'] ?? 0;
        $validated['is_completed'] = $validated['current_amount'] >= $validated['target_amount'];

        FinancialGoal::create($validated);

        return redirect()->back()->with('success', 'Target Finansial berhasil dibuat!');
    }

    /**
     * Update an existing financial goal.
     */
    public function update(Request $request, FinancialGoal $goal): RedirectResponse
    {
        if ($goal->user_id && $goal->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string'],
            'target_amount' => ['required', 'numeric', 'min:10000'],
            'current_amount' => ['required', 'numeric', 'min:0'],
            'target_date' => ['nullable', 'date'],
            'color' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['is_completed'] = $validated['current_amount'] >= $validated['target_amount'];
        $goal->update($validated);

        return redirect()->back()->with('success', 'Target Finansial berhasil diperbarui!');
    }

    /**
     * Add funds (menabung) toward a specific goal.
     */
    public function addFunds(Request $request, FinancialGoal $goal): RedirectResponse
    {
        if ($goal->user_id && $goal->user_id !== Auth::id()) {
            abort(403);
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

        // Optionally record in transaction ledger under "Investasi & Tabungan"
        if ($request->boolean('record_as_transaction')) {
            $cat = TransactionCategory::where('slug', 'investasi-tabungan')->first();
            Transaction::create([
                'user_id' => Auth::id(),
                'category_id' => $cat?->id,
                'type' => 'expense',
                'amount' => $validated['amount'],
                'date' => Carbon::now()->toDateString(),
                'description' => "Alokasi Tabungan: {$goal->name}",
                'payment_method' => 'bank_transfer',
                'notes' => "Setoran langsung ke target finansial #{$goal->id}",
            ]);
        }

        $msg = 'Berhasil menambah Rp '.number_format($validated['amount'], 0, ',', '.')." ke target '{$goal->name}'!";
        if ($isCompleted) {
            $msg .= ' 🎉 Selamat, target ini telah tercapai 100%!';
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Remove a financial goal.
     */
    public function destroy(FinancialGoal $goal): RedirectResponse
    {
        if ($goal->user_id && $goal->user_id !== Auth::id()) {
            abort(403);
        }

        $goal->delete();

        return redirect()->back()->with('success', 'Target Finansial berhasil dihapus.');
    }
}
