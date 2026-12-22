@extends('layouts.workspace')

@section('title', 'Disruption simulator')

@section('content')
    <header class="page-header">
        <div>
            <h1>Disruption simulator</h1>
            <p>Set a supplier outage to see how it affects Oakline’s orders.</p>
        </div>
        <a class="button secondary" href="{{ route('simulations.index') }}">Clear form</a>
    </header>

    @if (session('savedSimulation'))
        <p class="run-status" role="status">Simulation saved. You can start another one below or open the results from the history.</p>
    @endif
    @if (session('deletedSimulation'))
        <p class="run-status" role="status">Simulation deleted.</p>
    @endif

    <div class="scenario-grid">
        <section class="panel settings" id="settings" aria-labelledby="settings-title">
            <h2 id="settings-title">Scenario settings</h2>
            <form method="post" action="{{ route('simulations.store') }}">
                @csrf
                <div>
                    <label for="supplier">Supplier</label>
                    <select id="supplier" name="supplier" required @if ($validation->has('supplier')) aria-invalid="true" aria-describedby="supplier-error" @endif>
                        <option value="" @selected(! $suppliers->has($form['supplier']))>Choose a supplier</option>
                        @foreach ($suppliers as $option)
                            <option value="{{ $option->id }}" @selected($form['supplier'] === $option->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>
                    @if ($validation->has('supplier')) <p class="field-error" id="supplier-error">{{ $validation->first('supplier') }}</p> @endif
                </div>
                <div class="field-row">
                    <div>
                        <label for="start">Start date</label>
                        <input type="date" id="start" name="start" required value="{{ $form['start'] }}" min="{{ $snapshot }}" max="{{ $lastDate }}" @if ($validation->has('start')) aria-invalid="true" aria-describedby="start-error" @endif>
                        @if ($validation->has('start')) <p class="field-error" id="start-error">{{ $validation->first('start') }}</p> @endif
                    </div>
                    <div>
                        <label for="duration">Duration (days)</label>
                        <input type="number" id="duration" name="duration" required value="{{ $form['duration'] }}" min="1" max="30" step="1" @if ($validation->has('duration')) aria-invalid="true" aria-describedby="duration-error" @endif>
                        @if ($validation->has('duration')) <p class="field-error" id="duration-error">{{ $validation->first('duration') }}</p> @endif
                    </div>
                </div>
                <button class="button primary" type="submit">Run simulation <span aria-hidden="true">→</span></button>
            </form>
        </section>
    </div>

    <section class="saved-runs run-history" aria-labelledby="run-history-title">
        <h2 id="run-history-title">Simulation history</h2>
        @if ($runs->isEmpty())
            <p>No simulations yet. Run a scenario to save it here.</p>
        @else
            <div class="table-wrap" tabindex="0" role="region" aria-label="Simulation history table">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Run</th>
                            <th scope="col">Supplier</th>
                            <th scope="col">Outage start</th>
                            <th scope="col">Duration</th>
                            <th scope="col">Saved at</th>
                            <th scope="col">Results</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($runs as $run)
                            <tr>
                                <th scope="row">#{{ $run->id }}</th>
                                <td>{{ $run->supplier_name }}</td>
                                <td>{{ $run->outage_start->format('d M Y') }}</td>
                                <td>{{ $run->duration }} {{ Str::plural('day', $run->duration) }}</td>
                                <td>{{ $run->created_at->format('d M Y, H:i') }}</td>
                                <td class="run-history-links">
                                    <a href="{{ route('recovery-plans.index', ['run' => $run->id]) }}" aria-label="Recovery plans for simulation #{{ $run->id }}">Recovery plans</a>
                                    <a href="{{ route('affected-orders.index', ['run' => $run->id]) }}" aria-label="Affected orders for simulation #{{ $run->id }}">Affected orders</a>
                                    <button class="simulation-delete-icon" type="button" aria-label="Delete simulation #{{ $run->id }}" title="Delete simulation #{{ $run->id }}" data-delete-run="{{ $run->id }}" data-delete-url="{{ route('simulations.destroy', $run) }}" aria-haspopup="dialog" aria-controls="simulation-delete-dialog">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M9 6V4h6v2M5 6l1 14h12l1-14M10 10v6M14 10v6"/></svg>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
    <dialog class="purchase-confirmation simulation-delete-dialog" id="simulation-delete-dialog" aria-labelledby="simulation-delete-title" aria-describedby="simulation-delete-description">
        <h2 id="simulation-delete-title">Delete simulation?</h2>
        <p id="simulation-delete-description"></p>
        <p>This cannot be undone.</p>
        <div class="confirmation-actions">
            <button class="button secondary" id="cancel-simulation-delete" type="button" autofocus>Cancel</button>
            <form method="post" id="simulation-delete-form">
                @csrf
                @method('DELETE')
                <button class="button simulation-delete-confirm" id="confirm-simulation-delete" type="submit" disabled>Delete simulation</button>
            </form>
        </div>
    </dialog>
    <script>
        (() => {
            const dialog = document.getElementById('simulation-delete-dialog');
            const form = document.getElementById('simulation-delete-form');
            const confirmButton = document.getElementById('confirm-simulation-delete');
            document.querySelectorAll('[data-delete-run]').forEach(button => {
                button.addEventListener('click', () => {
                    form.action = button.dataset.deleteUrl;
                    document.getElementById('simulation-delete-description').textContent =
                        'Delete simulation #' + button.dataset.deleteRun + ' and its saved results?';
                    confirmButton.disabled = false;
                    dialog.showModal();
                });
            });
            document.getElementById('cancel-simulation-delete').addEventListener('click', () => dialog.close());
            dialog.addEventListener('close', () => {
                form.removeAttribute('action');
                confirmButton.disabled = true;
            });
            form.addEventListener('submit', () => { confirmButton.disabled = true; });
        })();
    </script>
@endsection
