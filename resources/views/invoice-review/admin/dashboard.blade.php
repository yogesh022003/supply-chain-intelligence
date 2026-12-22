@extends('invoice-review.layout')
@section('title', 'Manager dashboard')
@section('content')
@php($labels = \App\Http\Controllers\InvoiceAdminController::QUEUE_LABELS)
<div class="page-heading">
    <div><h1>Manager dashboard</h1><p>Track invoice review, supplier corrections, and payments.</p></div>
    <div class="actions"><a class="button secondary" href="{{ route('admin.suppliers') }}">Suppliers</a><a class="button primary" href="{{ route('marketplace.index') }}">Open SCGence Marketplace</a></div>
</div>
<div class="stats" aria-label="Manager invoice queues">
    @foreach($labels as $key => $label)
    <a @class(['card', 'stat', 'current-queue' => $queue === $key]) href="{{ route('admin.dashboard', ['queue' => $key]) }}" @if($queue === $key) aria-current="page" @endif>
        <span><strong>{{ $label }}</strong><b>{{ $counts[$key] }}</b></span>
        <span aria-hidden="true" class="stat-icon {{ ['pending' => 'needs_review', 'supplier' => 'awaiting_supplier', 'payment' => 'ready_to_pay', 'paid' => 'paid'][$key] }}">{{ ['pending' => '⌕', 'supplier' => '↗', 'payment' => '₹', 'paid' => '✓'][$key] }}</span>
    </a>
    @endforeach
</div>
<section class="card">
    <div class="section-head"><h2>{{ $labels[$queue] }}</h2></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Invoice</th><th>Supplier</th><th>Status</th><th>Amount due</th><th>Due date</th><th>Reviewed by</th><th><span class="sr-only">Action</span></th></tr></thead>
        <tbody>
        @forelse($invoices as $invoice)
        <tr>
            <td><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->label }}</a><small>{{ $invoice->purchaseOrder->number }}</small></td>
            <td>{{ $invoice->purchaseOrder->supplier->name }}</td>
            <td><div class="invoice-statuses">
                @include('invoice-review.partials.status', ['status' => $invoice->status])
                @if($invoice->isNewSupplierSubmission())<span class="status intake-new">New</span>@endif
            </div></td>
            <td class="amount">{{ $invoice->payable_cents === null ? '—' : \App\Services\Comparison::money($invoice->payable_cents) }}</td>
            <td>{{ $invoice->due_date?->format('d M Y') ?? '—' }}</td>
            <td>{{ $invoice->reviewer?->name ?? '—' }}</td>
            <td class="align-right">
                @if($invoice->status === 'ready_to_pay')
                    <a class="button compact primary" href="{{ route('admin.payment.confirm', $invoice) }}">Pay invoice</a>
                @endif
                <a class="button compact quiet" href="{{ route('invoices.show', $invoice) }}">View invoice</a>
            </td>
        </tr>
        @empty
        <tr><td class="empty" colspan="7">No invoices in this queue.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>
@include('invoice-review.partials.pager', ['page' => $invoices])
@endsection
