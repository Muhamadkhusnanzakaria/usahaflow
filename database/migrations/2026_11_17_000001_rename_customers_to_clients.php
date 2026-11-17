<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rename the Phase 2 customers table to clients and extend it with the
     * Client Management fields. Data, indexes, and foreign keys are preserved;
     * no destructive operation is performed.
     */
    public function up(): void
    {
        Schema::rename('customers', 'clients');

        Schema::table('clients', function (Blueprint $table) {
            $table->string('client_type', 20)->default('individual')->after('workspace_id');
            $table->string('company_name', 120)->nullable()->after('name');
            $table->string('address', 255)->nullable()->after('phone');
            $table->string('city', 80)->nullable()->after('address');
            $table->string('country', 80)->nullable()->after('city');
            $table->string('status', 20)->default('active')->after('notes');
            $table->softDeletes()->after('updated_at');

            $table->index(['workspace_id', 'status']);
            $table->index(['workspace_id', 'client_type']);
        });
    }

    /**
     * Restore the original customers structure. Archived data is preserved:
     * rows with the new columns are dropped column-wise, never row-wise.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex(['workspace_id', 'status']);
            $table->dropIndex(['workspace_id', 'client_type']);
            $table->dropSoftDeletes();
            $table->dropColumn(['client_type', 'company_name', 'address', 'city', 'country', 'status']);
        });

        Schema::rename('clients', 'customers');
    }
};
