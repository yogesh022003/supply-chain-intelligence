<?php

namespace App\Services;

use App\Models\Invoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceTransition
{
    public static function update(Invoice $invoice, int $version, array $allowedStatuses, array $values): void
    {
        $updated = Invoice::whereKey($invoice->id)->where('version', $version)->whereIn('status', $allowedStatuses)
            ->update($values + ['version' => DB::raw('version + 1')]);

        if (! $updated) {
            throw ValidationException::withMessages(['version' => 'The invoice changed or this action is unavailable. Refresh the invoice before continuing.']);
        }
    }
}
