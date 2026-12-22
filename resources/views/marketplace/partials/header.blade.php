<header class="page-header">
    <div><h1>Marketplace</h1><p>Purchase materials and track orders through invoice review and payment.</p></div>
    <nav class="marketplace-tabs" aria-label="Marketplace">
        <a href="{{ route('marketplace.index') }}" @if($active === 'buy') aria-current="page" @endif>Buy materials</a>
        <a href="{{ route('marketplace.orders.index') }}" @if($active === 'history') aria-current="page" @endif>Order history</a>
    </nav>
</header>
