<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DeliveryPartner extends Model
{
    protected $fillable = ['code', 'name', 'phone'];

    public function truck(): HasOne
    {
        return $this->hasOne(DeliveryTruck::class);
    }
}
