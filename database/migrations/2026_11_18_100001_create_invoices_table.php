<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Invoices are tenant-owned billing documents with a client reference,
     * a workspace-unique number, a billing snapshot, and money stored as
     * fixed-scale decimals.
     */
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('invoice_number', 30);
            $table->string('status', 20)->default('draft')->index();
            $table->date('issue_date')->nullable();
            $table->date('due_date')->nullable();

            // Billing snapshot: frozen copies of the client identity so the
            // invoice stays faithful even if the client changes or is deleted.
            $table->string('client_name', 120);
            $table->string('client_email', 190)->nullable();
            $table->string('client_phone', 32)->nullable();
            $table->string('client_address', 255)->nullable();

            $table->text('notes')->nullable();

            // Money columns use fixed-scale decimals; all arithmetic goes
            // through App\Support\Money (bcmath), never native floats.
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 18, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->decimal('paid_amount', 18, 2)->default(0);

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['workspace_id', 'invoice_number']);
            $table->index(['workspace_id', 'status']);
            $table->index(['workspace_id', 'client_id']);
            $table->index(['workspace_id', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
