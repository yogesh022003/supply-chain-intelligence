@extends('layouts.workspace')
@section('title', 'Order PO-'.$order->id)
@section('content')
    @include('marketplace.partials.header', ['active' => 'history'])
    <a href="{{ route('marketplace.orders.index') }}">‹ Order history</a>
    <section class="marketplace-order-details">
        <header class="page-header"><h2>Order PO-{{ $order->id }}</h2>@include('marketplace.partials.payment-status')</header>
        <dl class="order-facts">
            <div><dt>Supplier</dt><dd>{{ $order->supplier_name }}</dd></div>
            <div><dt>Material</dt><dd>{{ $order->material }}</dd></div>
            <div><dt>Quantity</dt><dd>{{ number_format($order->quantity) }} units</dd></div>
            <div><dt>Price per unit</dt><dd>₹{{ number_format($order->unit_price) }}</dd></div>
            <div><dt>Order total</dt><dd>₹{{ number_format($order->total_amount) }}</dd></div>
            <div><dt>Requested delivery deadline</dt><dd>{{ $order->delivery_deadline->format('d M Y') }}</dd></div>
            <div><dt>Order placed</dt><dd>{{ $order->created_at->format('d M Y') }}</dd></div>
            <div><dt>Delivery frequency</dt><dd>{{ $order->schedule ? 'Every '.$order->schedule->interval_days.' days, through '.$order->schedule->end_date->format('d M Y') : 'One-time' }}</dd></div>
            <div><dt>Supplier confirmation</dt><dd>Pending supplier confirmation</dd></div>
        </dl>
        @if($order->invoiceOrder?->invoice)
            <h3>Supplier invoice</h3>
            <p>{{ $order->invoiceOrder->invoice->label }}@if($order->invoiceOrder->invoice->submission_source === 'simulated_supplier') · Simulated supplier invoice @endif</p>
            <a class="button secondary" href="{{ route('invoices.show', $order->invoiceOrder->invoice) }}">Review invoice</a>
            <p class="purchase-note">Review, corrections, and payment are handled in Invoice Review. Payment does not confirm delivery or add stock.</p>
        @else
            <p>Awaiting supplier invoice.</p>
        @endif
    </section>
    @include('marketplace.partials.payment-refresh')
@endsection
