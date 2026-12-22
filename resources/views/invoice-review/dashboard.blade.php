@extends('invoice-review.layout')
@section('content')
<div class="page-heading">
    <div><h1>Invoice dashboard</h1><p>Review and reconcile invoices against purchase orders.</p></div>
    @if(auth()->user()->canReviewInvoices())
        <a class="button primary" href="{{ route('invoices.upload') }}"><span aria-hidden="true">＋</span> Upload invoice</a>
    @endif
</div>
<div class="stats">
    @foreach(array_slice(\App\Models\Invoice::STATUSES, 0, 4, true) as $status => $label)
        <a class="card stat" href="{{ route('invoices', ['status' => $status]) }}">
            <span><strong>{{ $label }}</strong><b>{{ $counts[$status] ?? 0 }}</b></span>
            <span class="stat-icon {{ $status }}" aria-hidden="true">{{ ['needs_review' => '⌕', 'processing' => '↻', 'matched' => '✓', 'flagged' => '⚠'][$status] }}</span>
        </a>
    @endforeach
</div>
<section class="card">
    <div class="section-head"><h2>Review queue</h2><p>Supplier invoices from SCGence Marketplace.</p></div>
    @include('invoice-review.partials.invoice-table')
</section>
<section class="card">
    <div class="section-head split"><div><h2>Recent activity</h2><p>Latest actions in Invoice Review.</p></div><a href="{{ route('history') }}">View all activity ›</a></div>
    @include('invoice-review.partials.events')
</section>
@endsection
