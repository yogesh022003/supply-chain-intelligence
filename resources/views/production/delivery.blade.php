@extends('production.layout')
@section('title', 'Delivery')
@section('production-content')
    <header class="page-header"><div><h1>Delivery</h1><p>Load ready products at Pune Factory and choose their destination warehouse.</p></div><span class="production-sample-label">Sample partners and capacities</span></header>
    @if(session('dispatchedReference'))<p class="run-status" role="status">Dispatch {{ session('dispatchedReference') }} recorded. Factory ready quantities have been updated.</p>@endif
    @if($errors->any())<div class="purchase-errors" role="alert"><strong>Check your dispatch.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if($readyBatches->isEmpty())
        <section class="production-empty"><h2>No products ready to dispatch</h2><p>New ready batches will appear here when available.</p><a class="button secondary" href="{{ route('production.factory') }}">View factory</a></section>
    @elseif($trucks->isEmpty())
        <section class="production-empty"><h2>No delivery partners configured</h2><p>Add the sample delivery partners before dispatching a load.</p></section>
    @else
        <form method="post" action="{{ route('production.dispatch') }}" id="production-dispatch-form">
            @csrf
            <input type="hidden" name="submission_key" value="{{ old('submission_key', $submissionKey) }}">
            <fieldset class="dispatch-partners">
                <legend>Assign a delivery partner and truck</legend>
                <p class="purchase-note">Choose one partner for this load. Each partner has one truck. Names and phone numbers are fictional placeholders.</p>
                <div class="dispatch-partner-grid">
                    @foreach($trucks as $truck)
                        <label class="dispatch-partner-card">
                            <input type="radio" name="truck_id" value="{{ $truck->id }}" data-capacity="{{ $truck->capacity_points }}" data-truck="{{ $truck->code }}" @checked((string)old('truck_id') === (string)$truck->id) required>
                            <span><strong>{{ $truck->partner->name }}</strong><small>Partner {{ $truck->partner->code }}</small><small>Phone: {{ $truck->partner->phone }}</small><b>{{ $truck->code }}</b><span class="dispatch-capacities">@foreach($truck->capacities() as $product => $capacity)<small>{{ $product }}: {{ $capacity }} units</small>@endforeach</span></span>
                        </label>
                    @endforeach
                </div>
                <p class="purchase-note">Capacities show a full truck carrying only that product. Mixed products share the same space.</p>
            </fieldset>
            <div class="dispatch-workspace">
                <section aria-labelledby="dispatch-products-title">
                    <h2 id="dispatch-products-title">Products ready to deliver</h2>
                    <div class="table-wrap" tabindex="0" role="region" aria-label="Ready products for dispatch">
                        <table><thead><tr><th scope="col">Batch</th><th scope="col">Product</th><th scope="col">Available</th><th scope="col">Quantity to load</th></tr></thead><tbody>
                        @foreach($readyBatches as $batch)
                            <tr><th scope="row">{{ $batch->reference }}</th><td>{{ $batch->product }}</td><td>{{ number_format($batch->available_quantity) }} units</td><td><input class="dispatch-quantity" type="number" name="quantities[{{ $batch->id }}]" data-product="{{ $batch->product }}" data-points="{{ $productPoints[$batch->product] ?? 0 }}" min="0" max="{{ $batch->available_quantity }}" step="1" value="{{ old('quantities.'.$batch->id) }}" placeholder="0" aria-label="Quantity of {{ $batch->product }} from {{ $batch->reference }}"></td></tr>
                        @endforeach
                        </tbody></table>
                    </div>
                </section>
                <section class="dispatch-review" aria-labelledby="dispatch-load-title">
                    <h2 id="dispatch-load-title">Truck load</h2>
                    <div aria-live="polite" aria-atomic="true"><p id="dispatch-truck-label">Select a delivery partner and truck.</p><meter id="dispatch-load-meter" min="0" max="100" value="0" aria-label="Truck capacity used">0%</meter><strong id="dispatch-load-label">No load selected</strong><p id="dispatch-load-summary"></p><p class="field-error" id="dispatch-load-error"></p></div>
                    <label for="dispatch-warehouse">Destination warehouse</label><select id="dispatch-warehouse" name="warehouse" required><option value="">Choose a warehouse</option>@foreach($warehouses as $key => $name)<option value="{{ $key }}" @selected(old('warehouse') === $key)>{{ $name }}</option>@endforeach</select>
                    <p class="purchase-note">Ready quantities decrease when you dispatch. Warehouse stock is updated only by a future receiving workflow.</p>
                    <button class="button primary" id="dispatch-submit" type="submit">Dispatch load</button>
                </section>
            </div>
        </form>
        <script>
            (() => {
                const form = document.getElementById('production-dispatch-form');
                const fields = [...form.querySelectorAll('.dispatch-quantity')];
                const button = document.getElementById('dispatch-submit');
                const update = () => {
                    const truck = form.querySelector('[name="truck_id"]:checked');
                    let points = 0, total = 0, invalid = false;
                    const products = new Map();
                    fields.forEach(field => {
                        const quantity = Number(field.value);
                        if (field.value && (!field.validity.valid || !Number.isInteger(quantity) || Number(field.dataset.points) <= 0)) invalid = true;
                        if (quantity > 0) {
                            total += quantity;
                            points += quantity * Number(field.dataset.points);
                            products.set(field.dataset.product, (products.get(field.dataset.product) || 0) + quantity);
                        }
                    });
                    const percent = truck ? points / Number(truck.dataset.capacity) * 100 : 0;
                    document.getElementById('dispatch-truck-label').textContent = truck ? 'Assigned truck: ' + truck.dataset.truck : 'Select a delivery partner and truck.';
                    document.getElementById('dispatch-load-meter').value = Math.min(percent, 100);
                    document.getElementById('dispatch-load-label').textContent = truck ? percent.toFixed(1) + '% of capacity used' : 'Select a truck to see capacity';
                    document.getElementById('dispatch-load-summary').textContent = total ? [...products].map(([name, quantity]) => quantity + ' ' + name.toLowerCase()).join(' + ') : 'Enter quantities from ready batches.';
                    document.getElementById('dispatch-load-error').textContent = invalid ? 'Enter whole quantities within the available stock.' : percent > 100 ? 'This load exceeds truck capacity.' : '';
                    button.disabled = !truck || total < 1 || invalid || percent > 100 || !form.elements.warehouse.value;
                };
                form.addEventListener('input', update);
                form.addEventListener('change', update);
                form.addEventListener('submit', () => { button.disabled = true; });
                update();
            })();
        </script>
    @endif
    <section class="production-section" aria-labelledby="dispatch-history-title">
        <h2 id="dispatch-history-title">Dispatch history</h2>
        @if($dispatches->isEmpty())<p>No dispatches yet.</p>@else
            <div class="table-wrap" tabindex="0" role="region" aria-label="Production dispatch history"><table><thead><tr><th scope="col">Dispatch</th><th scope="col">Partner and truck</th><th scope="col">Warehouse</th><th scope="col">Products loaded</th><th scope="col">Truck used</th><th scope="col">Recorded</th><th scope="col">Status</th></tr></thead><tbody>
            @foreach($dispatches as $dispatch)
                <tr><th scope="row">{{ $dispatch->reference }}</th><td>{{ $dispatch->partner_name }}<small class="purchase-schedule-ref">{{ $dispatch->partner_code }} · {{ $dispatch->truck_code }}</small><small class="purchase-schedule-ref">{{ $dispatch->partner_phone }}</small></td><td>{{ $warehouses[$dispatch->warehouse] ?? $dispatch->warehouse }}</td><td>@foreach($dispatch->items as $item)<small class="dispatch-item">{{ $item->quantity }} {{ $item->product }} · {{ $item->batch_reference }}</small>@endforeach</td><td>{{ $dispatch->load_percent }}%</td><td>{{ $dispatch->created_at->format('d M Y, H:i') }}</td><td><span class="production-status is-active">Dispatched</span></td></tr>
            @endforeach
            </tbody></table></div>
            <nav class="purchase-pagination" aria-label="Dispatch history pages">@if($dispatches->previousPageUrl())<a class="button secondary" href="{{ $dispatches->previousPageUrl() }}">Previous</a>@endif<span>Page {{ $dispatches->currentPage() }} of {{ $dispatches->lastPage() }}</span>@if($dispatches->nextPageUrl())<a class="button secondary" href="{{ $dispatches->nextPageUrl() }}">Next</a>@endif</nav>
        @endif
    </section>
@endsection
