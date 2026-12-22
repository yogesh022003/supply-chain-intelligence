@extends('invoice-review.layout')
@section('title', 'Review history')
@section('content')
<div class="page-heading"><div><h1>Review history</h1><p>See who uploaded, corrected, or reviewed each invoice.</p></div></div>
<section class="card">@include('invoice-review.partials.events')</section>
@include('invoice-review.partials.pager', ['page' => $events])
@endsection
