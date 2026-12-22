@extends('layouts.workspace')

@section('title', 'Supply network')

@section('content')
    <header class="page-header">
        <div>
            <h1>Supply network</h1>
            <p>Follow materials from suppliers to Pune Factory and finished goods to Oakline's warehouses.</p>
        </div>
    </header>

    <section class="panel network-map" id="supply-network" aria-labelledby="network-map-title">
        <h2 id="network-map-title">Oakline’s supply routes</h2>
        <p>Select a supplier to see its pricing, delivery schedule, and past inventory receipts.</p>
        <div class="network-map-legend">
            <span><i aria-hidden="true"></i> Primary and warehouse routes</span>
            <span><i class="network-map-dash" aria-hidden="true"></i> Alternate supplier route</span>
            @if ($scenario && $supplier)
                <span><i class="network-map-outage" aria-hidden="true"></i> Simulated outage</span>
            @endif
        </div>

        <div class="network-map-viewport" tabindex="0" role="region" aria-label="Supply network diagram. A list of routes follows.">
            <div class="network-map-graph">
                <h3>Suppliers</h3>
                <h3>Manufacturing</h3>
                <h3>Distribution</h3>

                <div class="network-map-sources">
                    @foreach ($suppliers as $source)
                        @php
                            $outage = $scenario && $supplier?->id === $source->id;
                            $primaryKey = $source->id.':primary';
                            $alternateKey = $source->id.':alternate';
                        @endphp
                        <a class="network-map-node network-map-link network-map-primary {{ $outage ? 'network-map-affected' : '' }}"
                            href="{{ route('supply-network.index', array_merge($scenarioQuery, request()->query('detail_supplier') === $primaryKey ? [] : ['detail_supplier' => $primaryKey])) }}#supply-network"
                            @if ($supplierDetail && request()->query('detail_supplier') === $primaryKey) aria-current="true" @endif>
                            <span class="flow-icon flow-icon--supplier" aria-hidden="true"><span></span></span>
                            <div>
                                <span class="network-map-tag">{{ $source->material }} · Primary</span>
                                <strong>{{ $source->name }}</strong>
                                @if ($outage)
                                    <span class="network-map-node-status">Simulated outage</span>
                                @endif
                            </div>
                        </a>
                        <a class="network-map-node network-map-link network-map-alternate"
                            href="{{ route('supply-network.index', array_merge($scenarioQuery, request()->query('detail_supplier') === $alternateKey ? [] : ['detail_supplier' => $alternateKey])) }}#supply-network"
                            @if ($supplierDetail && request()->query('detail_supplier') === $alternateKey) aria-current="true" @endif>
                            <span class="flow-icon flow-icon--supplier" aria-hidden="true"><span></span></span>
                            <div>
                                <span class="network-map-tag">{{ $source->material }} · Alternate</span>
                                <strong>{{ $source->alternate }}</strong>
                            </div>
                        </a>
                    @endforeach
                </div>

                <div class="network-map-center">
                    <a class="network-map-node network-map-factory network-stock-link" href="{{ route('supply-network.index', array_merge($scenarioQuery, $selectedLocation === 'pune-factory' ? [] : ['detail_location' => 'pune-factory'])) }}#{{ $selectedLocation === 'pune-factory' ? 'supply-network' : 'location-details' }}"
                        @if ($selectedLocation === 'pune-factory') aria-current="true" @endif>
                        <span class="flow-icon flow-icon--factory" aria-hidden="true"><span></span></span>
                        <div>
                            <span class="network-map-tag">Furniture manufacturing</span>
                            <strong>Pune Factory</strong>
                        </div>
                    </a>
                </div>

                <div class="network-map-destinations">
                    @foreach ($warehouseNames as $name)
                        @php($locationKey = Str::slug($name.' Warehouse'))
                        <a class="network-map-node network-map-warehouse network-stock-link" href="{{ route('supply-network.index', array_merge($scenarioQuery, $selectedLocation === $locationKey ? [] : ['detail_location' => $locationKey])) }}#{{ $selectedLocation === $locationKey ? 'supply-network' : 'location-details' }}"
                            @if ($selectedLocation === $locationKey) aria-current="true" @endif>
                            <span class="flow-icon flow-icon--warehouse" aria-hidden="true"><span></span></span>
                            <div>
                                <span class="network-map-tag">Distribution warehouse</span>
                                <strong>{{ $name }} Warehouse</strong>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="network-map-routes">
            <h3>Routes by material</h3>
            <ul>
                @foreach ($suppliers as $source)
                    @php($outage = $scenario && $supplier?->id === $source->id)
                    <li><strong>{{ $source->material }}</strong>: {{ $source->name }}
                        (primary{{ $outage ? ', simulated outage' : '' }}) or {{ $source->alternate }}
                        (alternate) supplies Pune Factory.</li>
                @endforeach
                <li><strong>Finished furniture</strong>: Pune Factory supplies
                    {{ collect($warehouseNames)->map(fn ($name) => $name.' Warehouse')->join(', ', ' and ') }}.</li>
            </ul>
        </div>
    </section>

    @if ($supplierDetail)
        <section class="panel supplier-detail" id="supplier-details" tabindex="-1" aria-labelledby="supplier-detail-title">
            <h2 id="supplier-detail-title">{{ $supplierDetail['name'] }}</h2>
            <p>{{ $supplierDetail['material'] }} · {{ ucfirst($supplierDetail['role']) }} supplier</p>

            <dl class="supplier-detail-facts">
                <div>
                    <dt>Price per unit</dt>
                    <dd>{{ $supplierDetail['unitPrice'] === null ? 'Unavailable' : '₹'.number_format($supplierDetail['unitPrice']) }}</dd>
                </div>
                @if ($supplierDetail['unitPrice'] !== null && $supplierDetail['quantity'] !== null && $supplierDetail['nextDelivery'] !== null)
                    <div>
                        <dt>Scheduled delivery total</dt>
                        <dd>₹{{ number_format($supplierDetail['quantity'] * $supplierDetail['unitPrice']) }}</dd>
                    </div>
                @endif
                @if ($supplierDetail['blockedThrough'])
                    <div>
                        <dt>No scheduled deliveries during outage</dt>
                        <dd>{{ $scenario['start']->format('d M Y') }} to {{ $supplierDetail['blockedThrough'] }}</dd>
                    </div>
                @endif
                @if ($supplierDetail['nextDelivery'])
                    <div>
                        <dt>{{ $supplierDetail['blockedThrough'] ? 'First delivery after the outage' : 'Next scheduled delivery' }}</dt>
                        <dd>{{ $supplierDetail['nextDelivery'] }}</dd>
                    </div>
                @else
                    <div>
                        <dt>Delivery schedule</dt>
                        <dd>On request</dd>
                    </div>
                @endif
                @if ($supplierDetail['quantity'] !== null)
                    <div>
                        <dt>Expected quantity</dt>
                        <dd>{{ number_format($supplierDetail['quantity']) }} units</dd>
                    </div>
                @endif
                @if ($supplierDetail['interval'] !== null)
                    <div>
                        <dt>Delivery cadence</dt>
                        <dd>Every {{ $supplierDetail['interval'] }} {{ Str::plural('day', $supplierDetail['interval']) }}</dd>
                    </div>
                @endif
                @if ($supplierDetail['lead'] !== null)
                    <div>
                        <dt>Lead time</dt>
                        <dd>{{ $supplierDetail['lead'] }} {{ Str::plural('day', $supplierDetail['lead']) }}</dd>
                    </div>
                @endif
                @if ($supplierDetail['capacity'] !== null)
                    <div>
                        <dt>Daily capacity</dt>
                        <dd>{{ number_format($supplierDetail['capacity']) }} units</dd>
                    </div>
                @endif
            </dl>

            @if ($supplierDetail['laterDeliveries'])
                <p class="supplier-detail-schedule"><strong>Later scheduled deliveries</strong> {{ implode(', ', $supplierDetail['laterDeliveries']) }}</p>
            @endif

            <details class="supplier-delivery-history">
                <summary>Delivery history</summary>
                @if ($supplierDetail['receipts']->isNotEmpty())
                    <div class="table-wrap" tabindex="0" role="region" aria-label="Inventory receipts for {{ $supplierDetail['name'] }}">
                        <table>
                            <thead>
                                <tr><th scope="col">Reference</th><th scope="col">Delivered on</th><th scope="col">Units</th><th scope="col">Price per unit</th><th scope="col">Total amount</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($supplierDetail['receipts'] as $receipt)
                                    <tr>
                                        <th scope="row">{{ $receipt->reference }}</th>
                                        <td>{{ $receipt->delivered_on }}</td>
                                        <td>{{ number_format($receipt->units) }}</td>
                                        <td>₹{{ number_format($receipt->unit_price) }}</td>
                                        <td>₹{{ number_format($receipt->units * $receipt->unit_price) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p>No past inventory receipts for this supplier.</p>
                @endif
            </details>
        </section>
    @endif
    @if ($selectedLocation)
        <section class="panel location-stock" id="location-details" tabindex="-1" aria-labelledby="location-stock-title">
            <h2 id="location-stock-title">{{ Str::headline($selectedLocation) }}</h2>
            <p>Sample stock as of {{ \Carbon\CarbonImmutable::parse($snapshot)->format('d M Y') }}.</p>
            @if ($selectedLocation === 'pune-factory')
                <h3>Remaining material units</h3>
                <dl class="supplier-detail-facts">
                    @foreach ($locationStock->get('Pune Factory', collect()) as $entry)
                        <div><dt>{{ $entry->material }}</dt><dd>{{ number_format($entry->units) }} units</dd></div>
                    @endforeach
                </dl>
                <details class="supplier-delivery-history">
                <summary>Daily material usage</summary>
                <p>{{ \Carbon\CarbonImmutable::parse($snapshot)->subDays(7)->format('d M Y') }}–{{ \Carbon\CarbonImmutable::parse($snapshot)->subDay()->format('d M Y') }}</p>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Date</th><th>Material</th><th>Units used</th></tr></thead>
                        <tbody>
                            @forelse ($factoryUsage as $usage)
                                <tr><td>{{ $usage->used_on }}</td><td>{{ $usage->material }}</td><td>{{ number_format($usage->units) }}</td></tr>
                            @empty
                                <tr><td colspan="3">No daily usage recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                </details>
            @else
                <h3>Raw material reserves</h3>
                <dl class="supplier-detail-facts">
                    @forelse ($locationStock->flatten(1) as $entry)
                        <div><dt>{{ $entry->material }}</dt><dd>{{ number_format($entry->units) }} units</dd></div>
                    @empty
                        <div><dt>Stock snapshot</dt><dd>Unavailable</dd></div>
                    @endforelse
                </dl>
                <h3>Remaining products</h3>
                <dl class="supplier-detail-facts">
                    @foreach ($warehouseProducts as $product)
                        <div><dt>{{ $product->product }}</dt><dd>{{ number_format($product->units) }} units</dd></div>
                    @endforeach
                </dl>
                <h3>Products sold in the previous 30 days</h3>
                <p>{{ \Carbon\CarbonImmutable::parse($snapshot)->subDays(30)->format('d M Y') }}–{{ \Carbon\CarbonImmutable::parse($snapshot)->subDay()->format('d M Y') }}</p>
                @if ($warehouseProducts->isNotEmpty())
                    <div class="chart-frame warehouse-sales-chart">
                        <div class="chart-axis" aria-hidden="true"><span>{{ $salesScale }}</span><span>{{ $salesScale / 2 }}</span><span>0</span></div>
                        <ul class="supplier-bars vertical-plot" aria-label="Warehouse products sold" style="--supplier-count: {{ $warehouseProducts->count() }}">
                            @foreach ($warehouseProducts as $product)
                                <li>
                                    <div class="supplier-bar-label"><span>{{ $product->product }}</span><strong>{{ number_format($product->sold) }}</strong></div>
                                    <span class="supplier-bar-slot" aria-hidden="true"><span class="chart-column tone-1" style="--bar-height: {{ 100 * $product->sold / $salesScale }}%"></span></span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <p>No product stock or sales recorded.</p>
                @endif
            @endif
        </section>
    @endif
@endsection
