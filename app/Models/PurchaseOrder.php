<?php

namespace App\Models;

use App\Services\MarketplaceInvoiceBridge;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PurchaseOrder extends Model
{
    protected static function booted(): void
    {
        static::created(function (self $order): void {
            app(MarketplaceInvoiceBridge::class)->link($order);
        });
    }

    public function invoiceOrder(): HasOne
    {
        return $this->hasOne(InvoicePurchaseOrder::class, 'marketplace_purchase_id');
    }

    public function getPaymentDoneAttribute(): bool
    {
        return $this->invoiceOrder?->invoice?->status === 'paid';
    }

    protected $fillable = [
        'submission_key', 'request_hash', 'purchase_schedule_id', 'supplier_key',
        'supplier_name', 'material', 'quantity', 'unit_price', 'total_amount', 'delivery_deadline',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'integer',
            'total_amount' => 'integer',
            'delivery_deadline' => 'immutable_date',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(PurchaseSchedule::class, 'purchase_schedule_id');
    }
}
