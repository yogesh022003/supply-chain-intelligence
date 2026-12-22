<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_monthly_usage', function (Blueprint $table): void {
            $table->date('month');
            $table->string('supplier_id');
            $table->foreign('supplier_id')->references('id')->on('demo_suppliers');
            $table->unsignedInteger('units');
            $table->primary(['month', 'supplier_id']);
        });

        Schema::create('demo_supplier_deals', function (Blueprint $table): void {
            $table->string('reference')->primary();
            $table->string('supplier_id');
            $table->foreign('supplier_id')->references('id')->on('demo_suppliers');
            $table->boolean('is_alternate');
            $table->date('ordered_on')->index();
            $table->unsignedInteger('units');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_supplier_deals');
        Schema::dropIfExists('demo_monthly_usage');
    }
};
