<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceRevision extends Model
{
    protected $fillable = ['user_id', 'snapshot'];

    protected $casts = ['snapshot' => 'array'];
}
