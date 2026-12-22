<?php

namespace App\Jobs;

use App\Models\Invoice;
use App\Services\DemoInvoiceLines;
use App\Services\InvoicePdf;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Random\Randomizer;
use Throwable;

class GenerateMarketplaceInvoice implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 75;

    public function __construct(public int $invoiceId) {}

    public function handle(): void
    {
        $invoice = Invoice::findOrFail($this->invoiceId);
        if ($invoice->status !== 'processing' || $invoice->version !== 0) {
            return;
        }
        if ($invoice->path) {
            ExtractInvoice::dispatch($invoice->id);

            return;
        }
        $order = $invoice->purchaseOrder;
        $number = $invoice->number;
        $billedLines = DemoInvoiceLines::generate($order->lines, new Randomizer);
        $pdf = InvoicePdf::render('invoice-review.pdf.simulated-supplier-revision', compact('order', 'number', 'billedLines'));
        $path = 'invoices/marketplace-'.Str::uuid().'.pdf';
        abort_unless(Storage::disk('local')->put($path, $pdf), 500, 'Could not save the demo invoice PDF.');
        try {
            $saved = DB::transaction(function () use ($path): bool {
                $updated = Invoice::whereKey($this->invoiceId)->where('status', 'processing')->where('version', 0)
                    ->whereNull('path')->update(['path' => $path]);
                if ($updated) {
                    ExtractInvoice::dispatch($this->invoiceId)->afterCommit();
                }

                return (bool) $updated;
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }
        if (! $saved) {
            Storage::disk('local')->delete($path);
        }
    }

    public function failed(Throwable $error): void
    {
        Invoice::whereKey($this->invoiceId)->where('version', 0)->where('status', 'processing')->update([
            'status' => 'needs_review', 'processing_note' => 'Demo PDF generation failed. Enter invoice fields manually or request a supplier correction.',
            'version' => 1,
        ]);
    }
}
