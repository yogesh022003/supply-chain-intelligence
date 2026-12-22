@extends('layouts.workspace')
@section('title', 'Order history')
@section('content')
@include('marketplace.partials.header', ['active' => 'history'])
    <section class="purchase-history" id="purchase-history" aria-labelledby="purchase-history-title">
        <h2 id="purchase-history-title">Order history</h2>
        @if ($orders->isEmpty())
            <p>No orders yet. Open Buy materials to place your first order.</p>
        @else
            <div class="table-wrap" tabindex="0" role="region" aria-label="Purchase order history">
                <table>
                    <thead><tr><th scope="col">Order</th><th scope="col">Supplier</th><th scope="col">Material</th><th scope="col">Quantity</th><th scope="col">Price / unit</th><th scope="col">Total</th><th scope="col">Requested by</th><th scope="col">Payment status</th><th scope="col">Details</th></tr></thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <th scope="row">PO-{{ $order->id }}@if ($order->purchase_schedule_id)<small class="purchase-schedule-ref">Schedule #{{ $order->purchase_schedule_id }}</small>@endif</th>
                                <td>{{ $order->supplier_name }}</td><td>{{ $order->material }}</td>
                                <td>{{ number_format($order->quantity) }}</td><td>₹{{ number_format($order->unit_price) }}</td>
                                <td>₹{{ number_format($order->total_amount) }}</td>
                                <td>{{ $order->delivery_deadline->format('d M Y') }}</td>
                                <td>@include('marketplace.partials.payment-status')</td><td><a href="{{ route('marketplace.orders.show', $order) }}">See details</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <nav class="purchase-pagination" aria-label="Purchase history pages">
                @if ($orders->previousPageUrl()) <a class="button secondary" href="{{ $orders->previousPageUrl() }}#purchase-history">Previous</a> @endif
                <span>Page {{ $orders->currentPage() }} of {{ $orders->lastPage() }}</span>
                @if ($orders->nextPageUrl()) <a class="button secondary" href="{{ $orders->nextPageUrl() }}#purchase-history">Next</a> @endif
            </nav>
        @endif
    </section>

    @if ($schedules->isNotEmpty())
        <section class="purchase-history" aria-labelledby="purchase-schedules-title">
            <h2 id="purchase-schedules-title">Recurring schedules</h2>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Recurring purchase schedules">
                <table>
                    <thead><tr><th scope="col">Schedule</th><th scope="col">Supplier</th><th scope="col">Quantity / delivery</th><th scope="col">Interval</th><th scope="col">First deadline</th><th scope="col">End date</th><th scope="col">Deliveries</th></tr></thead>
                    <tbody>
                        @foreach ($schedules as $schedule)
                            <tr><th scope="row">#{{ $schedule->id }}</th><td>{{ $schedule->supplier_name }}</td><td>{{ number_format($schedule->quantity) }}</td><td>Every {{ $schedule->interval_days }} {{ Str::plural('day', $schedule->interval_days) }}</td><td>{{ $schedule->first_deadline->format('d M Y') }}</td><td>{{ $schedule->end_date->format('d M Y') }}</td><td>{{ $schedule->orders_count }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif


@include('marketplace.partials.payment-refresh')
@endsection
