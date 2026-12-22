<?php

namespace App\Http\Controllers;

use App\Jobs\ExtractInvoice;
use App\Models\Invoice;
use App\Models\ReviewEvent;
use App\Models\SupplierReply;
use App\Services\Comparison;
use App\Services\InvoicePdf;
use App\Services\InvoiceTransition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InvoiceWorkflowController extends Controller
{
    public function draft(Request $request, Invoice $invoice)
    {
        $order = $invoice->purchaseOrder;
        $data = $request->validate([
            'version' => 'required|integer|min:0',
            'recipient' => 'required|email:rfc|max:254',
            'note' => 'required|string|max:1200',
            'expected' => 'required|array|size:'.count($order->lines),
            'expected.*' => 'required|array:quantity,price',
            'expected.*.quantity' => 'required|integer|min:0|max:1000000',
            'expected.*.price' => 'required|numeric|decimal:0,2|min:0|max:100000000',
        ]);
        if (array_keys($data['expected']) !== array_keys($order->lines)) {
            throw ValidationException::withMessages(['expected' => 'Provide expected values for each purchase order line.']);
        }
        $diff = Comparison::run($order->lines, $invoice->lines ?? [], $invoice->review_details);
        if ($diff['matches']) {
            throw ValidationException::withMessages(['expected' => 'The invoice matches its purchase order.']);
        }

        $expected = [];
        $lines = [];
        $expectedTotal = 0;
        foreach ($order->lines as $index => $line) {
            $agreed = array_replace($line, $data['expected'][$index]);
            $expected[] = $agreed;
            $expectedTotal += $agreed['quantity'] * Comparison::cents($agreed['price']);
            $lines[] = $agreed['code'].' · '.$agreed['description'].': '.$this->formatLine($agreed);
        }
        $billed = [];
        foreach ($invoice->lines ?? [] as $line) {
            $billed[] = ($line['code'] ?? 'Uncoded').' · '.($line['description'] ?? 'Invoice item').': '.$this->formatLine($line);
        }

        $subject = 'Corrected invoice requested for '.$invoice->label.' ('.$order->number.')';
        $body = "Hello,\n\nPlease review invoice ".$invoice->label.' against '.$order->number." and issue a revised invoice.\n\n".
            "Expected items:\n".implode("\n", $lines)."\nExpected pre-tax subtotal: ".Comparison::money($expectedTotal)."\n\n".
            "Billed items:\n".($billed ? implode("\n", $billed) : 'Please see the original invoice.')."\n".
            ($diff['billed'] === null ? '' : 'Billed line subtotal: '.Comparison::money($diff['billed']).
                "\nPre-tax difference: ".Comparison::money($diff['billed'] - $expectedTotal)."\n").
            "\nReview note: ".$data['note']."\n\nThank you.";

        DB::transaction(function () use ($invoice, $request, $data, $expected, $subject, $body) {
            InvoiceTransition::update($invoice, $data['version'], ['needs_review', 'flagged'], ['status' => 'flagged']);
            $invoice->supplierCorrections()->create([
                'user_id' => $request->user()->id, 'invoice_version' => $data['version'] + 1, 'recipient' => $data['recipient'],
                'subject' => $subject, 'body' => $body, 'expected_lines' => $expected, 'note' => $data['note'],
            ]);
            $invoice->events()->create(['user_id' => $request->user()->id, 'action' => 'Prepared supplier correction request', 'note' => $data['note']]);
        });

        return redirect()->route('invoices.show', $invoice)->with('notice', 'Preview the proposed correction PDF, then send it to the supplier and record it as sent.');
    }

    public function proposedPdf(Request $request, Invoice $invoice, int $correction)
    {
        $draft = $invoice->supplierCorrections()->findOrFail($correction);
        $order = $invoice->purchaseOrder;
        $pdf = InvoicePdf::render('invoice-review.pdf.supplier-correction', compact('draft', 'order'));

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="proposed-invoice-correction-'.$draft->id.'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function recordSent(Request $request, Invoice $invoice)
    {
        $version = $request->validate(['version' => 'required|integer|min:0'])['version'];
        $draft = $invoice->supplierCorrections()->where('invoice_version', $version)->whereNull('sent_at')->firstOrFail();

        DB::transaction(function () use ($invoice, $request, $draft, $version) {
            InvoiceTransition::update($invoice, $version, ['flagged'], ['status' => 'awaiting_supplier']);
            $draft->update(['sent_at' => now()]);
            $invoice->events()->create([
                'user_id' => $request->user()->id, 'action' => 'Recorded supplier correction email as sent', 'note' => 'Recipient: '.$draft->recipient,
            ]);
        });

        return redirect()->route('invoices.show', $invoice)->with('notice', 'Correction request recorded as sent.');
    }

    public function simulateReply(Request $request, Invoice $invoice)
    {
        abort_unless(app()->environment('local'), 404);
        $version = $request->validate(['version' => 'required|integer|min:0'])['version'];
        $draft = $invoice->supplierCorrections()->whereNotNull('sent_at')->latest('id')->firstOrFail();
        if ($invoice->status !== 'awaiting_supplier' || $invoice->supplierReplies()->where('simulated_for_correction_id', $draft->id)->exists()) {
            throw ValidationException::withMessages(['reply' => 'A simulated reply can only be added once to a sent correction request while awaiting a reply.']);
        }

        $order = $invoice->purchaseOrder;
        $number = 'DEMO-R-'.$draft->id;
        $pdf = InvoicePdf::render('invoice-review.pdf.simulated-supplier-revision', compact('invoice', 'order', 'draft', 'number'));
        $path = 'invoices/simulated-reply-'.Str::uuid().'.pdf';
        abort_unless(Storage::disk('local')->put($path, $pdf), 500, 'Could not save the simulated attachment.');

        try {
            DB::transaction(function () use ($request, $invoice, $version, $draft, $path) {
                InvoiceTransition::update($invoice, $version, ['awaiting_supplier'], []);
                $invoice->supplierReplies()->create([
                    'user_id' => $request->user()->id,
                    'simulated_for_correction_id' => $draft->id,
                    'sender' => $draft->recipient,
                    'received_on' => now('Asia/Kolkata')->toDateString(),
                    'message' => "Hello,\n\nThank you for flagging the differences. We've attached a revised invoice using the quantities and unit prices in your correction request.\n\nRegards,\nAccounts",
                    'path' => $path,
                ]);
                $invoice->events()->create(['user_id' => $request->user()->id, 'action' => 'Generated simulated supplier reply']);
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }

        return redirect()->to(route('invoices.show', $invoice).'#supplier-replies')->with('notice', 'Simulated supplier reply added.');
    }

    public function logReply(Request $request, Invoice $invoice)
    {
        abort_unless($invoice->canLogSupplierReply(), 409, 'Flag the invoice or send a correction request before adding a supplier reply.');
        $data = $request->validate([
            'sender' => 'required|email:rfc|max:254',
            'received_on' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Kolkata')->toDateString(),
            'message' => 'required|string|max:10000',
            'attachment' => 'nullable|file|mimes:pdf|max:10240',
        ]);
        $path = $request->file('attachment')?->store('invoices', 'local');
        abort_if($path === false, 500, 'Could not save the attachment.');

        try {
            DB::transaction(function () use ($request, $invoice, $data, $path) {
                $invoice->supplierReplies()->create([
                    'user_id' => $request->user()->id, 'sender' => $data['sender'], 'received_on' => $data['received_on'],
                    'message' => $data['message'], 'path' => $path,
                ]);
                $invoice->events()->create([
                    'user_id' => $request->user()->id, 'action' => 'Logged supplier reply', 'note' => $data['sender'],
                ]);
            });
        } catch (\Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }

        return redirect()->to(route('invoices.show', $invoice).'#supplier-replies')->with('notice', 'Supplier reply saved.');
    }

    public function replyPdf(Invoice $invoice, int $reply)
    {
        return $this->privatePdf($invoice->supplierReplies()->findOrFail($reply)->path);
    }

    public function useReply(Request $request, Invoice $invoice, int $reply)
    {
        $version = $request->validate(['version' => 'required|integer|min:0'])['version'];
        $entry = $invoice->supplierReplies()->findOrFail($reply);
        abort_unless($entry->path && Storage::disk('local')->exists($entry->path), 404);
        $this->activateRevision($request, $invoice, $version, $entry->path, $entry);

        return redirect()->route('invoices.show', $invoice)->with('notice', 'Supplier attachment queued for comparison.');
    }

    public function uploadRevision(Request $request, Invoice $invoice)
    {
        $data = $request->validate(['version' => 'required|integer|min:0', 'pdf' => 'required|file|mimes:pdf|max:10240']);
        $path = $request->file('pdf')->store('invoices', 'local');
        abort_unless($path, 500, 'Could not save the PDF.');

        try {
            $this->activateRevision($request, $invoice, $data['version'], $path);
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }

        return redirect()->route('invoices.show', $invoice)->with('notice', 'Revised invoice uploaded and queued for comparison.');
    }

    private function activateRevision(Request $request, Invoice $invoice, int $version, string $path, ?SupplierReply $reply = null): void
    {
        DB::transaction(function () use ($request, $invoice, $version, $path, $reply) {
            InvoiceTransition::update($invoice, $version, ['awaiting_supplier', 'flagged'], [
                'status' => 'processing', 'path' => $path, 'number' => null, 'lines' => null,
                'extraction' => null, 'details' => null, 'processing_note' => null,
                'payable_cents' => null, 'reviewed_by' => null, 'reviewed_at' => null, 'due_date' => null,
            ]);
            if ($reply && ! SupplierReply::whereKey($reply->id)->whereNull('used_at')->update(['used_at' => now()])) {
                throw ValidationException::withMessages(['attachment' => 'This attachment has already been used as a revision.']);
            }
            $invoice->revisions()->create([
                'user_id' => $request->user()->id,
                'snapshot' => $invoice->only(['number', 'path', 'status', 'extraction', 'lines', 'details', 'processing_note']),
            ]);
            $invoice->events()->create([
                'user_id' => $request->user()->id,
                'action' => $reply ? 'Used supplier reply as revised invoice' : 'Uploaded revised supplier invoice',
                'note' => 'Previous invoice: '.$invoice->label,
            ]);
            ExtractInvoice::dispatch($invoice->id, $version + 1)->afterCommit();
        });
    }

    public function archivedPdf(Invoice $invoice, int $revision)
    {
        return $this->privatePdf($invoice->revisions()->findOrFail($revision)->snapshot['path'] ?? null);
    }

    private function privatePdf(?string $path)
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function requestPayment(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'version' => 'required|integer|min:0',
            'amount' => 'required|numeric|decimal:0,2|min:0.01|max:10000000000000000',
            'due_date' => 'nullable|date_format:Y-m-d',
            'note' => 'required|string|max:2000',
        ]);
        $comparison = Comparison::run($invoice->purchaseOrder->lines, $invoice->lines ?? [], $invoice->review_details);
        if (! $comparison['matches'] || ! $invoice->number) {
            throw ValidationException::withMessages(['amount' => 'Resolve the invoice differences and verify the invoice number before requesting payment.']);
        }
        $amount = Comparison::cents($data['amount']);
        $total = Comparison::payableTotal($invoice->review_details, $comparison['billed']);
        if ($total !== null && $amount !== $total) {
            throw ValidationException::withMessages(['amount' => 'The payable amount must match the invoice total, including any verified tax.']);
        }
        if ($amount < $comparison['billed']) {
            throw ValidationException::withMessages(['amount' => 'The payable amount cannot be below the verified pre-tax subtotal.']);
        }

        DB::transaction(function () use ($request, $invoice, $data, $amount) {
            InvoiceTransition::update($invoice, $data['version'], ['needs_review', 'matched'], [
                'status' => 'ready_to_pay', 'payable_cents' => $amount, 'due_date' => $data['due_date'] ?? null,
                'reviewed_by' => $request->user()->id, 'reviewed_at' => now(),
            ]);
            $invoice->events()->create([
                'user_id' => $request->user()->id, 'action' => ReviewEvent::PAYMENT_REQUESTED,
                'note' => $data['note'], 'changes' => ['approved_amount' => Comparison::money($amount), 'due_date' => $data['due_date'] ?? null],
            ]);
        });

        return redirect()->route('invoices.show', $invoice)->with('notice', 'Invoice moved to the manager payment queue.');
    }

    public function confirmPayment(Invoice $invoice)
    {
        abort_unless($invoice->status === 'ready_to_pay' && $invoice->payable_cents > 0, 409, 'The invoice is no longer ready to pay.');
        $invoice->load('purchaseOrder.supplier');

        return view('invoice-review.admin.payment', compact('invoice'));
    }

    public function simulatePayment(Request $request, Invoice $invoice)
    {
        $version = $request->validate(['version' => 'required|integer|min:0'])['version'];
        abort_unless($invoice->payable_cents > 0, 409, 'The invoice has no approved amount due.');

        $this->completePayment(
            $request, $invoice, $version, now('Asia/Kolkata')->toDateString(), 'SIM-'.Str::ulid(), 'simulation',
        );

        return redirect()->route('invoices.show', $invoice)->with('notice', 'Simulated payment complete. Invoice marked as paid.');
    }

    public function recordPayment(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'version' => 'required|integer|min:0',
            'payment_date' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Kolkata')->format('Y-m-d'),
            'reference' => 'required|string|max:150',
        ]);

        $this->completePayment($request, $invoice, $data['version'], $data['payment_date'], $data['reference'], 'external');

        return redirect()->route('invoices.show', $invoice)->with('notice', 'External payment recorded.');
    }

    private function completePayment(Request $request, Invoice $invoice, int $version, string $date, string $reference, string $method): void
    {
        DB::transaction(function () use ($request, $invoice, $version, $date, $reference, $method) {
            InvoiceTransition::update($invoice, $version, ['ready_to_pay'], [
                'status' => 'paid', 'payment_date' => $date, 'payment_reference' => $reference, 'payment_method' => $method,
            ]);
            $invoice->events()->create([
                'user_id' => $request->user()->id,
                'action' => $method === 'simulation' ? 'Completed simulated payment' : 'Recorded external payment',
                'note' => $reference,
                'changes' => ['payment_date' => $date, 'amount' => Comparison::money($invoice->payable_cents)],
            ]);
        });
    }

    public function returnToReview(Request $request, Invoice $invoice)
    {
        $data = $request->validate(['version' => 'required|integer|min:0', 'note' => 'required|string|max:2000']);

        DB::transaction(function () use ($request, $invoice, $data) {
            InvoiceTransition::update($invoice, $data['version'], ['ready_to_pay'], [
                'status' => 'needs_review', 'payable_cents' => null, 'due_date' => null, 'reviewed_by' => null, 'reviewed_at' => null,
            ]);
            $invoice->events()->create(['user_id' => $request->user()->id, 'action' => ReviewEvent::RETURNED_TO_REVIEW, 'note' => $data['note']]);
        });

        return redirect()->route('invoices.show', $invoice)->with('notice', 'Invoice returned to staff review.');
    }

    private function formatLine(array $line): string
    {
        return ($line['quantity'] ?? 'Unknown quantity').' × '.(isset($line['price']) ? Comparison::money(Comparison::cents($line['price'])) : 'Unknown unit price');
    }
}
