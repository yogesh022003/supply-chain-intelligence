@extends('invoice-review.layout')
@section('title', $invoice->label)
@if($invoice->status === 'processing')
    @push('head')<meta http-equiv="refresh" content="5">@endpush
@endif
@section('content')
<a class="back-link" href="{{ route('invoices') }}">‹ Invoices</a>
<div class="page-heading">
    <div><div class="title-row"><h1>{{ $invoice->label }}</h1>@include('invoice-review.partials.status', ['status' => $invoice->status])</div>
    <p>{{ $invoice->purchaseOrder->supplier->name }} · @include('invoice-review.partials.order-reference', ['order' => $invoice->purchaseOrder])</p></div>
    @if($invoice->path)<a class="button secondary" href="{{ route('invoices.pdf', $invoice) }}" target="_blank" rel="noopener">Open original PDF ↗</a>@endif
</div>
@if($invoice->submission_source !== 'staff')
    <div class="notice">{{ $invoice->submission_source === 'simulated_supplier' ? 'Submitted by the demo supplier.' : 'Submitted by the supplier through the purchase order link.' }}</div>
@endif
@if($feedback = $invoice->admin_feedback)
    <aside class="notice admin-feedback">
        <strong>Manager feedback</strong>
        <p>{{ $feedback->note }}</p>
        <small>{{ $feedback->user?->name ?? 'Admin' }} · {{ $feedback->created_at->timezone('Asia/Kolkata')->format('j M Y, g:i A') }}</small>
    </aside>
@endif
@if($invoice->status === 'processing')
    <section class="card form-card" aria-live="polite"><h2>Reading the invoice</h2><p>The comparison will appear when processing finishes. This page refreshes automatically.</p></section>
