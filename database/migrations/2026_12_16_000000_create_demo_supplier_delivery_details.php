<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_supplier_prices', function (Blueprint $table): void {
            $table->string('supplier_id');
            $table->foreign('supplier_id')->references('id')->on('demo_suppliers');
            $table->boolean('is_alternate');
            $table->unsignedInteger('unit_price');
            $table->primary(['supplier_id', 'is_alternate']);
        });

        Schema::create('demo_supplier_receipts', function (Blueprint $table): void {
            $table->string('reference')->primary();
            $table->string('supplier_id');
            $table->foreign('supplier_id')->references('id')->on('demo_suppliers');
            $table->boolean('is_alternate');
            $table->date('delivered_on');
            $table->unsignedInteger('units');
            $table->unsignedInteger('unit_price');
            $table->index(['supplier_id', 'is_alternate', 'delivered_on'], 'demo_receipts_supplier_role_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_supplier_receipts');
        Schema::dropIfExists('demo_supplier_prices');
    }
};
