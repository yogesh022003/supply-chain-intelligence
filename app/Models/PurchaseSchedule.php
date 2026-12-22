<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseSchedule extends Model
{
    protected $fillable = [
        'submission_key', 'request_hash', 'supplier_key', 'supplier_name', 'material',
        'quantity', 'unit_price', 'first_deadline', 'end_date', 'interval_days',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer', 'unit_price' => 'integer', 'interval_days' => 'integer',
            'first_deadline' => 'immutable_date', 'end_date' => 'immutable_date',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }
}
