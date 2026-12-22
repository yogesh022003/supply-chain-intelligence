<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_schedules', function (Blueprint $table): void {
            $table->id();
            $table->uuid('submission_key')->unique();
            $table->string('request_hash', 64);
            $table->string('supplier_key');
            $table->string('supplier_name');
            $table->string('material');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('unit_price');
            $table->date('first_deadline');
            $table->date('end_date');
            $table->unsignedSmallInteger('interval_days');
            $table->timestamps();
        });

        Schema::create('purchase_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('submission_key', 64)->unique();
            $table->string('request_hash', 64);
            $table->foreignId('purchase_schedule_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('supplier_key');
            $table->string('supplier_name');
            $table->string('material');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('unit_price');
            $table->unsignedBigInteger('total_amount');
            $table->date('delivery_deadline')->index();
            $table->string('status')->default('pending_supplier_confirmation');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('purchase_schedules');
    }
};
