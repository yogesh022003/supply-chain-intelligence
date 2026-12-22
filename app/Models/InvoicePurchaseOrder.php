<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class InvoicePurchaseOrder extends Model
{
    protected $fillable = ['number', 'supplier_id', 'lines', 'intake_started_at', 'marketplace_purchase_id'];

    protected $casts = ['lines' => 'array', 'intake_started_at' => 'datetime', 'staff_opened_at' => 'datetime'];

    public function scopeAwaitingInvoice(Builder $query): void
    {
        $query->whereNotNull('intake_started_at')->doesntHave('invoice');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class, 'purchase_order_id');
    }

    public function marketplacePurchase()
    {
        return $this->belongsTo(PurchaseOrder::class, 'marketplace_purchase_id');
    }
}
