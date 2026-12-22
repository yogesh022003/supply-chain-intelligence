<?php

namespace App\Services;

use App\Models\InvoicePurchaseOrder;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MarketplaceInvoiceBridge
{
    public function link(PurchaseOrder $purchase): InvoicePurchaseOrder
    {
        return DB::transaction(function () use ($purchase): InvoicePurchaseOrder {
            $supplier = Supplier::firstOrCreate(['name' => $purchase->supplier_name]);

            $order = InvoicePurchaseOrder::firstOrCreate(['marketplace_purchase_id' => $purchase->id], [
                'number' => 'SCG-PO-'.$purchase->id,
                'supplier_id' => $supplier->id,
                'intake_started_at' => $purchase->created_at ?? now(),
                'lines' => [[
                    'code' => strtoupper(Str::slug($purchase->material)),
                    'description' => $purchase->material,
                    'quantity' => $purchase->quantity,
                    'price' => number_format($purchase->unit_price, 2, '.', ''),
                ]],
            ]);

            if (! $order->invoice()->exists()) {
                app(InvoiceIntake::class)->submitMarketplaceDemo($order);
            }

            return $order;
        });
    }
}
