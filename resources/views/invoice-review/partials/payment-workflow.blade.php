@if(auth()->user()->canReviewInvoices() && in_array($invoice->status, ['needs_review', 'matched']) && $comparison['matches'] && $invoice->number)
@php($expectedTotal = \App\Services\Comparison::payableTotal($invoice->review_details, $comparison['billed']))
<section class="card form-card">
    <h2>Review and request payment</h2>
    <p class="muted">Verify the amount due against the supplier PDF before sending it to a manager.</p>
    <form method="post" action="{{ route('invoices.payment.request', $invoice) }}" class="form-stack workflow-actions">
        @csrf
        <input type="hidden" name="version" value="{{ $invoice->version }}">
        <div class="form-grid">
            <label>Amount due (₹)<input name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount', $expectedTotal === null ? '' : number_format($expectedTotal / 100, 2, '.', '')) }}" required></label>
            <label>Due date <small>Optional</small><input type="date" name="due_date" value="{{ old('due_date') }}"></label>
        </div>
        <label>Review note<textarea name="note" rows="2" maxlength="2000" required>{{ old('amount') !== null ? old('note') : '' }}</textarea></label>
        <button class="button primary">Mark reviewed and request payment</button>
    </form>
</section>
@endif

@if(in_array($invoice->status, ['ready_to_pay', 'paid']))
<section class="card form-card">
    <h2>{{ $invoice->status === 'paid' ? 'Payment recorded' : 'Ready to pay' }}</h2>
    <dl class="workflow-summary">
        <div><dt>Approved amount</dt><dd>{{ \App\Services\Comparison::money($invoice->payable_cents) }}</dd></div>
        <div><dt>Due date</dt><dd>{{ $invoice->due_date?->format('d M Y') ?? '—' }}</dd></div>
        <div><dt>Reviewed by</dt><dd>{{ $invoice->reviewer?->name ?? '—' }}</dd></div>
        @if($invoice->status === 'paid')
            <div><dt>Payment date</dt><dd>{{ $invoice->payment_date?->format('d M Y') }}</dd></div>
            <div><dt>Payment type</dt><dd>{{ $invoice->payment_method === 'simulation' ? 'Simulated payment' : 'External payment' }}</dd></div>
            <div><dt>Payment reference</dt><dd>{{ $invoice->payment_reference }}</dd></div>
        @endif
    </dl>
    @if($invoice->status === 'ready_to_pay' && auth()->user()->isManager())
        <a class="button primary" href="{{ route('admin.payment.confirm', $invoice) }}">Pay invoice</a>
        <details class="workflow-detail" @if($errors->has('payment_date') || $errors->has('reference')) open @endif>
            <summary>Record external payment</summary>
            <form method="post" action="{{ route('admin.payment.record', $invoice) }}" class="form-stack">
                @csrf
                <input type="hidden" name="version" value="{{ $invoice->version }}">
                <div class="form-grid">
                    <label>Payment date<input name="payment_date" type="date" max="{{ now('Asia/Kolkata')->format('Y-m-d') }}" value="{{ old('payment_date') }}" required></label>
                    <label>Payment reference<input name="reference" value="{{ old('reference') }}" maxlength="150" required></label>
                </div>
                <button class="button primary">Record payment</button>
            </form>
        </details>
        <details class="workflow-detail">
            <summary>Return to review</summary>
            <form method="post" action="{{ route('admin.payment.return', $invoice) }}" class="form-stack">
                @csrf
                <input type="hidden" name="version" value="{{ $invoice->version }}">
                <label>Reason<textarea name="note" maxlength="2000" rows="2" required></textarea></label>
                <button class="button secondary">Return to invoice review</button>
            </form>
        </details>
    @endif
</section>
@endif
