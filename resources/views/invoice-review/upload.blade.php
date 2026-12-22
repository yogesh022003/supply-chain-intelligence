@extends('invoice-review.layout')
@section('title', 'Upload invoice')
@section('content')
<a class="back-link" href="{{ route('invoices') }}">‹ Invoices</a>
<div class="page-heading"><div><h1>Upload invoice</h1><p>Attach a supplier PDF to its purchase order.</p></div></div>
<section class="card form-card">
    @if($orders->isEmpty())
        <p>There are no purchase orders awaiting an invoice.</p>
        @if(auth()->user()->isManager())<a class="button primary" href="{{ route('marketplace.index') }}">Open SCGence Marketplace</a>@endif
    @else
        <form action="{{ route('invoices') }}" method="post" enctype="multipart/form-data" class="form-stack">
            @csrf
            <label>Purchase order
                <select name="purchase_order_id" required>
                    <option value="">Choose a purchase order</option>
                    @foreach($orders as $order)
                    <option value="{{ $order->id }}" @selected((string)old('purchase_order_id', request('order')) === (string)$order->id)>{{ $order->number }} · {{ $order->supplier->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="file-field">Supplier invoice <small>PDF with selectable text, up to 10 MB.</small><input type="file" name="pdf" accept="application/pdf,.pdf" required></label>
            <div class="actions"><button class="button primary">Upload and process</button><a class="button secondary" href="{{ route('invoices') }}">Cancel</a></div>
        </form>
    @endif
</section>
@endsection
