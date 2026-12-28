<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->role === 'admin' ? 'admin.page' : 'employee.page', ['page' => 'dashboard']);
        }

        return view('auth.login', $this->signInDetails($request));
    }

    /**
     * Show a short "please wait" page for the link in the new account email, which then opens the
     * login form with the account type and username already filled in.
     */
    public function redirectToLogin(Request $request): View
    {
        return view('auth.redirect', ['loginUrl' => route('login', $this->signInDetails($request))]);
    }

    /**
     * Read the account type and username that a sign-in link carries. Passwords are never read from
     * a link, because links are kept in browser history and server logs.
     *
     * @return array{role: string, username: string}
     */
    private function signInDetails(Request $request): array
    {
        $username = $request->query('username');

        return [
            'role' => $request->query('role') === 'employee' ? 'employee' : 'admin',
            'username' => is_string($username) ? Str::limit(trim($username), 255, '') : '',
        ];
    }

    public function login(Request $request): RedirectResponse
    {
        $request->merge(['email' => $request->input('username', $request->input('email'))]);

        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'role' => ['required', 'in:admin,employee'],
        ]);

        $loginIdentifier = Str::lower(trim($credentials['email']));
        $ipAddress = (string) $request->ip();
        $accountKey = 'login:account:'.hash('sha256', $loginIdentifier.'|'.$ipAddress);
        $ipKey = 'login:ip:'.hash('sha256', $ipAddress);

        if (RateLimiter::tooManyAttempts($accountKey, 5) || RateLimiter::tooManyAttempts($ipKey, 30)) {
            return back()
                ->withErrors(['email' => 'Too many sign-in attempts. Please wait before trying again.'])
                ->onlyInput('email', 'role');
        }

        if ($request->filled('website')) {
            RateLimiter::hit($accountKey, 300);
            RateLimiter::hit($ipKey, 60);

            return back()
                ->withErrors(['email' => 'The username or email, password, or selected account type is incorrect.'])
                ->onlyInput('email', 'role');
        }

        $account = User::query()->where('username', $loginIdentifier)->first()
            ?? User::query()->where('email', $loginIdentifier)->first();

        if (! $account || ! Auth::attempt(['id' => $account->id, 'password' => $credentials['password'], 'active' => true]) || Auth::user()->role !== $credentials['role']) {
            RateLimiter::hit($accountKey, 300);
            RateLimiter::hit($ipKey, 60);
            Auth::logout();
            $request->session()->regenerate();

            return back()->withErrors(['email' => 'The username or email, password, or selected account type is incorrect.'])->onlyInput('email', 'role');
        }

        $user = Auth::user();
        RateLimiter::clear($accountKey);
        RateLimiter::clear($ipKey);
        $request->session()->regenerate();

        return redirect()->route($user->role === 'admin' ? 'admin.page' : 'employee.page', ['page' => 'dashboard']);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
