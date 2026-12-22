@php
    $navigation = $workspaceNavigation ?? [
        'overview' => 'Overview',
        'supply-network.index' => 'Supply network',
        'marketplace.index' => 'Marketplace',
        'simulations.index' => 'Simulations',
        'recovery-plans.index' => 'Recovery plans',
        'affected-orders.index' => 'Affected orders',
    ];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ $workspaceName ?? 'SCGence' }}</title>
    <link rel="stylesheet" href="{{ asset('css/scgence.css') }}">
    <link rel="stylesheet" href="{{ asset('css/workspace-switcher.css') }}">
    <script>
        (() => {
            const chartAnimationKey = 'scgence:overview-chart-animation';

            try {
                const pending = JSON.parse(sessionStorage.getItem(chartAnimationKey));
                sessionStorage.removeItem(chartAnimationKey);

                if (pending?.url === location.href && pending.expiresAt > Date.now()) {
                    document.documentElement.dataset.overviewGrow = '';
                }
            } catch {
                // The links still work when session storage is unavailable.
            }

            document.addEventListener('click', (event) => {
                if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
                    return;
                }

                const link = event.target instanceof Element ? event.target.closest('a[data-overview-link]') : null;
                if (!link || link.origin !== location.origin || (link.target && link.target !== '_self')) {
                    return;
                }

                try {
                    sessionStorage.setItem(chartAnimationKey, JSON.stringify({ url: link.href, expiresAt: Date.now() + 30000 }));
                } catch {
                    // The browser can continue navigating without the chart animation.
                }
            });
        })();
    </script>
</head>
<body>
<a class="skip-link" href="#main">Skip to main content</a>
<div class="workspace">
    <header class="workspace-header">
        <div class="workspace-header-inner">
            <div class="workspace-brand">
                @include('partials.workspace-switcher')
            <a class="wordmark" href="{{ $workspaceHome ?? route('overview', $scenarioQuery) }}">
                <span class="wordmark-icon" aria-hidden="true"><i></i><i></i><i></i></span>
                @if(isset($workspaceSubtitle))
                    <span class="wordmark-copy">
                        <span class="wordmark-title">{{ $workspaceBrand ?? $workspaceName ?? 'SCGence' }}</span>
                        <small>{{ $workspaceSubtitle }}</small>
                    </span>
                @else
                    <span>{{ $workspaceBrand ?? $workspaceName ?? 'SCGence' }}</span>
                @endif
            </a>
            </div>
            <nav class="workspace-nav" aria-label="Workspace">
                @foreach ($navigation as $name => $label)
                    @php
                        $parameters = match ($name) {
                            'recovery-plans.index', 'affected-orders.index' => $selectedRun ? ['run' => $selectedRun->id] : [],
                            'simulations.index', 'marketplace.index' => [],
                            default => $scenarioQuery,
                        };
                    @endphp
                    <a href="{{ route($name, $parameters) }}" @if ($name === 'overview') data-overview-link @endif @if ($screen === $name) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="workspace-identity">
                <span><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->role_label }} · Oakline Industries</small></span>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="workspace-signout" type="submit">Sign out</button></form>
            </div>
        </div>
    </header>

    <main id="main" class="main" tabindex="-1">
        @if ($scenario)
            <div class="scenario-banner workspace-scenario" aria-label="Current scenario">
                <span class="scenario-indicator" aria-hidden="true">!</span>
                <strong>{{ $supplier->name }} unavailable for {{ $scenario['duration'] }} {{ Str::plural('day', $scenario['duration']) }}</strong>
                <span>From {{ $scenario['start']->format('d M Y') }}</span>
                <span class="simulation-label">Simulation only</span>
            </div>
        @endif

        @yield('content')

        <footer>{{ $workspaceFooter ?? 'Sample data · Estimates depend on scenario assumptions.' }}</footer>
    </main>
</div>
</body>
</html>
