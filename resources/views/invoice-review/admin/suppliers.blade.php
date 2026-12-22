@extends('invoice-review.layout')
@section('title', 'Suppliers')
@section('content')
<a class="back-link" href="{{ route('admin.dashboard') }}">‹ Manager dashboard</a>
<div class="page-heading"><div><h1>Suppliers</h1><p>Manage contacts for purchase orders and invoice correction requests.</p></div><a class="button primary" href="{{ route('marketplace.index') }}">Open SCGence Marketplace</a></div>
<section class="card form-card">
    <h2>Add a supplier</h2>
    <form method="post" action="{{ route('admin.suppliers') }}" class="form-stack">
        @csrf
        <div class="form-grid">
            <label>Supplier name<input name="name" value="{{ old('name') }}" required maxlength="150"></label>
            <label>Email address<input type="email" name="email" value="{{ old('email') }}" maxlength="254"></label>
        </div>
        <button class="button primary">Add supplier</button>
    </form>
</section>
<section class="card">
    <div class="section-head"><h2>Supplier contacts</h2></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Supplier</th><th>Catalog</th><th>Contact email</th></tr></thead>
        <tbody>
        @forelse($suppliers as $supplier)
        <tr>
            <td>
                <a href="{{ route('admin.suppliers.show', $supplier) }}">{{ $supplier->name }}</a>
                @if($supplier->invoice_purchase_orders_count)<span class="status matched supplier-tag">Ordered before</span>@endif
            </td>
            <td><a href="{{ route('admin.suppliers.show', $supplier) }}">{{ $supplier->products_count }} {{ Str::plural('product', $supplier->products_count) }}</a></td>
            <td>
                <form class="actions" method="post" action="{{ route('admin.suppliers.update', $supplier) }}">
                    @csrf @method('PATCH')
                    <input class="inline-field" aria-label="{{ $supplier->name }} contact email" type="email" name="email" value="{{ $supplier->email }}" maxlength="254">
                    <button class="button secondary compact">Update email</button>
                </form>
            </td>
        </tr>
        @empty
        <tr><td colspan="3" class="empty">No suppliers yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>
@include('invoice-review.partials.pager', ['page' => $suppliers])
@endsection
