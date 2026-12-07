<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A void is a status marker on an uninvoiced sale. The original number,
     * items, and money totals never change; only the cancellation metadata is
     * added so the stock ledger and audit trail can explain the correction.
     */
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->timestamp('voided_at')->nullable()->after('total');
            $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->nullOnDelete();
            $table->string('void_reason', 190)->nullable()->after('voided_by');

            $table->index(['workspace_id', 'voided_at']);
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->dropIndex(['workspace_id', 'voided_at']);
            $table->dropForeign(['voided_by']);
            $table->dropColumn(['voided_at', 'voided_by', 'void_reason']);
        });
    }
};
