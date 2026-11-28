<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Transactions table
        if (Schema::hasTable('transactions') && ! Schema::hasColumn('transactions', 'user_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
                $table->index(['user_id', 'date']);
            });
        }

        // 2. Budgets table
        if (Schema::hasTable('budgets') && ! Schema::hasColumn('budgets', 'user_id')) {
            Schema::table('budgets', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
                // Add index on category_id first so MySQL allows dropping the compound unique index
                $table->index('category_id');
                $table->dropUnique(['category_id', 'period_month']);
                $table->unique(['user_id', 'category_id', 'period_month'], 'budgets_user_cat_period_unique');
            });
        }

        // 3. Financial Goals table
        if (Schema::hasTable('financial_goals') && ! Schema::hasColumn('financial_goals', 'user_id')) {
            Schema::table('financial_goals', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
                $table->index('user_id');
            });
        }

        // 4. Financial Alerts table
        if (Schema::hasTable('financial_alerts') && ! Schema::hasColumn('financial_alerts', 'user_id')) {
            Schema::table('financial_alerts', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
                $table->index('user_id');
            });
        }

        // Assign existing records to the first user if any user exists
        $firstUserId = DB::table('users')->orderBy('id')->value('id');
        if ($firstUserId) {
            DB::table('transactions')->whereNull('user_id')->update(['user_id' => $firstUserId]);
            DB::table('budgets')->whereNull('user_id')->update(['user_id' => $firstUserId]);
            DB::table('financial_goals')->whereNull('user_id')->update(['user_id' => $firstUserId]);
            DB::table('financial_alerts')->whereNull('user_id')->update(['user_id' => $firstUserId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('financial_alerts', 'user_id')) {
            Schema::table('financial_alerts', function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }

        if (Schema::hasColumn('financial_goals', 'user_id')) {
            Schema::table('financial_goals', function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }

        if (Schema::hasColumn('budgets', 'user_id')) {
            Schema::table('budgets', function (Blueprint $table) {
                $table->dropUnique('budgets_user_cat_period_unique');
                $table->dropConstrainedForeignId('user_id');
                $table->unique(['category_id', 'period_month']);
            });
        }

        if (Schema::hasColumn('transactions', 'user_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }
    }
};
