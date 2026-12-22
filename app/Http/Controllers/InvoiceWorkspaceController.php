<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoicePurchaseOrder;
use App\Models\ReviewEvent;
use App\Services\Comparison;
use App\Services\InvoiceIntake;
use App\Services\InvoiceTransition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InvoiceWorkspaceController extends Controller
{
    public function dashboard()
    {
        $counts = Invoice::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $invoices = Invoice::with('purchaseOrder.supplier', 'latestPaymentReview')
            ->prioritizeNewSupplierInvoices()
            ->orderByRaw("case status when 'needs_review' then 0 when 'processing' then 1 else 2 end")
            ->latest('updated_at')->latest('id')->limit(5)->get();

        return view('invoice-review.dashboard', [
            'counts' => $counts,
            'invoices' => $invoices,
            'events' => ReviewEvent::with('invoice', 'user')->latest('id')->limit(3)->get(),
        ]);
    }

    public function invoices(Request $request)
    {
        $filter = $request->validate(['status' => ['nullable', Rule::in(array_keys(Invoice::STATUSES))]])['status'] ?? null;
        $invoices = Invoice::with('purchaseOrder.supplier', 'latestPaymentReview')->when($filter, fn ($query) => $query->where('status', $filter))
            ->prioritizeNewSupplierInvoices()->latest('id')->paginate(20)->withQueryString();

        return view('invoice-review.invoices', compact('invoices', 'filter'));
    }

    public function upload()
    {
        return view('invoice-review.upload', ['orders' => InvoicePurchaseOrder::with('supplier')->doesntHave('invoice')->latest('id')->get()]);
    }

    public function storeInvoice(Request $request, InvoiceIntake $intake)
    {
        $data = $request->validate([
            'purchase_order_id' => 'required|exists:invoice_purchase_orders,id|unique:invoices',
            'pdf' => 'required|file|mimes:pdf|max:10240',
        ]);
        $order = InvoicePurchaseOrder::findOrFail($data['purchase_order_id']);
        $invoice = $intake->submit($order, $data['pdf'], 'staff', $request->user()->id);

        return redirect()->route('invoices.show', $invoice)->with('notice', 'Invoice uploaded.');
    }

    public function review(Request $request, Invoice $invoice)
    {
        if ($invoice->isNewSupplierSubmission() && $request->isMethod('GET')
            && ! str_contains($request->header('Sec-Purpose', '').' '.$request->header('Purpose', ''), 'prefetch')) {
            Invoice::whereKey($invoice->id)->whereNull('review_opened_at')->toBase()->update(['review_opened_at' => now()]);
            $invoice->refresh();
        }

        $invoice->load('purchaseOrder.supplier', 'reviewer', 'latestPaymentReview.user');
        $comparison = Comparison::run($invoice->purchaseOrder->lines, $invoice->lines ?? [], $invoice->review_details);
        $events = $invoice->events()->with('user')->latest('id')->get();

        $requests = $invoice->supplierCorrections()->latest('id')->get();
        $revisions = $invoice->revisions()->latest('id')->get();

        $replies = $invoice->supplierReplies()->orderByDesc('received_on')->latest('id')->get();

        return view('invoice-review.review', compact('invoice', 'comparison', 'events', 'requests', 'revisions', 'replies'));
    }

    public function pdf(Invoice $invoice)
    {
        abort_unless($invoice->path && Storage::disk('local')->exists($invoice->path), 404);

        return response()->file(Storage::disk('local')->path($invoice->path), [
            'Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function correct(Request $request, Invoice $invoice)
    {
        $max = count($invoice->purchaseOrder->lines) - 1;
        $data = $request->validate([
            'version' => 'required|integer|min:0',
            'number' => 'required|string|max:100',
            'note' => 'required|string|max:2000',
            'lines' => 'required|array|min:1|max:100',
            'lines.*' => 'array:code,description,quantity,price,match,page',
            'lines.*.code' => 'nullable|string|max:80',
            'lines.*.description' => 'required|string|max:250',
            'lines.*.quantity' => 'nullable|integer|min:0|max:1000000',
            'lines.*.price' => 'nullable|numeric|decimal:0,2|min:0|max:100000000',
            'lines.*.match' => "nullable|integer|min:-1|max:$max",
            'lines.*.page' => 'nullable|integer|min:1|max:10000',
            'details' => 'sometimes|array:supplier,currency,subtotal,tax,total',
            'details.supplier' => 'nullable|string|max:150',
            'details.currency' => 'nullable|string|regex:/^[A-Za-z]{3}$/',
            'details.subtotal' => 'nullable|numeric|decimal:0,2|min:0|max:1e16',
            'details.tax' => 'nullable|numeric|decimal:0,2|min:0|max:1e16',
            'details.total' => 'nullable|numeric|decimal:0,2|min:0|max:1e16',
        ]);
        $lines = array_values($data['lines']);
        $details = array_replace($invoice->review_details, $data['details'] ?? []);

        DB::transaction(function () use ($request, $invoice, $data, $lines, $details) {
            InvoiceTransition::update($invoice, $data['version'], ['needs_review', 'matched', 'flagged'], [
                'number' => $data['number'], 'lines' => json_encode($lines, JSON_THROW_ON_ERROR), 'status' => 'needs_review',
                'details' => json_encode($details, JSON_THROW_ON_ERROR),
            ]);
            $invoice->events()->create([
                'user_id' => $request->user()->id, 'action' => 'Corrected invoice data', 'note' => $data['note'],
                'changes' => [
                    'before' => ['number' => $invoice->number, 'lines' => $invoice->lines, 'details' => $invoice->review_details],
                    'after' => ['number' => $data['number'], 'lines' => $lines, 'details' => $details],
                ],
            ]);
        });

        return redirect()->route('invoices.show', $invoice)->with('notice', 'Corrections saved. Comparison updated.');
    }

    public function decide(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'version' => 'required|integer|min:0', 'decision' => 'required|in:matched,flagged', 'note' => 'required|string|max:2000',
        ]);
        $comparison = Comparison::run($invoice->purchaseOrder->lines, $invoice->lines ?? [], $invoice->review_details);
        if ($data['decision'] === 'matched' && ! $comparison['matches']) {
            throw ValidationException::withMessages(['decision' => 'Resolve the comparison differences before marking the invoice as matched.']);
        }

        DB::transaction(function () use ($request, $invoice, $data) {
            InvoiceTransition::update($invoice, $data['version'], ['needs_review', 'matched', 'flagged'], ['status' => $data['decision']]);
            $invoice->events()->create([
                'user_id' => $request->user()->id,
                'action' => $data['decision'] === 'matched' ? 'Marked as matched' : 'Flagged for follow-up',
                'note' => $data['note'],
            ]);
        });

        return redirect()->route('invoices.show', $invoice)->with('notice', 'Review decision saved.');
    }

    public function history()
    {
        $events = ReviewEvent::with('invoice', 'user')->latest('id')->paginate(25);

        return view('invoice-review.history', compact('events'));
    }
}
