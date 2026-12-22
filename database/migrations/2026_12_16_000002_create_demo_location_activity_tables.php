<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_factory_daily_usage', function (Blueprint $table): void {
            $table->date('used_on');
            $table->string('material');
            $table->unsignedInteger('units');
            $table->primary(['used_on', 'material']);
        });
        Schema::create('demo_warehouse_products', function (Blueprint $table): void {
            $table->string('location');
            $table->string('product');
            $table->date('snapshot_date');
            $table->unsignedInteger('units');
            $table->primary(['location', 'product', 'snapshot_date']);
        });
        Schema::create('demo_warehouse_sales', function (Blueprint $table): void {
            $table->string('location');
            $table->string('product');
            $table->date('sold_on');
            $table->unsignedInteger('units');
            $table->primary(['location', 'product', 'sold_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_warehouse_sales');
        Schema::dropIfExists('demo_warehouse_products');
        Schema::dropIfExists('demo_factory_daily_usage');
    }
};
