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
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('transaction_categories')->cascadeOnDelete();
            $table->string('period_month', 7); // Format: 'YYYY-MM'
            $table->decimal('monthly_limit', 15, 2);
            $table->unsignedSmallInteger('alert_threshold_percent')->default(80);
            $table->timestamps();

            $table->unique(['category_id', 'period_month']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('budgets');
    }
};
