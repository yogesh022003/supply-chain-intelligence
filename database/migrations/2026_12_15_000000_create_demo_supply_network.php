<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_suppliers', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('name');
            $table->string('material');
            $table->string('alternate');
            $table->unsignedInteger('opening_stock');
            $table->unsignedInteger('receipt_interval');
            $table->unsignedInteger('receipt_quantity');
            $table->unsignedInteger('alternate_lead');
            $table->unsignedInteger('alternate_capacity');
            $table->unsignedInteger('alternate_premium');
            $table->unsignedInteger('transfer_lead');
            $table->unsignedInteger('reserve_stock');
            $table->unsignedInteger('transfer_rate');
        });

        Schema::create('demo_orders', function (Blueprint $table): void {
            $table->string('reference')->primary();
            $table->string('supplier_id');
            $table->foreign('supplier_id')->references('id')->on('demo_suppliers');
            $table->date('due_date');
            $table->string('warehouse');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('value');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_orders');
        Schema::dropIfExists('demo_suppliers');
    }
};
