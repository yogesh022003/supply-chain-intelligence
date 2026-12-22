<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Proposed Invoice Correction</title>
<style>
    @page { margin: 44pt; }
    body { font: 10pt/1.5 "DejaVu Sans", sans-serif; color: #18213a; }
    h1 { font-size: 23pt; line-height: 1.2; margin: 0 0 6pt; }
    h2 { font-size: 12pt; margin: 19pt 0 5pt; }
    p { margin: 0 0 6pt; }
    .notice { color: #383090; background: #ededfa; border-left: 3pt solid #4033b4; padding: 9pt 11pt; margin: 13pt 0; }
    .details { margin: 13pt 0 18pt; overflow-wrap: break-word; }
    table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    th, td { padding: 6pt; border-bottom: 1px solid #dce0ea; vertical-align: top; overflow-wrap: break-word; }
    th { text-align: left; background: #eef0f7; }
    tr { page-break-inside: avoid; }
    .amount { text-align: right; }
    .subtotal { margin: 12pt 0; text-align: right; page-break-inside: avoid; }
    .note { white-space: pre-wrap; overflow-wrap: break-word; }
</style>
</head>
<body>
@php($subtotal = 0)
<h1>Proposed Invoice Correction</h1>
<div class="notice"><strong>Draft for supplier review.</strong> Please issue an official revised invoice.</div>
<div class="details">
    <p><strong>Supplier</strong> {{ $order->supplier->name }}</p>
    <p><strong>Purchase order</strong> {{ $order->number }}</p>
    <p><strong>Reference</strong> {{ $draft->subject }}</p>
    <p><strong>Prepared on</strong> {{ $draft->created_at->timezone('Asia/Kolkata')->format('j M Y') }}</p>
</div>
<h2>Expected invoice line items</h2>
<table>
<thead><tr>
    <th style="width:17%">Item code</th><th style="width:29%">Description</th><th class="amount" style="width:10%">Qty</th><th class="amount" style="width:22%">Unit price (INR)</th><th class="amount" style="width:22%">Line total (INR)</th>
</tr></thead>
<tbody>
@foreach($draft->expected_lines as $line)
    @php($unitCents = \App\Services\Comparison::cents($line['price']))
    @php($lineCents = $line['quantity'] * $unitCents)
    @php($subtotal += $lineCents)
    <tr><td>{{ $line['code'] }}</td><td>{{ $line['description'] }}</td><td class="amount">{{ $line['quantity'] }}</td><td class="amount">{{ number_format($unitCents / 100, 2) }}</td><td class="amount">{{ number_format($lineCents / 100, 2) }}</td></tr>
@endforeach
</tbody>
</table>
<p class="subtotal"><strong>Expected pre-tax subtotal</strong> INR {{ number_format($subtotal / 100, 2) }}</p>
<h2>Review note</h2>
<p class="note">{{ $draft->note }}</p>
</body>
</html>
