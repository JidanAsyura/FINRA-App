<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Only seed standard transaction categories (master data)
        $this->call([
            TransactionCategorySeeder::class,
        ]);
    }
}
