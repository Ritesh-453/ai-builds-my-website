<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (session('admin_authenticated')) {
            return redirect()->route('businesses.index');
        }
        return view('auth.admin-login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:500'],
        ]);

        $key = 'admin-login:'.Str::lower($validated['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['email' => 'Too many attempts. Please try again in a minute.']);
        }

        $email = (string) config('admin.email');
        $password = (string) config('admin.password');
        $valid = $email !== '' && $password !== ''
            && hash_equals($email, $validated['email'])
            && hash_equals($password, $validated['password']);

        if (! $valid) {
            RateLimiter::hit($key, 60);
            return back()->withErrors(['email' => 'The supplied credentials are incorrect.'])->onlyInput('email');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('admin_authenticated', true);
        return redirect()->intended(route('businesses.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }
}
