<?php

namespace App\Services;

use App\Jobs\ExtractInvoice;
use App\Jobs\GenerateMarketplaceInvoice;
use App\Models\Invoice;
use App\Models\InvoicePurchaseOrder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Random\Randomizer;

class InvoiceIntake
{
    public function submitMarketplaceDemo(InvoicePurchaseOrder $order): Invoice
    {
        $invoice = Invoice::create([
            'purchase_order_id' => $order->id, 'status' => 'processing',
            'number' => 'DEMO-INV-'.$order->number, 'submission_source' => 'simulated_supplier',
            'processing_note' => 'Demo supplier invoice queued for generation and review.',
        ]);
        $invoice->events()->create(['action' => 'Demo supplier invoice sent from SCGence Marketplace']);
        GenerateMarketplaceInvoice::dispatch($invoice->id)->afterCommit();

        return $invoice;
    }

    public static function demoEnabled(): bool
    {
        return app()->environment('local') && config('invoices.demo_auto_supplier_invoice') === true;
    }

    public function submit(InvoicePurchaseOrder $order, UploadedFile $pdf, string $source, ?int $userId = null): Invoice
    {
        $path = $pdf->store('invoices', 'local');
        abort_unless($path, 500, 'Could not save the PDF.');

        return $this->accept($order, $path, $source, $userId);
    }

    public function submitDemo(InvoicePurchaseOrder $order): Invoice
    {
        $number = 'DEMO-INV-'.$order->number;
        $billedLines = DemoInvoiceLines::generate($order->lines, new Randomizer);
        $pdf = InvoicePdf::render('invoice-review.pdf.simulated-supplier-revision', compact('order', 'number', 'billedLines'));
        $path = 'invoices/demo-submission-'.Str::uuid().'.pdf';
        abort_unless(Storage::disk('local')->put($path, $pdf), 500, 'Could not save the demo supplier PDF.');

        return $this->accept($order, $path, 'simulated_supplier', number: $number);
    }

    private function accept(InvoicePurchaseOrder $order, string $path, string $source, ?int $userId = null, ?string $number = null): Invoice
    {
        try {
            return DB::transaction(function () use ($order, $path, $source, $userId, $number) {
                $invoice = Invoice::create([
                    'purchase_order_id' => $order->id, 'path' => $path, 'status' => 'processing',
                    'submission_source' => $source, 'number' => $number,
                ]);
                $invoice->events()->create([
                    'user_id' => $userId,
                    'action' => match ($source) {
                        'supplier' => 'Supplier submitted invoice',
                        'simulated_supplier' => 'Demo supplier submitted invoice',
                        default => 'Uploaded invoice',
                    },
                ]);
                ExtractInvoice::dispatch($invoice->id)->afterCommit();

                return $invoice;
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($path);
            if ($error instanceof UniqueConstraintViolationException && $order->invoice()->exists()) {
                throw ValidationException::withMessages(['pdf' => 'An invoice has already been submitted for this order.']);
            }
            throw $error;
        }
    }
}
