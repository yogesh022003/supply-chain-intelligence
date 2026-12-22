<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ isset($draft) ? 'Sample Revised Invoice' : 'Sample Supplier Invoice' }}</title>
<style>
    @page { margin: 44pt; }
    body { font: 10pt/1.55 "DejaVu Sans", sans-serif; color: #18213a; }
    h1 { font-size: 24pt; margin: 0 0 4pt; }
    h2 { font-size: 13pt; margin: 18pt 0 5pt; }
    p { margin: 0 0 4pt; }
    .demo { background: #ededfa; color: #383090; padding: 7pt 9pt; margin-bottom: 14pt; font-weight: bold; }
    .row { background: #f1f3f9; padding: 5pt 7pt; margin: 0; font-size: 9pt; overflow-wrap: break-word; page-break-inside: avoid; }
    .subtotal { margin-top: 12pt; font-size: 12pt; font-weight: bold; page-break-inside: avoid; }
</style>
</head>
<body>
<div class="demo">Simulated supplier invoice. Sample for testing.</div>
<h1>{{ isset($draft) ? 'Revised Invoice' : 'Invoice' }}</h1>
<p><strong>{{ $order->supplier->name }}</strong></p>
<p>Invoice: {{ $number }}</p>
@if(isset($invoice))<p>Replaces: {{ $invoice->label }}</p>@endif
<p>Purchase order: {{ $order->number }}</p>
<p>Currency: INR</p>
<h2>Invoice line items</h2>
<p class="row"><strong>Item code | Description | Quantity | Unit price (INR)</strong></p>
@php($subtotal = 0)
@foreach(($billedLines ?? $draft->expected_lines ?? $order->lines) as $line)
    @php($unitCents = \App\Services\Comparison::cents($line['price']))
    @php($subtotal += $line['quantity'] * $unitCents)
    <p class="row">{{ preg_replace('/[\s|]+/u', ' ', $line['code']) }} | {{ preg_replace('/[\s|]+/u', ' ', $line['description']) }} | {{ $line['quantity'] }} | {{ number_format($unitCents / 100, 2, '.', '') }}</p>
@endforeach
<p class="subtotal">Subtotal before tax: INR {{ number_format($subtotal / 100, 2) }}</p>
</body>
</html>
