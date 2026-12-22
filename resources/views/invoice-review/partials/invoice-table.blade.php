<div class="table-wrap">
<table class="invoice-list-table">
    <thead><tr><th>Invoice</th><th class="invoice-secondary">Supplier</th><th class="invoice-secondary">Purchase order</th><th>Status</th><th class="invoice-secondary">Difference</th><th><span class="sr-only">Action</span></th></tr></thead>
    <tbody>
    @forelse($invoices as $invoice)
        @php($difference = \App\Services\Comparison::run($invoice->purchaseOrder->lines, $invoice->lines ?? [], $invoice->review_details)['difference'])
        <tr>
            <td class="invoice-label">
                <a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->label }}</a>
                <details class="invoice-mobile-details">
                    <summary>Details</summary>
                    <small>{{ $invoice->purchaseOrder->supplier->name }}</small>
                    <small>@include('invoice-review.partials.order-reference', ['order' => $invoice->purchaseOrder])</small>
                    <small>{{ $difference === null ? 'Difference pending' : \App\Services\Comparison::money($difference).' difference' }}</small>
                </details>
            </td>
            <td class="invoice-secondary">{{ $invoice->purchaseOrder->supplier->name }}</td>
            <td class="invoice-secondary">@include('invoice-review.partials.order-reference', ['order' => $invoice->purchaseOrder])</td>
            <td>
                <div class="invoice-statuses">
                    @include('invoice-review.partials.status', ['status' => $invoice->status])
                    @if($invoice->isNewSupplierSubmission())<span class="status intake-new">New</span>@endif
                    @if($invoice->admin_feedback)<span class="status admin-feedback-badge">Manager feedback</span>@endif
                </div>
            </td>
            <td class="amount invoice-secondary">{{ $difference === null ? '—' : \App\Services\Comparison::money($difference) }}</td>
            <td class="align-right"><a class="button compact {{ $invoice->status === 'needs_review' ? 'primary' : 'quiet' }}" href="{{ route('invoices.show', $invoice) }}">{{ $invoice->status === 'needs_review' ? 'Review' : 'View' }}</a></td>
        </tr>
    @empty
        <tr><td colspan="6" class="empty">No invoices to show.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
