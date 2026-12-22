@extends('layouts.workspace')

@section('title', 'Recovery plans')

@section('content')
    @php
        $money = static fn (int $amount): string => '₹'.number_format($amount);
        $dateLabel = static fn (string $date): string => \Carbon\CarbonImmutable::parse($date)->format('d M');
        $fullDate = static fn (string $date): string => \Carbon\CarbonImmutable::parse($date)->format('d M Y');
    @endphp

    <header class="page-header">
        <div>
            <h1>Recovery plans</h1>
            <p>Select a saved simulation to compare its recovery options.</p>
        </div>
        @if ($selectedRun)
            <a class="button secondary" href="{{ route('affected-orders.index', ['run' => $selectedRun->id]) }}">View affected orders</a>
        @endif
    </header>

    <section class="panel saved-runs" aria-labelledby="saved-runs-title">
        <h2 id="saved-runs-title">Saved simulations</h2>
        @if ($runs->isEmpty())
            <p>No simulations have been saved yet.</p>
            <a href="{{ route('simulations.index') }}">Go to Simulations</a>
        @else
            <form class="run-picker" method="get" action="{{ route('recovery-plans.index') }}">
                <label for="recovery-run">Simulation</label>
                <select name="run" id="recovery-run" required>
                    <option value="" disabled @selected(! $selectedRun)>Choose a simulation</option>
                    @foreach ($runs as $run)
                        <option value="{{ $run->id }}" @selected($selectedRun?->id === $run->id)>
                            Run #{{ $run->id }} · {{ $run->supplier_name }} · {{ $run->outage_start->format('d M Y') }} · {{ $run->duration }} {{ Str::plural('day', $run->duration) }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="button secondary">Apply</button>
            </form>
            @unless ($selectedRun)
                <p>Choose a simulation above to view its recovery plans.</p>
                <a href="{{ route('simulations.index') }}">Go to Simulations</a>
            @endunless
        @endif
    </section>

    @if ($scenario)
        @if ($breakdown)
            <section class="panel material-breakdown" aria-labelledby="material-breakdown-title">
                <h2 id="material-breakdown-title">{{ $breakdown['material'] === 'Timber' ? 'Wood' : $breakdown['material'] }} calculation</h2>
                <p>Stock and demand for the transfer + purchase plan.</p>
                <dl>
                    <div><dt>Starting stock at outage</dt><dd>{{ number_format($breakdown['startingStock']) }} units</dd></div>
                    <div><dt>Spare stock in reserve</dt><dd>{{ number_format($breakdown['reserveStock']) }} units</dd></div>
                    <div><dt>Spare stock transferred</dt><dd>+{{ number_format($breakdown['transferred']) }} units</dd></div>
                    <div><dt>Available before buying</dt><dd>{{ number_format($breakdown['available']) }} units</dd></div>
                    <div><dt>Total needed</dt><dd>{{ number_format($breakdown['needed']) }} units</dd></div>
                    <div><dt>Shortfall to buy</dt><dd>{{ number_format($breakdown['shortfall']) }} units</dd></div>
                </dl>
                @if ($breakdown['shortfall'] > 0)
                    <p><strong>{{ number_format($breakdown['needed']) }} needed − {{ number_format($breakdown['available']) }} available = {{ number_format($breakdown['shortfall']) }} units to buy.</strong></p>
                    @if ($breakdown['uncovered'] > 0)
                        <p>The plan can buy {{ number_format($breakdown['purchased']) }} units during the outage, leaving {{ number_format($breakdown['uncovered']) }} units of the shortfall uncovered.</p>
                    @endif
                @else
                    <p><strong>Available stock covers the total needed. No extra units need to be bought.</strong></p>
                @endif
            </section>
        @else
            <p class="material-breakdown">This run was saved before the stock breakdown was available. <a href="{{ route('simulations.index') }}">Rerun the scenario</a> to see the full calculation.</p>
        @endif
        @if ($lateOrders->isNotEmpty())
            <section class="panel recovery-late-orders" aria-labelledby="recovery-late-title">
                <h2 id="recovery-late-title">Why {{ $lateOrders->count() }} {{ Str::plural('order', $lateOrders->count()) }} {{ $lateOrders->count() === 1 ? 'is' : 'are' }} still late</h2>
                @if ($breakdown && $breakdown['purchased'] > 0 && $breakdown['uncovered'] === 0
                    && $lateOrdersAfterOutage)
                    <p>The extra {{ number_format($breakdown['purchased']) }} units cover demand through {{ $scenario['resume']->subDay()->format('d M Y') }}, the last day of the outage. These orders are due after the outage and have to wait for scheduled stock to arrive.</p>
                @else
                    <p>Under the transfer + purchase plan, there is still too little stock on these orders’ due dates. The fulfillment column shows when enough stock is expected to be available for each order.</p>
                @endif
                <div class="table-wrap" tabindex="0" role="region" aria-label="Orders still late under transfer and purchase">
                    <table>
                        <thead><tr><th scope="col">Order</th><th scope="col">Due date</th><th scope="col">Expected fulfillment</th><th scope="col">Delay</th></tr></thead>
                        <tbody>
                            @foreach ($lateOrders as $row)
                                <tr>
                                    <th scope="row">{{ $row['order']->reference }}</th>
                                    <td>{{ $fullDate($row['order']->due_date) }}</td>
                                    <td>{{ $row['fulfilled'] === null ? 'Open at horizon' : $fullDate($row['fulfilled']) }}</td>
                                    <td>{{ $row['delay'] === null ? 'Still open' : $row['delay'].' '.Str::plural('day', $row['delay']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
        <div class="plans">
            @foreach ($scenario['plans'] as $key => $plan)
                <article @class(['panel plan', 'recommended' => $key === $scenario['recommended']])>
                    <div class="plan-heading">
                        <h2>{{ $planInfo[$key][0] }}</h2>
                        @if ($key === $scenario['recommended'])
                            <span class="recommendation">Recommended</span>
                        @endif
                    </div>
                    <p>{{ $planInfo[$key][1] }}</p>
                    <dl>
                        <div><dt>Extra cost</dt><dd>{{ $money($plan['cost']) }}</dd></div>
                        <div><dt>Orders delayed</dt><dd>{{ $plan['late'] }}</dd></div>
                    </dl>
                    <details>
                        <summary>Review plan</summary>
                        @if ($plan['transfer'] > 0)
                            <p>Receive {{ $plan['transfer'] }} reserve units from warehouse stock on {{ $dateLabel($plan['transferDate']) }}.</p>
                        @endif
                        @if ($plan['purchased'] > 0)
                            <p>Buy {{ $plan['purchased'] }} units from {{ $supplier->alternate }} with the first arrival on {{ $dateLabel($plan['firstPurchase']) }}.</p>
                        @endif
                        @if ($plan['transfer'] === 0 && $plan['purchased'] === 0)
                            <p>Use available stock until regular deliveries resume.</p>
                        @endif
                    </details>
                </article>
            @endforeach
        </div>
    @endif
@endsection
