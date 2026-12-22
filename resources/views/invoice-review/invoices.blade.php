@extends('invoice-review.layout')
@section('title', 'Invoices')
@section('content')
<div class="page-heading"><div><h1>Invoices</h1><p>Find an invoice and check its review status.</p></div>
    @if(auth()->user()->canReviewInvoices())<a class="button primary" href="{{ route('invoices.upload') }}">＋ Upload invoice</a>@endif
</div>
<div class="filters" aria-label="Invoice status">
    <a @class(['button', 'secondary', 'selected' => !$filter]) href="{{ route('invoices') }}">All invoices</a>
    @foreach(\App\Models\Invoice::STATUSES as $status => $label)
    <a @class(['button', 'secondary', 'selected' => $filter === $status]) href="{{ route('invoices', ['status' => $status]) }}">{{ $label }}</a>
    @endforeach
</div>
<section class="card">@include('invoice-review.partials.invoice-table')</section>
@include('invoice-review.partials.pager', ['page' => $invoices])
@endsection
