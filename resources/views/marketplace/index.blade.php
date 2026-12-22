@extends('layouts.workspace')

@section('title', 'Marketplace')

@section('content')
    @include('marketplace.partials.header', ['active' => 'buy'])

    @if (session('purchaseSaved'))
        @include('marketplace.partials.confirmation')
    @endif
    @if ($errors->any())
        <div class="purchase-errors" role="alert">
            <strong>Check your purchase details.</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if ($catalog->isEmpty())
        <p>No suppliers with available prices are listed yet.</p>
    @else
        <form id="purchase-form" class="purchase-form" method="post" action="{{ route('marketplace.store') }}">
            @csrf
            <input type="hidden" name="submission_key" value="{{ old('submission_key', $submissionKey) }}">
            <fieldset class="supplier-catalog">
                <legend>Our suppliers</legend>
                <div class="catalog-grid">
                    @foreach ($catalog as $item)
                        <label class="catalog-option">
                            <input type="radio" name="supplier" value="{{ $item['key'] }}" data-unit-price="{{ $item['unitPrice'] }}" required @checked(old('supplier') === $item['key'])>
                            <span class="catalog-description">
                                <strong>{{ $item['name'] }}</strong>
                                <span>{{ $item['material'] }}</span>
                                <span class="catalog-price">₹{{ number_format($item['unitPrice']) }} <small>/ unit</small></span>
                                <small>{{ ucfirst($item['role']) }} supplier</small>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="purchase-workspace">
                <section class="purchase-fields" aria-labelledby="purchase-details-title">
                    <h2 id="purchase-details-title">Purchase details</h2>
                    <div class="purchase-field-grid">
                        <div>
                            <label for="purchase-quantity">Quantity per delivery</label>
                            <input id="purchase-quantity" name="quantity" type="number" min="1" max="100000" step="1" value="{{ old('quantity') }}" required placeholder="e.g. 100">
                        </div>
                        <div>
                            <label for="purchase-deadline">First delivery deadline</label>
                            <input id="purchase-deadline" name="delivery_deadline" type="date" min="{{ $today }}" value="{{ old('delivery_deadline') }}" required>
                        </div>
                    </div>
                    <fieldset class="purchase-frequency">
                        <legend>Delivery frequency</legend>
                        <label><input type="radio" name="mode" value="once" @checked(old('mode', 'once') === 'once')> One-time</label>
                        <label><input type="radio" name="mode" value="recurring" @checked(old('mode') === 'recurring')> Recurring</label>
                    </fieldset>
                    <div class="purchase-field-grid recurring-fields" id="recurring-fields">
                        <div>
                            <label for="purchase-interval">Every how many days?</label>
                            <input id="purchase-interval" name="interval_days" type="number" min="1" max="365" step="1" value="{{ old('interval_days') }}" placeholder="e.g. 7">
                        </div>
                        <div>
                            <label for="purchase-end">Schedule end date</label>
                            <input id="purchase-end" name="end_date" type="date" min="{{ $today }}" value="{{ old('end_date') }}">
                        </div>
                    </div>
                    <p class="purchase-note">Each recurring delivery uses the same quantity and price. Choose an end date within one year of the first deadline.</p>
                </section>

                <section class="panel purchase-review" aria-labelledby="purchase-review-title">
                    <h2 id="purchase-review-title">Review purchase</h2>
                    <div aria-live="polite" aria-atomic="true">
                        <p id="purchase-equation">Select a supplier and enter a quantity.</p>
                        <dl>
                            <div><dt>Cost per delivery</dt><dd id="purchase-cost">—</dd></div>
                            <div><dt>Requested deliveries</dt><dd id="purchase-count">—</dd></div>
                            <div><dt>Total requested cost</dt><dd id="purchase-total">—</dd></div>
                        </dl>
                        <p id="purchase-dates"></p>
                    </div>
                    <p class="purchase-note">Local demo purchase requests are saved as pending supplier confirmation. Your delivery deadline is the date you request from the supplier.</p>
                    <button class="button primary" type="submit">Place purchase request</button>
                </section>
            </div>
        </form>
    @endif

    <script>
        (() => {
            const form = document.getElementById('purchase-form');
            if (!form) return;

            const quantity = form.elements.quantity;
            const deadline = form.elements.delivery_deadline;
            const interval = form.elements.interval_days;
            const end = form.elements.end_date;
            const recurringFields = document.getElementById('recurring-fields');
            const money = (value) => '₹' + value.toLocaleString('en-IN');
            const dayNumber = (value) => value ? Date.parse(value + 'T00:00:00Z') / 86400000 : NaN;

            const update = () => {
                const recurring = form.elements.mode.value === 'recurring';
                recurringFields.hidden = !recurring;
                interval.required = recurring;
                end.required = recurring;
                end.min = deadline.value || '{{ $today }}';
                const supplier = form.querySelector('input[name="supplier"]:checked');
                const units = Number(quantity.value);
                const validQuantity = quantity.value !== '' && quantity.validity.valid;
                const price = supplier ? Number(supplier.dataset.unitPrice) : null;
                const cost = supplier && validQuantity ? units * price : null;
                const first = dayNumber(deadline.value);
                const last = dayNumber(end.value);
                const days = Number(interval.value);
                let count = deadline.value && deadline.validity.valid ? 1 : null;
                if (recurring) {
                    count = interval.value && interval.validity.valid && end.value
                        && end.validity.valid && last >= first && last - first <= 365
                        ? Math.floor((last - first) / days) + 1 : null;
                }
                document.getElementById('purchase-equation').textContent = cost === null
                    ? 'Select a supplier and enter a quantity.'
                    : units.toLocaleString('en-IN') + ' units × ' + money(price) + ' per unit = ' + money(cost);
                document.getElementById('purchase-cost').textContent = cost === null ? '—' : money(cost);
                document.getElementById('purchase-count').textContent = count === null ? '—' : count;
                document.getElementById('purchase-total').textContent = cost === null || count === null ? '—' : money(cost * count);
                const dates = [];
                for (let index = 0; count !== null && index < Math.min(count, 4); index++) {
                    dates.push(new Date((first + index * (recurring ? days : 0)) * 86400000).toLocaleDateString('en-GB', {timeZone: 'UTC', day: 'numeric', month: 'short', year: 'numeric'}));
                }
                document.getElementById('purchase-dates').textContent = dates.length
                    ? 'Requested by ' + dates.join(', ') + (count > dates.length ? ', and ' + (count - dates.length) + ' more dates.' : '.') : '';
            };
            let selectedSupplier = form.querySelector('input[name="supplier"]:checked');
            form.querySelectorAll('input[name="supplier"]').forEach((supplier) => {
                supplier.addEventListener('click', () => {
                    supplier.checked = selectedSupplier !== supplier;
                    selectedSupplier = supplier.checked ? supplier : null;
                    update();
                });
                supplier.addEventListener('change', () => {
                    selectedSupplier = form.querySelector('input[name="supplier"]:checked');
                });
            });
            form.addEventListener('input', update);
            form.addEventListener('change', update);
            update();
        })();
    </script>
@endsection
