<?php

namespace App\Console\Commands;

use App\Services\FinraRecurringIncomeService;
use Illuminate\Console\Command;

class ProcessRecurringIncomesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'finra:process-recurring-incomes {--user= : Optional specific User ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Proses dan catat otomatis jadwal pemasukan rutin (harian, mingguan, bulanan) yang jatuh tempo';

    /**
     * Execute the console command.
     */
    public function handle(FinraRecurringIncomeService $service): int
    {
        $userId = $this->option('user') ? (int) $this->option('user') : null;

        $this->info('Memulai pengecekan jadwal pemasukan otomatis...');

        $result = $service->processDueIncomes($userId);

        $this->info("Selesai! {$result['processed_count']} transaksi pemasukan otomatis berhasil dibuat.");

        return Command::SUCCESS;
    }
}
