<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Track the most recent due-date reminder so the daily command never sends
     * twice in one day and can report reminder history.
     */
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->timestamp('last_reminder_at')->nullable()->after('paid_amount');
            $table->unsignedInteger('reminder_count')->default(0)->after('last_reminder_at');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropColumn(['last_reminder_at', 'reminder_count']);
        });
    }
};
