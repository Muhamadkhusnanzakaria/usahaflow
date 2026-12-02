<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A client portal is opt-in: the workspace shares one unguessable link that
     * lists every issued invoice for that client. Existing clients stay private
     * until an owner or admin enables the portal explicitly.
     */
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table): void {
            $table->string('portal_token', 64)->nullable()->unique()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table): void {
            $table->dropUnique(['portal_token']);
            $table->dropColumn('portal_token');
        });
    }
};
