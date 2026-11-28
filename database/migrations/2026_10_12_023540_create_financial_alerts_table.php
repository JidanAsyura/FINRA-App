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
        Schema::create('financial_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // anomaly, budget_warning, budget_exceeded, goal_milestone, saving_insight
            $table->string('severity')->default('info'); // info, warning, danger, success
            $table->string('title');
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->string('action_url')->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('financial_alerts');
    }
};
