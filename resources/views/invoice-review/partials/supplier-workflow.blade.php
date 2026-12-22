@if(auth()->user()->canReviewInvoices() && in_array($invoice->status, ['needs_review', 'flagged', 'awaiting_supplier']) && (!$comparison['matches'] || $requests->isNotEmpty()))
<section class="card form-card" id="supplier-correction">
    <h2>Supplier correction</h2>
    @php($draft = $requests->first())
    @if($draft && ($draft->invoice_version === $invoice->version || $invoice->status === 'awaiting_supplier'))
        <p><strong>{{ $draft->sent_at ? 'Sent to' : 'Draft for' }} {{ $draft->recipient }}</strong></p>
        <p>{{ $draft->subject }}</p>
        <details class="workflow-detail" open>
            <summary>Preview proposed correction PDF</summary>
            <div class="actions workflow-actions">
                <a class="button secondary compact" href="{{ route('invoices.supplier.pdf', [$invoice, $draft->id]) }}" target="_blank" rel="noopener">Open PDF ↗</a>
                <a class="button secondary compact" href="{{ route('invoices.supplier.pdf', [$invoice, $draft->id, 'download' => 1]) }}">Download draft PDF</a>
            </div>
            <iframe class="correction-preview" title="Proposed invoice correction PDF" src="{{ route('invoices.supplier.pdf', [$invoice, $draft->id]) }}"></iframe>
        </details>
        <pre>{{ $draft->body }}</pre>
        @unless($draft->sent_at)
            <p class="muted">Open your email app or copy the message. Attach the downloaded draft PDF, then record it as sent after sending.</p>
            <div class="actions workflow-actions">
                @if(strlen($draft->mail_link) <= 2000)<a class="button secondary" href="{{ $draft->mail_link }}">Open email draft ↗</a>@endif
                <form action="{{ route('invoices.supplier.sent', $invoice) }}" method="post">
                    @csrf
                    <input type="hidden" name="version" value="{{ $invoice->version }}">
                    <button class="button primary">Record as sent</button>
                </form>
            </div>
        @endunless
    @endif

    @if(!$comparison['matches'] && in_array($invoice->status, ['needs_review', 'flagged']))
        <details class="workflow-detail" @if(old('expected')) open @endif>
            <summary>{{ $draft && !$draft->sent_at ? 'Revise correction draft' : 'Request supplier correction' }}</summary>
            <form method="post" action="{{ route('invoices.supplier.draft', $invoice) }}" class="form-stack">
                @csrf
                <input type="hidden" name="version" value="{{ $invoice->version }}">
                <label>Supplier email
                    <input type="email" name="recipient" value="{{ old('recipient', $draft?->recipient ?? $invoice->purchaseOrder->supplier->email) }}" maxlength="254" required>
                </label>
                <p class="muted">Expected values start with the purchase order. Include a reason if you change them.</p>
                <div class="table-wrap workflow-table"><table>
                    <thead><tr><th>Item</th><th>Expected quantity</th><th>Expected unit price (₹)</th></tr></thead>
                    <tbody>
                    @foreach($invoice->purchaseOrder->lines as $index => $line)
                    <tr>
                        <td>{{ $line['code'] }} · {{ $line['description'] }}</td>
                        <td><input aria-label="{{ $line['code'] }} expected quantity" type="number" name="expected[{{ $index }}][quantity]" min="0" max="1000000" value="{{ old('expected.'.$index.'.quantity', $draft?->expected_lines[$index]['quantity'] ?? $line['quantity']) }}" required></td>
                        <td><input aria-label="{{ $line['code'] }} expected unit price" type="number" name="expected[{{ $index }}][price]" min="0" max="100000000" step="0.01" value="{{ old('expected.'.$index.'.price', $draft?->expected_lines[$index]['price'] ?? $line['price']) }}" required></td>
                    </tr>
                    @endforeach
                    </tbody>
                </table></div>
                <label>Message to supplier<textarea name="note" rows="3" maxlength="1200" required>{{ old('expected') ? old('note') : $draft?->note }}</textarea></label>
                <button class="button primary">Prepare correction request</button>
            </form>
        </details>
    @endif

    @if(in_array($invoice->status, ['awaiting_supplier', 'flagged']))
        <details class="workflow-detail">
            <summary>Upload revised invoice</summary>
            <form method="post" action="{{ route('invoices.revisions.upload', $invoice) }}" enctype="multipart/form-data" class="form-stack">
                @csrf
                <input type="hidden" name="version" value="{{ $invoice->version }}">
                <label>Revised supplier PDF<input required type="file" accept="application/pdf,.pdf" name="pdf"></label>
                <button class="button primary">Upload revision</button>
            </form>
        </details>
    @endif
</section>
@endif

@php($canLogReply = auth()->user()->canReviewInvoices() && $invoice->status !== 'processing' && $invoice->canLogSupplierReply())
@if($requests->isNotEmpty() || $revisions->isNotEmpty() || $replies->isNotEmpty() || $canLogReply)
<section class="card form-card">
    <h2>Supplier request and PDF history</h2>
    @if($canLogReply || $replies->isNotEmpty())
        @include('invoice-review.partials.supplier-replies')
    @endif
    @foreach($requests as $requestEntry)
        <details class="workflow-detail">
            <summary>{{ $requestEntry->sent_at ? 'Sent' : 'Drafted' }} · {{ $requestEntry->recipient }} · {{ ($requestEntry->sent_at ?? $requestEntry->created_at)->timezone('Asia/Kolkata')->format('j M Y, g:i A') }}</summary>
            <p>{{ $requestEntry->subject }}</p>
            <a href="{{ route('invoices.supplier.pdf', [$invoice, $requestEntry->id]) }}" target="_blank" rel="noopener">Open proposed correction PDF ↗</a>
            <pre>{{ $requestEntry->body }}</pre>
        </details>
    @endforeach
    @foreach($revisions as $revision)
        <details class="workflow-detail">
            <summary>{{ $revision->snapshot['number'] ?: 'Previous invoice' }} · archived {{ $revision->created_at->timezone('Asia/Kolkata')->format('j M Y, g:i A') }}</summary>
            @if($revision->snapshot['path'])
                <a href="{{ route('invoices.revisions.pdf', [$invoice, $revision->id]) }}" target="_blank" rel="noopener">Open archived PDF ↗</a>
            @endif
            @if($revision->snapshot['extraction'])
                <pre>{{ json_encode($revision->snapshot['extraction'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
            @endif
        </details>
    @endforeach
</section>
@endif
