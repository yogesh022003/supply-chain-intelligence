<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReviewEvent extends Model
{
    public const PAYMENT_REQUESTED = 'Reviewed and requested payment';

    public const RETURNED_TO_REVIEW = 'Returned to review';

    protected $fillable = ['user_id', 'action', 'note', 'changes'];

    protected $casts = ['changes' => 'array'];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
