<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Services\FinraAnomalyDetectorService;
use App\Services\FinraCategorizerService;
use App\Services\FinraReceiptScannerService;
use App\Services\FinraRecurringIncomeService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(
        protected FinraCategorizerService $categorizerService,
        protected FinraAnomalyDetectorService $anomalyDetector,
        protected FinraReceiptScannerService $receiptScanner,
        protected FinraRecurringIncomeService $recurringService,
    ) {}

    /**
     * Display a listing of transactions with filters.
     */
    public function index(Request $request): View
    {
        $userId = $request->user()?->id;

        if ($userId) {
            $this->recurringService->processDueIncomes($userId);
        }

        $query = Transaction::with('category')->latest('date')->latest('id');

        if ($userId) {
            $query->where('user_id', $userId);
        }

        if ($request->filled('type') && in_array($request->type, ['income', 'expense'])) {
            $query->where('type', $request->type);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('month')) {
            $date = Carbon::parse($request->month);
            $query->whereBetween('date', [
                $date->copy()->startOfMonth()->toDateString(),
                $date->copy()->endOfMonth()->toDateString(),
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

        $transactions = $query->paginate(15)->withQueryString();
        $categories = TransactionCategory::orderBy('name')->get();

        // Calculate quick header stats scoped to user
        $incomeStatQuery = Transaction::where('type', 'income');
        $expenseStatQuery = Transaction::where('type', 'expense');
        $anomalyStatQuery = Transaction::where('is_anomaly', true);

        if ($userId) {
            $incomeStatQuery->where('user_id', $userId);
            $expenseStatQuery->where('user_id', $userId);
            $anomalyStatQuery->where('user_id', $userId);
        }

        $totalIncome = (float) $incomeStatQuery->sum('amount');
        $totalExpense = (float) $expenseStatQuery->sum('amount');
        $anomalyCount = $anomalyStatQuery->count();

        return view('transactions.index', compact(
            'transactions',
            'categories',
            'totalIncome',
            'totalExpense',
            'anomalyCount'
        ));
    }

    /**
     * Store a newly created transaction in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:income,expense'],
            'amount' => ['required', 'numeric', 'min:1'],
            'date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:transaction_categories,id'],
            'payment_method' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['user_id'] = $request->user()?->id;

        // Auto-categorize if category wasn't manually chosen
        if (empty($validated['category_id'])) {
            $inferred = $this->categorizerService->inferCategory($validated['description'], $validated['type']);
            if ($inferred) {
                $validated['category_id'] = $inferred->id;
            }
        }

        $transaction = Transaction::create($validated);

        // Run anomaly detection
        $isSpike = $this->anomalyDetector->inspectTransaction($transaction);

        $flashMessage = 'Transaksi berhasil ditambahkan!';
        if ($isSpike) {
            $flashMessage .= ' ⚠️ Terdeteksi anomali lonjakan pengeluaran pada transaksi ini.';
        }

        return redirect()->back()->with('success', $flashMessage);
    }

    /**
     * Update the specified transaction.
     */
    public function update(Request $request, Transaction $transaction): RedirectResponse
    {
        if ($transaction->user_id && $transaction->user_id !== $request->user()?->id) {
            abort(403);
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

        return redirect()->back()->with('success', 'Transaksi berhasil diperbarui!');
    }

    /**
     * Remove the specified transaction.
     */
    public function destroy(Request $request, Transaction $transaction): RedirectResponse
    {
        if ($transaction->user_id && $transaction->user_id !== $request->user()?->id) {
            abort(403);
        }

        $transaction->delete();

        return redirect()->back()->with('success', 'Transaksi berhasil dihapus.');
    }

    /**
     * API: Infer category suggestion from description.
     */
    public function suggestCategory(Request $request): JsonResponse
    {
        $desc = (string) $request->input('description', '');
        $type = (string) $request->input('type', 'expense');

        $category = $this->categorizerService->inferCategory($desc, $type);

        if (! $category) {
            return response()->json(['success' => false, 'category' => null]);
        }

        return response()->json([
            'success' => true,
            'category' => [
                'id' => $category->id,
                'name' => $category->name,
                'color' => $category->color,
                'icon' => $category->icon,
            ],
        ]);
    }

    /**
     * API: Scan receipt image via Gemini Vision.
     */
    public function scanReceipt(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required_without:image_file', 'nullable', 'string'],
            'image_file' => ['required_without:image', 'nullable', 'image', 'max:10240'], // Max 10MB
        ]);

        if ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            $mimeType = $file->getMimeType() ?: 'image/jpeg';
            $base64 = base64_encode(file_get_contents($file->getRealPath()));
        } else {
            $base64 = (string) $request->input('image');
            $mimeType = 'image/jpeg';
        }

        $result = $this->receiptScanner->scan($base64, $mimeType);

        return response()->json($result);
    }
}
