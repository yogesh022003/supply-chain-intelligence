@extends('invoice-review.layout')
@section('title', 'Pay invoice')
@section('content')
<a class="back-link" href="{{ route('admin.dashboard', ['queue' => 'payment']) }}">‹ Ready to pay</a>
<div class="page-heading"><div><h1>Pay invoice</h1><p>Confirm a simulated payment for the approved invoice amount.</p></div></div>
<section class="card form-card">
    <h2>{{ $invoice->label }}</h2>
    <dl class="workflow-summary">
        <div><dt>Supplier</dt><dd>{{ $invoice->purchaseOrder->supplier->name }}</dd></div>
        <div><dt>Purchase order</dt><dd>{{ $invoice->purchaseOrder->number }}</dd></div>
        <div><dt>Amount due</dt><dd>{{ \App\Services\Comparison::money($invoice->payable_cents) }}</dd></div>
    </dl>
    <form method="post" action="{{ route('admin.payment.simulate', $invoice) }}" class="actions">
        @csrf
        <input type="hidden" name="version" value="{{ $invoice->version }}">
        <button class="button primary">Confirm simulated payment</button>
        <a class="button secondary" href="{{ route('admin.dashboard', ['queue' => 'payment']) }}">Cancel</a>
    </form>
</section>
@endsection
