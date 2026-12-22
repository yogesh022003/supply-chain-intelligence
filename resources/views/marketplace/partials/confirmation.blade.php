<dialog class="purchase-confirmation" id="purchase-confirmation" aria-labelledby="purchase-confirmation-title">
    <div class="confirmation-mark" aria-hidden="true">✓</div>
    <h2 id="purchase-confirmation-title">Order placed</h2>
    <p>Demo invoice sent to Invoice Review.</p>
    <p>{{ session('purchaseSaved.count') }} {{ Str::plural('delivery', session('purchaseSaved.count')) }} · ₹{{ number_format(session('purchaseSaved.total')) }} total · Payment pending</p>
    <div class="confirmation-actions">
        <a class="button primary" href="{{ route('marketplace.orders.index') }}">View order history</a>
        <form method="dialog"><button class="button secondary">Continue buying</button></form>
    </div>
</dialog>
<script>document.getElementById('purchase-confirmation').showModal();</script>
