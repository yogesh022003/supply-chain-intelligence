<ul class="events">
    @forelse($events as $event)
        <li>
            <time datetime="{{ $event->created_at->toIso8601String() }}">{{ $event->created_at->timezone('Asia/Kolkata')->format('j M, g:i A') }}</time>
            <span class="activity-icon" aria-hidden="true">{{ str_contains($event->action, 'matched') ? '✓' : '↗' }}</span>
            <div><a href="{{ route('invoices.show', $event->invoice) }}">{{ $event->invoice->label }}</a> · {{ $event->action }}
                <small>{{ $event->user?->name ?? 'System' }}@if($event->note) · {{ $event->note }}@endif</small>
                @if($event->changes)
                    <details><summary>View changes</summary><pre>{{ json_encode($event->changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details>
                @endif
            </div>
        </li>
    @empty
        <li class="empty">No review activity yet.</li>
    @endforelse
</ul>
