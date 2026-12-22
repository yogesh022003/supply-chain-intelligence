<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · SCGence</title>
    <link rel="stylesheet" href="{{ asset('css/scgence.css') }}">
</head>
<body class="auth-page">
    <main class="auth-main">
        <section class="auth-intro" aria-label="SCGence">
            <div class="auth-intro-content">
                <a class="wordmark auth-brand" href="{{ route('login') }}"><span class="wordmark-icon" aria-hidden="true"><i></i><i></i><i></i></span><span>SCGence</span></a>
                <p class="auth-fullname">Supply Chain Intelligence</p>
                <h1>Optimize your supply chain workflow.</h1>
                <p class="auth-slogan">Plan smarter. Produce better. Deliver on time.</p>
            </div>
        </section>
        <div class="auth-signin">
        <section class="auth-card" aria-labelledby="sign-in-title">
            <h2 id="sign-in-title">Sign in</h2>
            <p>Access your SCGence workspace with your team account.</p>
            @if($errors->any())<div class="purchase-errors" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <form method="post" action="{{ route('login') }}" class="auth-form">
                @csrf
                <div><label for="login-email">Email address</label><input id="login-email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" autofocus required></div>
                <div><label for="login-password">Password</label><input id="login-password" type="password" name="password" autocomplete="current-password" required></div>
                <button class="button primary" type="submit">Sign in</button>
            </form>
            <p class="auth-help">Your account role determines which workspaces you can open.</p>
            @if($showDemoLogin)
                <details class="auth-demo"><summary>Local demo accounts</summary><form method="post" action="{{ route('login.demo') }}">@csrf<button class="button secondary" name="role" value="manager">Demo Manager</button><button class="button secondary" name="role" value="invoice_team">Demo Invoice team</button><button class="button secondary" name="role" value="production_team">Demo Production team</button></form></details>
            @endif
        </section>
        </div>
    </main>
</body>
</html>
