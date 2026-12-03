<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sales are append-only operational records. They may optionally reference
     * a client and the draft invoice generated from them, and they keep their
     * own money totals so later price changes never rewrite history.
     */
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sale_number', 30);
            $table->date('sale_date');
            $table->text('notes')->nullable();

            // Money columns use fixed-scale decimals; all arithmetic goes
            // through App\Support\Money (bcmath), never native floats.
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 18, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['workspace_id', 'sale_number']);
            $table->index(['workspace_id', 'sale_date']);
            $table->index(['workspace_id', 'client_id']);
            $table->index(['workspace_id', 'invoice_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
