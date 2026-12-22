@extends('layouts.workspace')

@section('title', 'Affected orders')

@section('content')
    @php
        $dateLabel = static fn (?string $date): string => $date ? \Carbon\CarbonImmutable::parse($date)->format('d M') : 'Open at horizon';
    @endphp

    <header class="page-header">
        <div>
            <h1>Affected orders</h1>
            <p>See which orders are expected to miss their deadlines under the wait plan.</p>
        </div>
    </header>

    <section class="panel saved-runs" aria-labelledby="saved-runs-title">
        <h2 id="saved-runs-title">Saved simulations</h2>
        @if ($runs->isEmpty())
            <p>No simulations have been saved yet.</p>
            <a href="{{ route('simulations.index') }}">Run a simulation</a>
        @else
            <form class="run-picker" method="get" action="{{ route('affected-orders.index') }}">
                <label for="affected-orders-run">Simulation</label>
                <select id="affected-orders-run" name="run" required>
                    <option value="">Choose a simulation</option>
                    @foreach ($runs as $run)
                        <option value="{{ $run->id }}" @selected($selectedRun?->id === $run->id)>
                            Run #{{ $run->id }} · {{ $run->supplier_name }} · {{ $run->outage_start->format('d M Y') }} · {{ $run->duration }} {{ Str::plural('day', $run->duration) }}
                        </option>
                    @endforeach
                </select>
                <button class="button primary" type="submit">Apply</button>
            </form>
            @if (! $selectedRun)
                <p>Select a saved simulation to see its affected orders.</p>
            @endif
        @endif
    </section>

    @if ($selectedRun && $scenario)
        <section class="panel orders" aria-labelledby="affected-orders-results">
            <div class="overview-section-heading">
                <h2 id="affected-orders-results">Run #{{ $selectedRun->id }} results</h2>
                <a class="button secondary" href="{{ route('recovery-plans.index', ['run' => $selectedRun->id]) }}">View recovery plans</a>
            </div>
            @if ($affectedOrders === [])
                <p class="empty">All sample orders are expected to meet their deadlines.</p>
            @else
                <div class="table-wrap" tabindex="0" role="region" aria-label="Affected orders table">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Order</th>
                                <th scope="col">Warehouse</th>
                                <th scope="col">Due date</th>
                                <th scope="col">Wait plan fulfillment</th>
                                <th scope="col">Recommended fulfillment</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($affectedOrders as $row)
                                <tr>
                                    <th scope="row">{{ $row['order']->reference }}</th>
                                    <td>{{ $row['order']->warehouse }}</td>
                                    <td>{{ $dateLabel($row['order']->due_date) }}</td>
                                    <td class="impact">{{ $dateLabel($row['baseline']) }}</td>
                                    <td @class([
                                        'on-time' => $row['onTime'],
                                        'impact' => ! $row['onTime'],
                                    ])>{{ $dateLabel($row['recovered']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
@endsection
