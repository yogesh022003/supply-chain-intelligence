<div class="workflow-detail" id="supplier-replies">
    <h3>Supplier replies</h3>
    @php($sentRequest = $requests->first(fn ($entry) => $entry->sent_at !== null))
    @if($canLogReply && app()->environment('local') && $invoice->status === 'awaiting_supplier' && $sentRequest && !$replies->contains('simulated_for_correction_id', $sentRequest->id))
        <form method="post" action="{{ route('invoices.replies.simulate', $invoice) }}" class="actions">
            @csrf
            <input type="hidden" name="version" value="{{ $invoice->version }}">
            <button class="button secondary">Simulate supplier reply</button>
        </form>
    @endif
    @if($canLogReply)
        <details @if(old('sender') || $errors->has('attachment')) open @endif>
            <summary>Log supplier reply</summary>
            <form class="form-stack" method="post" enctype="multipart/form-data" action="{{ route('invoices.replies.store', $invoice) }}">
                @csrf
                <p class="muted">Copy the supplier’s reply from your email and attach their revised invoice if they sent one.</p>
                <div class="form-grid">
                    <label>Sender email<input type="email" name="sender" maxlength="254" value="{{ old('sender', $requests->first()?->recipient ?? $invoice->purchaseOrder->supplier->email) }}" required></label>
                    <label>Date received<input type="date" name="received_on" max="{{ now('Asia/Kolkata')->toDateString() }}" value="{{ old('received_on', now('Asia/Kolkata')->toDateString()) }}" required></label>
                </div>
                <label>Supplier message<textarea name="message" rows="4" maxlength="10000" required>{{ old('message') }}</textarea></label>
                <label>Revised invoice PDF <small>Optional, up to 10 MB</small><input type="file" name="attachment" accept="application/pdf,.pdf"></label>
                <button class="button primary">Save supplier reply</button>
            </form>
        </details>
    @endif
    @forelse($replies as $reply)
        <details class="workflow-detail" @if($loop->first) open @endif>
            <summary>{{ $reply->simulated_for_correction_id ? 'Simulated reply · ' : '' }}{{ $reply->sender }} · {{ $reply->received_on->format('j M Y') }}</summary>
            <pre>{{ $reply->message }}</pre>
            @if($reply->path)
                <div class="actions">
                    <a class="button secondary compact" href="{{ route('invoices.replies.pdf', [$invoice, $reply->id]) }}" target="_blank" rel="noopener">Preview attachment ↗</a>
                    @if($reply->used_at)
                        <span>Used as revised invoice on {{ $reply->used_at->timezone('Asia/Kolkata')->format('j M Y') }}</span>
                    @elseif($canLogReply && in_array($invoice->status, ['flagged', 'awaiting_supplier'], true))
                        <form class="inline-action" method="post" action="{{ route('invoices.replies.use', [$invoice, $reply->id]) }}">
                            @csrf
                            <input type="hidden" name="version" value="{{ $invoice->version }}">
                            <button class="button primary compact">Use as revised invoice</button>
                        </form>
                    @endif
                </div>
            @endif
        </details>
    @empty
        <p class="muted workflow-actions">No supplier replies recorded.</p>
    @endforelse
</div>
