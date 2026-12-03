<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-workspace, per-period counters used to build sale numbers
     * (SAL/{YYYYMM}/{seq}). Rows are locked with `lockForUpdate` inside the
     * creation transaction so two sales never share a number.
     */
    public function up(): void
    {
        Schema::create('sale_sequences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('period', 6);
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['workspace_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_sequences');
    }
};
