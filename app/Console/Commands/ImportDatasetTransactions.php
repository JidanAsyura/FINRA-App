<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class ImportDatasetTransactions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'finra:import-dataset {--user=1 : User ID to assign transactions to}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import transactions from storage/app/dataset_transactions.csv';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $userId = (int) $this->option('user');
        $file = storage_path('app/dataset_transactions.csv');

        if (! file_exists($file)) {
            $this->error("File dataset tidak ditemukan di: {$file}");

            return Command::FAILURE;
        }

        $categoryMap = [
            'food & drink' => 1,     // Makanan & Minuman
            'utilities' => 2,        // Tempat Tinggal & Utilitas
            'rent' => 2,             // Tempat Tinggal & Utilitas
            'transportation' => 3,   // Transportasi
            'travel' => 3,           // Transportasi
            'health & fitness' => 4, // Kesehatan & Medis
            'shopping' => 5,         // Belanja & Kebutuhan
            'entertainment' => 6,    // Hiburan & Lifestyle
            'education' => 7,        // Pendidikan & Pengembangan Diri
            'salary' => 10,          // Gaji Pokok & Tunjangan
            'investment' => 12,      // Dividen & Imbal Hasil Investasi
            'other' => 9,            // Lain-lain
        ];

        $handle = fopen($file, 'r');
        $header = fgetcsv($handle);

        $inserted = 0;
        $this->info("Memulai import dataset untuk User ID: {$userId}...");

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 5) {
                continue;
            }

            $date = trim($row[0]);
            $desc = trim($row[1]);
            $catRaw = strtolower(trim($row[2]));
            $amount = (float) trim($row[3]);
            $typeRaw = strtolower(trim($row[4]));

            $type = ($typeRaw === 'income') ? 'income' : 'expense';

            $catId = $categoryMap[$catRaw] ?? null;

            if (! $catId) {
                $catId = ($type === 'income') ? 11 : 9;
            } else {
                if ($type === 'income' && in_array($catId, [1, 2, 3, 4, 5, 6, 7, 8, 9])) {
                    if ($catRaw === 'other') {
                        $catId = 11; // Freelance & Side Project
                    } elseif ($catRaw === 'investment') {
                        $catId = 12; // Dividen & Imbal Hasil Investasi
                    } else {
                        $catId = 11;
                    }
                } elseif ($type === 'expense' && in_array($catId, [10, 11, 12])) {
                    if ($catRaw === 'salary') {
                        $catId = 9; // Biaya operasional/lain-lain jika salary bertipe expense
                    }
                }
            }

            Transaction::create([
                'user_id' => $userId,
                'category_id' => $catId,
                'type' => $type,
                'amount' => $amount,
                'date' => Carbon::parse($date)->format('Y-m-d'),
                'description' => $desc,
                'payment_method' => 'Bank Transfer',
                'source' => 'manual',
                'is_anomaly' => false,
                'notes' => 'Imported from CSV Dataset ('.trim($row[2]).')',
            ]);

            $inserted++;
        }

        fclose($handle);

        $this->info("Berhasil mengimpor {$inserted} transaksi ke database!");

        return Command::SUCCESS;
    }
}
