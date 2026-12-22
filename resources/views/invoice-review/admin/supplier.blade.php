@extends('invoice-review.layout')
@section('title', $supplier->name)
@section('content')
<a class="back-link" href="{{ route('admin.suppliers') }}">‹ Suppliers</a>
<div class="page-heading">
    <div>
        <div class="title-row">
            <h1>{{ $supplier->name }}</h1>
            @if($orders->total())<span class="status matched">Ordered before</span>@endif
        </div>
        <p>{{ $supplier->email ?? 'No contact email saved' }}</p>
    </div>
</div>
<section class="card"><div class="section-head"><h2>Supplier purchases</h2><p>All materials are purchased and tracked in SCGence Marketplace.</p><a class="button secondary" href="{{ route('marketplace.orders.index') }}">Open order history</a></div></section>
@endsection
