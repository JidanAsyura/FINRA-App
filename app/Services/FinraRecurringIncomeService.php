<?php

namespace App\Services;

use App\Models\FinancialAlert;
use App\Models\RecurringIncome;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FinraRecurringIncomeService
{
    /**
     * Process all due recurring incomes for a specific user or across all users.
     *
     * @return array{processed_count: int, created_transactions: list<Transaction>}
     */
    public function processDueIncomes(?int $userId = null, ?Carbon $targetDate = null): array
    {
        $today = $targetDate ? $targetDate->copy()->startOfDay() : Carbon::today();

        $query = RecurringIncome::where('is_active', true)
            ->where('start_date', '<=', $today->toDateString())
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')
                    ->orWhere('end_date', '>=', $today->toDateString());
            });

        if ($userId) {
            $query->where('user_id', $userId);
        }

        $recurringIncomes = $query->get();

        $processedCount = 0;
        $createdTransactions = [];

        foreach ($recurringIncomes as $recurring) {
            // Check if it should generate transactions up to today
            $transactions = $this->generatePendingTransactions($recurring, $today);
            if (! empty($transactions)) {
                $processedCount += count($transactions);
                $createdTransactions = array_merge($createdTransactions, $transactions);
            }
        }

        return [
            'processed_count' => $processedCount,
            'created_transactions' => $createdTransactions,
        ];
    }

    /**
     * Generate missing transactions for a recurring income up to the given date.
     *
     * @return list<Transaction>
     */
    public function generatePendingTransactions(RecurringIncome $recurring, Carbon $upToDate): array
    {
        $created = [];
        $startDate = Carbon::parse($recurring->start_date)->startOfDay();
        $upToDate = $upToDate->copy()->startOfDay();

        // If next_run_date is not set, compute the initial next_run_date starting from start_date
        $nextDate = $recurring->next_run_date
            ? Carbon::parse($recurring->next_run_date)->startOfDay()
            : $this->computeInitialRunDate($recurring, $startDate);

        // Cap how far back we catch up to prevent infinite loop or excessive backfills (max 12 iterations per check)
        $iterations = 0;
        $maxIterations = 24;

        DB::beginTransaction();
        try {
            while ($nextDate && $nextDate->lte($upToDate) && $iterations < $maxIterations) {
                $iterations++;

                // Verify if transaction already exists for this exact recurring income on this date
                $dateStr = $nextDate->toDateString();
                $notesTag = "[Auto-Recurring #{$recurring->id}]";

                $exists = Transaction::where('user_id', $recurring->user_id)
                    ->where('date', $dateStr)
                    ->where('type', 'income')
                    ->where('notes', 'like', "%{$notesTag}%")
                    ->exists();

                if (! $exists) {
                    $description = $recurring->name;
                    $fullNotes = trim(($recurring->notes ? $recurring->notes.' ' : '').$notesTag);

                    $tx = Transaction::create([
                        'user_id' => $recurring->user_id,
                        'category_id' => $recurring->category_id,
                        'type' => 'income',
                        'amount' => $recurring->amount,
                        'date' => $dateStr,
                        'description' => $description,
                        'payment_method' => $recurring->payment_method ?? 'bank_transfer',
                        'source' => 'recurring_income',
                        'notes' => $fullNotes,
                    ]);

                    $created[] = $tx;

                    // Create alert notification for user
                    FinancialAlert::create([
                        'user_id' => $recurring->user_id,
                        'title' => 'Pemasukan Otomatis Diterima',
                        'message' => "Pemasukan rutin '{$recurring->name}' sebesar Rp ".number_format($recurring->amount, 0, ',', '.').' telah otomatis dicatat untuk tanggal '.$nextDate->format('d M Y').'.',
                        'type' => 'info',
                        'is_read' => false,
                    ]);
                }

                $recurring->last_run_date = $dateStr;
                $nextDate = $this->calculateNextDate($recurring, $nextDate);

                if ($recurring->end_date && $nextDate && $nextDate->gt(Carbon::parse($recurring->end_date))) {
                    $nextDate = null;
                    $recurring->is_active = false;
                }
            }

            $recurring->next_run_date = $nextDate ? $nextDate->toDateString() : null;
            $recurring->save();

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Failed to process recurring income #'.$recurring->id.': '.$e->getMessage());
        }

        return $created;
    }

    /**
     * Compute initial run date on or after start_date.
     */
    public function computeInitialRunDate(RecurringIncome $recurring, Carbon $startDate): Carbon
    {
        $cursor = $startDate->copy();

        if ($recurring->frequency === 'daily') {
            return $cursor;
        }

        if ($recurring->frequency === 'weekly') {
            $targetDayOfWeek = $recurring->day_of_week ?? 1; // 1 = Monday
            // Carbon dayOfWeek: 0 = Sunday, 1 = Mon ... 6 = Sat
            // If user supplied 7 for Sunday or 1-7:
            $target = $targetDayOfWeek % 7;
            while ($cursor->dayOfWeek !== $target) {
                $cursor->addDay();
            }

            return $cursor;
        }

        if ($recurring->frequency === 'monthly') {
            $targetDay = $recurring->day_of_month ?? $startDate->day;
            $daysInMonth = $cursor->daysInMonth;
            $actualDay = min($targetDay, $daysInMonth);
            $runDate = $cursor->copy()->day($actualDay);

            if ($runDate->lt($startDate)) {
                $cursor->addMonthNoOverflow();
                $runDate = $cursor->copy()->day(min($targetDay, $cursor->daysInMonth));
            }

            return $runDate;
        }

        return $cursor;
    }

    /**
     * Calculate next date from current execution date.
     */
    public function calculateNextDate(RecurringIncome $recurring, Carbon $currentDate): Carbon
    {
        $next = $currentDate->copy();

        if ($recurring->frequency === 'daily') {
            return $next->addDay();
        }

        if ($recurring->frequency === 'weekly') {
            return $next->addWeek();
        }

        if ($recurring->frequency === 'monthly') {
            $targetDay = $recurring->day_of_month ?? $recurring->start_date->day;
            $next->addMonthNoOverflow();
            $next->day(min($targetDay, $next->daysInMonth));

            return $next;
        }

        return $next->addMonth();
    }
}
