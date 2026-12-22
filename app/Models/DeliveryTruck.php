<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryTruck extends Model
{
    public const PRODUCT_POINTS = ['Cabinets' => 10, 'Desks' => 5, 'Chairs' => 2];

    protected $fillable = ['delivery_partner_id', 'code', 'capacity_points'];

    protected function casts(): array
    {
        return ['capacity_points' => 'integer'];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(DeliveryPartner::class, 'delivery_partner_id');
    }

    public function capacities(): array
    {
        return array_map(fn (int $points): int => intdiv($this->capacity_points, $points), self::PRODUCT_POINTS);
    }
}
