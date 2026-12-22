<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionDispatchItem extends Model
{
    protected $fillable = ['production_batch_id', 'batch_reference', 'product', 'quantity', 'points_per_unit'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'points_per_unit' => 'integer'];
    }

    public function dispatch(): BelongsTo
    {
        return $this->belongsTo(ProductionDispatch::class, 'production_dispatch_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProductionBatch::class, 'production_batch_id');
    }
}
