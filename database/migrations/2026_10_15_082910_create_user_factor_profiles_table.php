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
        Schema::create('user_factor_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('archetype_key')->default('balanced_compounder'); // e.g. defensive_quality, balanced_compounder, small_cap_hunter, deep_value, aggressive_growth
            $table->string('archetype_name')->default('Balanced Quality Compounder');
            $table->integer('horizon_years')->default(5);
            $table->integer('risk_tolerance_score')->default(50); // 0-100
            
            // Fama-French 5-Factor Weights / Betas (0 - 100)
            $table->decimal('beta_market', 5, 2)->default(1.00); // MKT beta (Market risk exposure)
            $table->decimal('weight_smb', 5, 2)->default(0.20);  // Size: Small Minus Big (0.00 - 1.00)
            $table->decimal('weight_hml', 5, 2)->default(0.35);  // Value: High Minus Low (PBV)
            $table->decimal('weight_rmw', 5, 2)->default(0.65);  // Profitability: Robust Minus Weak
            $table->decimal('weight_cma', 5, 2)->default(0.50);  // Investment: Conservative Minus Aggressive
            
            $table->json('allocation_breakdown')->nullable();
            $table->json('answers')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_factor_profiles');
    }
};
