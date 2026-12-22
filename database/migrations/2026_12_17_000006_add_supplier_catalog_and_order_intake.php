<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained();
            $table->string('code', 80);
            $table->string('description', 250);
            $table->unsignedBigInteger('unit_price_cents');
            $table->timestamps();
            $table->unique(['supplier_id', 'code']);
        });
        Schema::table('invoice_purchase_orders', function (Blueprint $table) {
            $table->timestamp('intake_started_at')->nullable()->index();
            $table->timestamp('staff_opened_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_purchase_orders', function (Blueprint $table) {
            $table->dropIndex(['intake_started_at']);
            $table->dropColumn(['intake_started_at', 'staff_opened_at']);
        });
        Schema::dropIfExists('supplier_products');
    }
};
