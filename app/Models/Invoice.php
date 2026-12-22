<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    public const STATUSES = ['needs_review' => 'Needs review', 'processing' => 'Processing', 'matched' => 'Matched', 'flagged' => 'Flagged',
        'awaiting_supplier' => 'Awaiting supplier', 'ready_to_pay' => 'Ready to pay', 'paid' => 'Paid',
    ];

    protected $fillable = ['purchase_order_id', 'number', 'path', 'status', 'extraction', 'lines', 'processing_note', 'submission_source'];

    protected $casts = ['extraction' => 'array', 'lines' => 'array', 'details' => 'array', 'reviewed_at' => 'datetime', 'due_date' => 'date', 'payment_date' => 'date', 'review_opened_at' => 'datetime'];

    public function getReviewDetailsAttribute(): array
    {
        return $this->details ?? collect($this->extraction)->only(['supplier', 'currency', 'subtotal', 'tax', 'total'])->all();
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(InvoicePurchaseOrder::class);
    }

    public function events()
    {
        return $this->hasMany(ReviewEvent::class);
    }

    public function latestPaymentReview()
    {
        return $this->hasOne(ReviewEvent::class)->ofMany(['id' => 'max'], fn ($query) => $query
            ->whereIn('action', [ReviewEvent::PAYMENT_REQUESTED, ReviewEvent::RETURNED_TO_REVIEW]));
    }

    public function getAdminFeedbackAttribute(): ?ReviewEvent
    {
        $event = $this->latestPaymentReview;

        return $event?->action === ReviewEvent::RETURNED_TO_REVIEW ? $event : null;
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function revisions()
    {
        return $this->hasMany(InvoiceRevision::class);
    }

    public function supplierReplies()
    {
        return $this->hasMany(SupplierReply::class);
    }

    public function canLogSupplierReply(): bool
    {
        return in_array($this->status, ['flagged', 'awaiting_supplier'], true)
            || $this->supplierCorrections()->whereNotNull('sent_at')->exists();
    }

    public function supplierCorrections()
    {
        return $this->hasMany(SupplierCorrection::class);
    }

    public function scopePrioritizeNewSupplierInvoices(Builder $query): void
    {
        $query->orderByRaw("case when submission_source != 'staff' and review_opened_at is null then 0 else 1 end");
    }

    public function isNewSupplierSubmission(): bool
    {
        return $this->submission_source !== 'staff' && $this->review_opened_at === null;
    }

    public function getLabelAttribute(): string
    {
        return $this->number ?: 'Upload #'.$this->id;
    }
}
