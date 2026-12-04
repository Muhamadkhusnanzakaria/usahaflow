<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Historical margin must not change when a product's cost is edited later,
     * so each sale line freezes the catalog cost at the moment of sale. The
     * column is nullable because products may not have a cost price and older
     * rows predate the snapshot.
     */
    public function up(): void
    {
        Schema::table('sale_items', function (Blueprint $table): void {
            $table->decimal('cost_price', 18, 2)->nullable()->after('unit_price');
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table): void {
            $table->dropColumn('cost_price');
        });
    }
};
