@if($order->marketplace_purchase_id && auth()->user()->canAccessWorkspace('scgence'))
    <a href="{{ route('marketplace.orders.show', $order->marketplace_purchase_id) }}">{{ $order->number }}</a>
@else
    {{ $order->number }}
@endif
