<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const DEMO_ACCOUNTS = [
        'invoice_team' => 'staff@invoice.test',
        'manager' => 'admin@invoice.test',
        'production_team' => 'production@scgence.test',
    ];

    public function showLogin(Request $request)
    {
        return view('auth.login', ['showDemoLogin' => $this->allowsDemoLogin($request)]);
    }

    public function demoLogin(Request $request)
    {
        abort_unless($this->allowsDemoLogin($request), 404);
        $role = $request->validate(['role' => 'required|in:manager,invoice_team,production_team'])['role'];
        $user = User::where('email', self::DEMO_ACCOUNTS[$role])->where('role', $role)->first();
        if (! $user) {
            throw ValidationException::withMessages(['role' => 'The demo account has not been set up.']);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return redirect()->route($user->homeRoute());
    }

    private function allowsDemoLogin(Request $request): bool
    {
        return app()->environment('local')
            && config('invoices.demo_quick_sign_in') === true
            && in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)
            && in_array($request->getHost(), ['localhost', '127.0.0.1', '[::1]', '::1'], true)
            && ! $request->headers->has('Forwarded')
            && ! $request->headers->has('X-Forwarded-For')
            && ! $request->headers->has('X-Forwarded-Host');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string|max:200']);
        $credentials['email'] = strtolower($credentials['email']);

        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }

        if (! array_key_exists($request->user()->role, User::ROLES)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages(['email' => 'This account has no assigned workspace role. Contact your manager.']);
        }

        $request->session()->regenerate();

        $request->session()->forget('url.intended');

        return redirect()->route($request->user()->homeRoute());
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
