<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_batches', function (Blueprint $table): void {
            $table->unsignedInteger('dispatched_quantity')->default(0);
        });
        Schema::create('delivery_partners', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('phone');
            $table->timestamps();
        });
        Schema::create('delivery_trucks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('delivery_partner_id')->unique()->constrained()->restrictOnDelete();
            $table->string('code')->unique();
            $table->unsignedInteger('capacity_points');
            $table->timestamps();
        });
        Schema::create('production_dispatches', function (Blueprint $table): void {
            $table->id();
            $table->uuid('submission_key')->unique();
            $table->string('request_hash', 64);
            $table->foreignId('delivery_truck_id')->constrained()->restrictOnDelete();
            $table->string('partner_code');
            $table->string('partner_name');
            $table->string('partner_phone');
            $table->string('truck_code');
            $table->string('warehouse');
            $table->unsignedInteger('capacity_points');
            $table->unsignedInteger('load_points');
            $table->string('status')->default('dispatched');
            $table->timestamps();
        });
        Schema::create('production_dispatch_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('production_dispatch_id')->constrained()->restrictOnDelete();
            $table->foreignId('production_batch_id')->constrained()->restrictOnDelete();
            $table->string('batch_reference');
            $table->string('product');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('points_per_unit');
            $table->timestamps();
            $table->unique(['production_dispatch_id', 'production_batch_id'], 'dispatch_batch_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_dispatch_items');
        Schema::dropIfExists('production_dispatches');
        Schema::dropIfExists('delivery_trucks');
        Schema::dropIfExists('delivery_partners');
        Schema::table('production_batches', fn (Blueprint $table) => $table->dropColumn('dispatched_quantity'));
    }
};
