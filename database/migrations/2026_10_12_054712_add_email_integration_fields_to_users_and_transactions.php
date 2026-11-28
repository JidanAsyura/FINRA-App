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
        Schema::table('users', function (Blueprint $table) {
            $table->text('google_access_token')->nullable()->after('avatar');
            $table->text('google_refresh_token')->nullable()->after('google_access_token');
            $table->timestamp('google_token_expires_at')->nullable()->after('google_refresh_token');
            $table->boolean('gmail_sync_enabled')->default(false)->after('google_token_expires_at');
            $table->timestamp('gmail_last_synced_at')->nullable()->after('gmail_sync_enabled');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->string('source')->default('manual')->after('payment_method'); // manual, email_paste, gmail_sync
            $table->string('email_reference_id')->nullable()->after('source')->index(); // unique message/receipt ID to prevent duplicates
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['source', 'email_reference_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'google_access_token',
                'google_refresh_token',
                'google_token_expires_at',
                'gmail_sync_enabled',
                'gmail_last_synced_at',
            ]);
        });
    }
};
