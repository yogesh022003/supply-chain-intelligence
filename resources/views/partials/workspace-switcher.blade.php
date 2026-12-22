<details class="workspace-switcher">
    <summary aria-label="Switch workspace" title="Switch workspace"><svg aria-hidden="true" width="12" height="6" viewBox="0 0 12 6"><path d="M0 0H12L6 6Z" fill="currentColor"/></svg></summary>
    <nav aria-label="Choose workspace">
        @if(auth()->user()?->canAccessWorkspace('scgence'))<a href="{{ route('overview') }}" @if (!request()->is('invoice-review*', 'production', 'production/*')) aria-current="page" @endif>SCGence</a>@endif
        @if(auth()->user()?->canAccessWorkspace('invoice'))<a href="{{ route('dashboard') }}" @if (request()->is('invoice-review*')) aria-current="page" @endif>Invoice Review</a>@endif
        @if(auth()->user()?->canAccessWorkspace('production'))<a href="{{ route('production.factory') }}" @if (request()->is('production', 'production/*')) aria-current="page" @endif>Production</a>@endif
    </nav>
</details>
