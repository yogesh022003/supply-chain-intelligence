@extends('layouts.workspace')

@section('title', 'Overview')

@section('content')
    <section class="overview-brief" aria-labelledby="overview-title">
        <header class="page-header">
            <div>
                <h1 id="overview-title">Overview</h1>
                <p>Track Oakline’s order risk, material consumption, and supplier purchases.</p>
            </div>
            <a class="button primary overview-cta" href="{{ route('simulations.index', $scenarioQuery) }}">Open simulator <span aria-hidden="true">→</span></a>
        </header>

        @if ($scenario)
            <div class="metrics overview-metrics" aria-label="Baseline simulation summary">
                <div class="metric"><span>Orders at risk</span><strong class="impact">{{ count($scenario['affected']) }}</strong></div>
                <div class="metric">
                    <span>Inventory runway</span>
                    <strong>{{ $scenario['runway'] === null ? 'Outage covered' : $scenario['runway'].' '.Str::plural('day', $scenario['runway']) }}</strong>
                </div>
                <div class="metric"><span>Revenue exposed</span><strong>₹{{ number_format($scenario['revenue']) }}</strong></div>
                <div class="metric"><span>Recovery options</span><strong>{{ count($scenario['plans']) }}</strong></div>
            </div>
        @else
            <p>Adjust the scenario settings in the simulator to see the order risk summary.</p>
        @endif
    </section>

    <section class="overview-history" aria-label="Overview charts">
        <div class="overview-analytics">
            <section class="analytics-card" aria-labelledby="usage-title">
                <h3 id="usage-title">Monthly material consumption</h3>
                @if ($history['hasUsage'])
                    <ul class="usage-legend" aria-label="Materials">
                        @foreach ($history['series'] as $material)
                            <li><span class="chart-key tone-{{ $loop->index % 2 }}" aria-hidden="true"></span>{{ $material->material }}</li>
                        @endforeach
                    </ul>
                    <div class="chart-frame">
                        <div class="chart-axis" aria-hidden="true">
                            <span>{{ number_format($history['usageScale']) }}</span>
                            <span>{{ number_format($history['usageScale'] / 2) }}</span>
                            <span>0</span>
                        </div>
                        <ul class="usage-chart vertical-plot" aria-label="Units consumed by month and material">
                            @foreach ($history['months'] as $month)
                                <li class="usage-month">
                                    <strong>{{ $month['label'] }}@if ($month['partial'])<span class="sr-only"> (partial month)</span><span aria-hidden="true">*</span>@endif</strong>
                                    <ul class="usage-series">
                                        @foreach ($month['units'] as $key => $units)
                                            <li class="usage-bar" tabindex="0" style="--bar-height: {{ round(100 * $units / $history['usageScale'], 2) }}%">
                                                <span class="chart-column tone-{{ $key % 2 }}" aria-hidden="true"></span>
                                                <span class="chart-number"><span class="sr-only">{{ $history['series'][$key]->material }} </span>{{ number_format($units) }}<span class="sr-only"> units</span></span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <p class="chart-note">Units consumed. * Partial month through {{ $history['cutoffLabel'] }}.</p>
                @else
                    <p>No material usage recorded for this period.</p>
                @endif
            </section>

            <section class="analytics-card" aria-labelledby="suppliers-title">
                <h3 id="suppliers-title">Supplier stats</h3>
                @if ($history['supplierStats']->isNotEmpty())
                    <div class="supplier-comparison">
                        <div>
                            <h4>Units ordered by supplier</h4>
                            <div class="chart-frame supplier-chart-frame">
                                <div class="chart-axis" aria-hidden="true">
                                    <span>{{ number_format($history['supplierScale']) }}</span>
                                    <span>{{ number_format($history['supplierScale'] / 2) }}</span>
                                    <span>0</span>
                                </div>
                                <ul class="supplier-bars vertical-plot" aria-label="Units ordered by supplier" style="--supplier-count: {{ $history['supplierStats']->count() }}">
                                    @foreach ($history['supplierStats'] as $stat)
                                        <li>
                                            <div class="supplier-bar-label"><span>{{ $stat['name'] }} <small class="sr-only">{{ $stat['material'] }}</small></span><strong>{{ number_format($stat['units']) }}</strong></div>
                                            <span class="supplier-bar-slot" aria-hidden="true">
                                                <span class="chart-column tone-1" style="--bar-height: {{ round(100 * $stat['units'] / $history['supplierScale'], 2) }}%"></span>
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                        <div>
                            <h4>Supplier totals</h4>
                            <table class="supplier-totals" aria-label="Supplier deal counts and units ordered">
                                <thead><tr><th scope="col">Supplier</th><th scope="col">Deals</th><th scope="col">Units</th></tr></thead>
                                <tbody>
                                @foreach ($history['supplierStats'] as $stat)
                                    <tr><th scope="row">{{ $stat['name'] }}</th><td>{{ $stat['dealCount'] }}</td><td>{{ number_format($stat['units']) }}</td></tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <details class="supplier-deals">
                        <summary>View all {{ $history['deals']->count() }} purchase deals</summary>
                        <div class="table-wrap deal-register" tabindex="0" role="region" aria-label="Supplier purchase deals">
                            <table>
                                <thead><tr><th scope="col">Reference</th><th scope="col">Ordered on</th><th scope="col">Supplier</th><th scope="col">Material</th><th scope="col">Units ordered</th></tr></thead>
                                <tbody>
                                @foreach ($history['deals'] as $deal)
                                    <tr>
                                        <th scope="row">{{ $deal->reference }}</th>
                                        <td><time datetime="{{ $deal->ordered_on }}">{{ \Carbon\CarbonImmutable::parse($deal->ordered_on)->format('d M Y') }}</time></td>
                                        <td>{{ $deal->supplier }}</td>
                                        <td>{{ $deal->material }}</td>
                                        <td>{{ number_format($deal->units) }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                @else
                    <p>No supplier deals recorded for this period.</p>
                @endif
            </section>
        </div>
    </section>

    @if ($scenario)
        <section class="overview-warehouse" aria-labelledby="impact-by-warehouse">
            <div class="overview-section-heading">
                <div>
                    <h2 id="impact-by-warehouse">Orders at risk by warehouse</h2>
                    <p>Projected late orders if Oakline waits for the primary supplier.</p>
                </div>
                <a class="button secondary" href="{{ route('affected-orders.index', $scenarioQuery) }}">View affected orders</a>
            </div>
            <ul class="warehouse-risk-list">
                @foreach ($scenario['byWarehouse'] as $warehouse => $late)
                    <li><span>{{ $warehouse }}</span><strong>{{ $late }}</strong></li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="overview-flow" aria-labelledby="flow-title">
        <div class="overview-section-heading">
            <div>
                <h2 id="flow-title">Supply flow</h2>
                <p>From material supply through manufacturing to distribution.</p>
            </div>
            <a class="button secondary" href="{{ route('supply-network.index', $scenarioQuery) }}">Open supply network</a>
        </div>
        <ol class="flow-stages">
            <li><span class="flow-icon flow-icon--supplier" aria-hidden="true"><span></span></span><div><strong>{{ $suppliers->count() * 2 }} suppliers</strong><small>Primary and alternate sources</small></div></li>
            <li><span class="flow-icon flow-icon--factory" aria-hidden="true"><span></span></span><div><strong>Pune Factory</strong><small>Furniture manufacturing</small></div></li>
            <li><span class="flow-icon flow-icon--warehouse" aria-hidden="true"><span></span></span><div><strong>{{ $warehouseNames->count() }} warehouses</strong><small>{{ $warehouseNames->join(' and ') }}</small></div></li>
        </ol>
    </section>
@endsection