@else
    @if($invoice->processing_note)<div class="notice">{{ $invoice->processing_note }}</div>@endif
    <div class="review-grid">
        <section class="card">
            <div class="section-head"><h2>Line comparison</h2><p>Amounts are in INR before tax.</p></div>
            @if($comparison['issues'])
                <ul class="comparison-issues">
                    @foreach($comparison['issues'] as $issue)<li>{{ $issue }}</li>@endforeach
                </ul>
            @endif
            <div class="table-wrap"><table class="comparison-table">
                <thead><tr><th>Item</th><th>Ordered</th><th>Billed</th><th>Review result</th></tr></thead>
                <tbody>
                @foreach($comparison['rows'] as $row)
                    @php($line = $row['line'])
                    @php($order = $row['order'])
                    <tr>
                        <td><strong>{{ ($line['description'] ?? $order['description'] ?? 'Unreadable item') ?: 'Unreadable item' }}</strong>
                            <small>{{ $line['code'] ?? $order['code'] ?? '' }}</small>
                            @if($invoice->path && !empty($line['page']))
                                <a href="{{ route('invoices.pdf', $invoice) }}#page={{ $line['page'] }}" target="_blank" rel="noopener" data-pdf-page>PDF page {{ $line['page'] }}</a>
                            @endif
                        </td>
                        <td>{{ $order ? $order['quantity'].' × '.\App\Services\Comparison::money(\App\Services\Comparison::cents($order['price'])) : '—' }}</td>
                        <td>{{ $line['quantity'] ?? '—' }}@if(isset($line['price'])) × {{ \App\Services\Comparison::money(\App\Services\Comparison::cents($line['price'])) }}@endif</td>
                        <td>@if($row['notes'])<strong class="attention">{{ implode(' · ', $row['notes']) }}</strong>@if($row['difference'] !== null)<small>{{ \App\Services\Comparison::money($row['difference']) }} difference</small>@endif
                            @else<span class="matched-text">✓ Match</span>@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot><tr>
                    <th>Subtotal</th><th>{{ \App\Services\Comparison::money($comparison['ordered']) }}</th>
                    <th>{{ $comparison['billed'] === null ? '—' : \App\Services\Comparison::money($comparison['billed']) }}</th>
                    <th>{{ $comparison['difference'] === null ? '—' : \App\Services\Comparison::money($comparison['difference']).' difference' }}</th>
                </tr></tfoot>
            </table></div>
        </section>
        @if($invoice->path)
            <section class="card document"><div class="section-head"><h2>Original invoice</h2></div>
                <iframe data-pdf-frame src="{{ route('invoices.pdf', $invoice) }}#view=FitH" title="Original supplier invoice PDF"></iframe>
            </section>
        @endif
    </div>
    @if(auth()->user()->canReviewInvoices() && in_array($invoice->status, ['needs_review', 'matched', 'flagged']))
    <details class="card form-card" id="corrections" @if(old('number') !== null || $errors->has('lines')) open @endif>
        <summary><strong>Fix a PDF reading error</strong></summary>
        <p class="muted workflow-actions">Copy the values printed on the supplier PDF.
            @if(!$comparison['matches'] && in_array($invoice->status, ['needs_review', 'flagged']))
                If the supplier billed the wrong quantity or price, use <a href="#supplier-correction">Supplier correction</a>.
            @endif
        </p>
        <form class="form-stack" method="post" action="{{ route('invoices.correct', $invoice) }}">
            @csrf
            <input type="hidden" name="version" value="{{ $invoice->version }}">
            <label>Invoice number<input name="number" value="{{ old('number', $invoice->number) }}" maxlength="100" required></label>
            <div class="form-grid">
                <label>Invoice supplier<input name="details[supplier]" value="{{ old('details.supplier', $invoice->review_details['supplier'] ?? '') }}" maxlength="150"></label>
                <label>Currency<input name="details[currency]" value="{{ old('details.currency', $invoice->review_details['currency'] ?? '') }}" maxlength="3" pattern="[A-Za-z]{3}" placeholder="INR"></label>
                @foreach(['subtotal' => 'Invoice subtotal', 'tax' => 'Invoice tax', 'total' => 'Invoice total'] as $key => $label)
                <label>{{ $label }}<input name="details[{{ $key }}]" type="number" step="0.01" min="0" value="{{ old('details.'.$key, $invoice->review_details[$key] ?? '') }}"></label>
                @endforeach
            </div>
            <div data-lines>
                @foreach(old('lines', $invoice->lines ?: [[]]) as $i => $line)
                    @include('invoice-review.partials.line-fields', ['invoiceLine' => true])
                @endforeach
            </div>
            <template data-line-template>@include('invoice-review.partials.line-fields', ['invoiceLine' => true, 'i' => '__INDEX__', 'line' => []])</template>
            <button type="button" class="button secondary" data-add-line>＋ Add invoice line</button>
            <label>Correction note<textarea name="note" maxlength="2000" rows="2" required>{{ old('number') !== null ? old('note') : '' }}</textarea></label>
            <button class="button primary">Save PDF reading corrections</button>
        </form>
    </details>
    <section class="card form-card">
        <h2>Record a decision</h2>
        <form class="form-stack" method="post" action="{{ route('invoices.decide', $invoice) }}">
            @csrf
            <input type="hidden" name="version" value="{{ $invoice->version }}">
            <label>Review note<textarea name="note" maxlength="2000" rows="2" required placeholder="Describe what you verified or why supplier follow-up is needed.">{{ old('number') === null ? old('note') : '' }}</textarea></label>
            <div class="actions">
                @if($comparison['matches'])<button class="button primary" name="decision" value="matched">Mark as matched</button>@endif
                <button class="button secondary" name="decision" value="flagged">Flag for follow-up</button>
            </div>
        </form>
    </section>
    @endif
    @include('invoice-review.partials.payment-workflow')
    @if($invoice->extraction)
    <details class="card form-card">
        <summary><strong>Original extraction</strong></summary>
        <pre>{{ json_encode($invoice->extraction, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
    </details>
    @endif
@endif
@include('invoice-review.partials.supplier-workflow')
<section class="card"><div class="section-head"><h2>Review history</h2></div>@include('invoice-review.partials.events')</section>
@endsection
