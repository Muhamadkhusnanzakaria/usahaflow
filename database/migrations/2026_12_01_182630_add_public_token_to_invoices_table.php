<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Client-facing invoices are shared through an unguessable public token.
     * Draft invoices never receive one, so they stay private.
     */
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->string('public_token', 64)->nullable()->unique()->after('invoice_number');
        });

        // Backfill already-issued invoices so they can be shared immediately.
        DB::table('invoices')
            ->whereNull('public_token')
            ->where('status', '!=', 'draft')
            ->orderBy('id')
            ->chunkById(200, function ($invoices): void {
                foreach ($invoices as $invoice) {
                    DB::table('invoices')
                        ->where('id', $invoice->id)
                        ->whereNull('public_token')
                        ->update(['public_token' => Str::random(64)]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropUnique(['public_token']);
            $table->dropColumn('public_token');
        });
    }
};
