<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierCorrection extends Model
{
    protected $fillable = ['user_id', 'invoice_version', 'recipient', 'subject', 'body', 'expected_lines', 'note', 'sent_at'];

    protected $casts = ['expected_lines' => 'array', 'sent_at' => 'datetime'];

    public function getMailLinkAttribute(): string
    {
        return 'mailto:'.str_replace('%40', '@', rawurlencode($this->recipient)).'?'.http_build_query(['subject' => $this->subject, 'body' => $this->body], '', '&', PHP_QUERY_RFC3986);
    }
}
