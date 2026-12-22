<?php

namespace App\Jobs;

use App\Models\Invoice;
use App\Services\InvoiceExtractor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ExtractInvoice implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 75;

    public function __construct(public int $invoiceId, public int $invoiceVersion = 0) {}

    public function handle(InvoiceExtractor $extractor): void
    {
        $invoice = Invoice::findOrFail($this->invoiceId);
        if ($invoice->status !== 'processing' || $invoice->version !== $this->invoiceVersion) {
            return;
        }

        $result = $extractor->read(Storage::disk('local')->path($invoice->path));
        $this->complete($result['data'], $result['note']);
    }

    public function failed(Throwable $error): void
    {
        $this->complete([], 'Extraction failed. Open the PDF and enter the invoice lines manually.');
    }

    private function complete(array $data, ?string $note): void
    {
        DB::transaction(function () use ($data, $note) {
            $updated = Invoice::whereKey($this->invoiceId)->where('status', 'processing')->where('version', $this->invoiceVersion)->update([
                'number' => $data['number'] ?? null,
                'lines' => json_encode($data['lines'] ?? [], JSON_THROW_ON_ERROR),
                'extraction' => json_encode($data, JSON_THROW_ON_ERROR),
                'status' => 'needs_review',
                'processing_note' => $note,
                'version' => DB::raw('version + 1'),
            ]);

            if ($updated) {
                Invoice::findOrFail($this->invoiceId)->events()->create([
                    'action' => 'Ready for review', 'note' => $note,
                ]);
            }
        });
    }
}
