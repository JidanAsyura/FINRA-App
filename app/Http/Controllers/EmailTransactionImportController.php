<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Services\FinraAnomalyDetectorService;
use App\Services\FinraEmailTransactionParserService;
use App\Services\FinraGmailSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EmailTransactionImportController extends Controller
{
    public function __construct(
        protected FinraEmailTransactionParserService $parserService,
        protected FinraGmailSyncService $gmailSyncService,
        protected FinraAnomalyDetectorService $anomalyService
    ) {}

    /**
     * Show Email & Receipt Smart Import workspace.
     */
    public function index(): View
    {
        $user = Auth::user();
        $categories = TransactionCategory::orderBy('name')->get();
        $recentImportsQuery = Transaction::with('category')
            ->whereIn('source', ['email_paste', 'gmail_sync'])
            ->latest('date')
            ->latest('id')
            ->take(15);

        if ($user) {
            $recentImportsQuery->where('user_id', $user->id);
        }
        $recentImports = $recentImportsQuery->get();

        return view('transactions.email-import', compact('user', 'categories', 'recentImports'));
    }

    /**
     * Parse raw email or receipt text via AI.
     */
    public function parse(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'min:5'],
            'subject' => ['nullable', 'string'],
            'sender' => ['nullable', 'string'],
        ]);

        $result = $this->parserService->parse(
            $validated['content'],
            $validated['subject'] ?? null,
            $validated['sender'] ?? null
        );

        return response()->json($result);
    }

    /**
     * Save parsed transaction to database.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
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
            'user_id' => Auth::id(),
            'category_id' => $validated['category_id'],
            'type' => $validated['type'],
            'amount' => $validated['amount'],
            'date' => $validated['date'],
            'description' => $validated['description'],
            'payment_method' => $validated['payment_method'],
            'source' => $validated['source'] ?? 'email_paste',
            'email_reference_id' => $validated['reference_id'] ?? null,
            'notes' => $validated['notes'] ?? 'Diimpor otomatis dari teks email/resi bank',
        ]);

        // Anomaly check
        $this->anomalyService->inspectTransaction($transaction);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil dicatat ke FINRA!',
                'transaction' => $transaction->load('category'),
            ]);
        }

        return redirect()->route('transactions.email-import')
            ->with('success', "Transaksi '{$transaction->description}' sebesar Rp ".number_format($transaction->amount, 0, ',', '.').' berhasil disimpan!');
    }

    /**
     * Trigger manual sync from connected Gmail account.
     */
    public function syncGmail(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login');
        }

        $result = $this->gmailSyncService->syncUserGmail($user);

        if ($result['success']) {
            return redirect()->route('transactions.email-import')
                ->with('success', $result['message']);
        }

        return redirect()->route('transactions.email-import')
            ->with('error', $result['message']);
    }
}
