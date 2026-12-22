<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierReply extends Model
{
    protected $fillable = ['user_id', 'sender', 'received_on', 'message', 'path', 'simulated_for_correction_id'];

    protected $casts = ['received_on' => 'date', 'used_at' => 'datetime'];
}
