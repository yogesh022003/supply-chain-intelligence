<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Invoice dashboard') · Invoice Review</title>
    <link rel="stylesheet" href="{{ asset('invoice.css') }}">
    <link rel="stylesheet" href="{{ asset('css/workspace-switcher.css') }}">
    <script src="{{ asset('invoice.js') }}" defer></script>
    @stack('head')
</head>
<body>
@auth
<div class="shell">
<header class="topbar">
    <div class="workspace-brand">
    @include('partials.workspace-switcher')
    <a class="brand" href="{{ route(auth()->user()->isManager() ? 'admin.dashboard' : 'dashboard') }}"><span class="brand-icon" aria-hidden="true">▤</span>Invoice Review</a>
    </div>
    <details class="account">
        <summary><span class="avatar">{{ collect(preg_split('/\s+/', auth()->user()->name))->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}</span><span><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->role_label }}</small></span><span aria-hidden="true">⌄</span></summary>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="text-button">Sign out</button></form>
    </details>
</header>
    <nav class="sidebar" aria-label="Workspace navigation">
        <a class="brand" href="{{ route(auth()->user()->isManager() ? 'admin.dashboard' : 'dashboard') }}"><span class="brand-icon" aria-hidden="true">▤</span>Invoice Review</a>
        @if(auth()->user()->isManager())
        <a href="{{ route('admin.dashboard') }}" @class(['nav-link', 'active' => request()->routeIs('admin.dashboard')])><span aria-hidden="true">▦</span>Manager dashboard</a>
        <a href="{{ route('admin.suppliers') }}" @class(['nav-link', 'active' => request()->routeIs('admin.suppliers*')])><span aria-hidden="true">◇</span>Suppliers</a>
        @endif
        @foreach (['dashboard' => ['⌂', 'Dashboard'], 'invoices' => ['▤', 'Invoices'], 'history' => ['◷', 'Review history']] as $name => [$icon, $label])
            @php($active = request()->routeIs($name, $name.'.*'))
            <a href="{{ route($name) }}" @class(['nav-link', 'active' => $active]) @if($active) aria-current="page" @endif><span aria-hidden="true">{{ $icon }}</span>{{ $label }}</a>
        @endforeach
    </nav>
    <main class="workspace" id="main">
        @if(session('notice')) <div class="notice" role="status">{{ session('notice') }}</div> @endif
        @include('invoice-review.partials.errors')
        @yield('content')
    </main>
</div>
@else
    @yield('guest')
@endauth
</body>
</html>
