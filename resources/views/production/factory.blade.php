@extends('production.layout')
@section('title', 'Factory')
@section('production-content')
    <header class="page-header">
        <div><h1>Factory</h1><p>Pune Factory · Sample production snapshot for {{ $snapshotDate->format('d M Y') }}</p><p>Available quantities reflect dispatches recorded from these batches.</p></div>
        <span class="production-sample-label">Sample data</span>
    </header>
    <div class="production-summary" aria-label="Factory production summary">
        <div><span>In production</span><strong>{{ number_format($inProductionUnits) }} <small>units</small></strong><p>{{ $inProduction->count() }} {{ Str::plural('batch', $inProduction->count()) }}</p></div>
        <div><span>Ready to deliver</span><strong>{{ number_format($readyUnits) }} <small>units</small></strong><p>{{ $ready->count() }} {{ Str::plural('batch', $ready->count()) }}</p></div>
    </div>
    <section class="production-section" aria-labelledby="in-production-title">
        <header class="production-section-heading"><h2 id="in-production-title">Products in production</h2><span class="production-status is-active">In production</span></header>
        @if($inProduction->isEmpty())
            <p>No products are in production for this snapshot.</p>
        @else
            <div class="table-wrap" tabindex="0" role="region" aria-label="Products in production">
                <table><thead><tr><th scope="col">Batch</th><th scope="col">Product</th><th scope="col">Factory</th><th scope="col">Quantity</th><th scope="col">Started</th><th scope="col">Expected completion</th></tr></thead><tbody>
                @foreach($inProduction as $batch)
                    <tr><th scope="row">{{ $batch->reference }}</th><td>{{ $batch->product }}</td><td>{{ $batch->factory }}</td><td>{{ number_format($batch->quantity) }} units</td><td>{{ $batch->started_on->format('d M Y') }}</td><td>{{ $batch->expected_completion_on?->format('d M Y') ?? 'Not scheduled' }}</td></tr>
                @endforeach
                </tbody></table>
            </div>
        @endif
    </section>
    <section class="production-section" aria-labelledby="ready-title">
        <header class="production-section-heading"><h2 id="ready-title">Products ready to deliver</h2><span class="production-status is-ready">Ready to deliver</span></header>
        @if($ready->isEmpty())
            <p>No products are ready to deliver for this snapshot.</p>
        @else
            <div class="table-wrap" tabindex="0" role="region" aria-label="Products ready to deliver">
                <table><thead><tr><th scope="col">Batch</th><th scope="col">Product</th><th scope="col">Factory</th><th scope="col">Completed quantity</th><th scope="col">Available to dispatch</th><th scope="col">Ready since</th></tr></thead><tbody>
                @foreach($ready as $batch)
                    <tr><th scope="row">{{ $batch->reference }}</th><td>{{ $batch->product }}</td><td>{{ $batch->factory }}</td><td>{{ number_format($batch->quantity) }} units</td><td>{{ number_format($batch->available_quantity) }} units</td><td>{{ $batch->ready_on?->format('d M Y') ?? 'Not recorded' }}</td></tr>
                @endforeach
                </tbody></table>
            </div>
        @endif
    </section>
@endsection
