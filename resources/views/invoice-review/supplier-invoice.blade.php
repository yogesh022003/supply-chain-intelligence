<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Submit invoice · {{ $order->number }}</title>
    <link rel="stylesheet" href="{{ asset('invoice.css') }}">
</head>
<body>
<main class="workspace supplier-submission">
    <div class="page-heading"><div><h1>{{ $submitted ? 'Invoice received' : 'Submit supplier invoice' }}</h1><p>{{ $order->supplier->name }} · {{ $order->number }}</p></div></div>
    <section class="card form-card">
    @if($submitted)
        <p>An invoice has been submitted for this purchase order.</p>
    @else
        @include('invoice-review.partials.errors')
        <form method="post" action="{{ request()->fullUrl() }}" enctype="multipart/form-data" class="form-stack">
            @csrf
            <label class="file-field">Invoice PDF <small>Up to 10 MB</small><input type="file" name="pdf" accept="application/pdf,.pdf" required></label>
            <button class="button primary">Submit invoice</button>
        </form>
    @endif
    </section>
</main>
</body>
</html>
