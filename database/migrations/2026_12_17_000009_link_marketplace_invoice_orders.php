<?php

use App\Models\PurchaseOrder;
use App\Services\MarketplaceInvoiceBridge;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_purchase_orders', function (Blueprint $table): void {
            $table->foreignId('marketplace_purchase_id')->nullable()->unique()->constrained('purchase_orders')->restrictOnDelete();
        });

        PurchaseOrder::query()->each(function ($purchase): void {
            app(MarketplaceInvoiceBridge::class)->link($purchase);
        });
    }

    public function down(): void
    {
        Schema::table('invoice_purchase_orders', function (Blueprint $table): void {
            $table->dropUnique(['marketplace_purchase_id']);
            $table->dropConstrainedForeignId('marketplace_purchase_id');
        });
    }
};
