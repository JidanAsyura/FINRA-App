<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('recurring_incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('transaction_categories')->nullOnDelete();
            $table->string('name'); // e.g. "Gaji Pokok", "Hasil Usaha Mingguan", "Freelance"
            $table->decimal('amount', 15, 2);
            $table->enum('frequency', ['daily', 'weekly', 'monthly'])->default('monthly');
            $table->unsignedTinyInteger('day_of_month')->nullable(); // 1-31 for monthly
            $table->unsignedTinyInteger('day_of_week')->nullable(); // 0 (Sunday) - 6 (Saturday) or 1 (Mon) - 7 (Sun)
            $table->string('payment_method')->default('bank_transfer');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->date('last_run_date')->nullable();
            $table->date('next_run_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'is_active']);
            $table->index(['is_active', 'next_run_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recurring_incomes');
    }
};
