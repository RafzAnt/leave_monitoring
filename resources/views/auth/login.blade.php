<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#063f70">
    <title>DTI Bohol | Leave Monitoring</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}" sizes="any">
    <link rel="stylesheet" href="{{ asset('css/base.css') }}?v={{ filemtime(public_path('css/base.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}?v={{ filemtime(public_path('css/login.css')) }}">
    <script src="{{ asset('js/login.js') }}?v={{ filemtime(public_path('js/login.js')) }}" defer></script>
</head>
<body class="login-page">
    <main class="auth-card" id="login-form" aria-labelledby="site-title">
        <div class="auth-brand">
            <img src="{{ asset('images/dti-logo.png') }}" alt="DTI">
            <h1 id="site-title">Leave Monitoring</h1>
            <p>DTI Bohol Provincial Office</p>
        </div>

        @if ($errors->any())
            <div class="alert alert-error" id="login-error" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <div class="login-honeypot" aria-hidden="true">
                <label for="website">Leave this field empty</label>
                <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
            </div>

            <fieldset class="auth-roles">
                <legend class="auth-hidden">Account type</legend>
                <div class="auth-role-options">
                    <label class="auth-role">
                        <input type="radio" name="role" value="admin" @checked(old('role', $role) === 'admin')>
                        <span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            Administrator
                        </span>
                    </label>
                    <label class="auth-role">
                        <input type="radio" name="role" value="employee" @checked(old('role', $role) === 'employee')>
                        <span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a7 7 0 0 1 16 0v1"/></svg>
                            Employee
                        </span>
                    </label>
                </div>
            </fieldset>

            <div class="auth-field">
                <label for="login-identifier">Username or email</label>
                <div class="auth-input">
                    <svg class="auth-input-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a7 7 0 0 1 16 0v1"/></svg>
                    <input
                        id="login-identifier"
                        type="text"
                        name="username"
                        value="{{ old('username', old('email', $username)) }}"
                        placeholder="e.g. juan.delacruz"
                        autocomplete="username"
                        required
                        @if ($username === '') autofocus @endif
                        @if ($errors->any()) aria-invalid="true" aria-describedby="login-error" @endif
                    >
                </div>
            </div>

            <div class="auth-field">
                <label for="password">Password</label>
                <div class="auth-input has-toggle">
                    <svg class="auth-input-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                    <input id="password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required @if ($username !== '') autofocus @endif>
                    <button type="button" class="auth-password-toggle" data-password-toggle="password" aria-label="Show password">Show</button>
                </div>
            </div>

            <button type="submit" class="auth-submit">
                Sign in
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
            </button>
        </form>

        <p class="auth-help">Forgot your password? Ask the system administrator.</p>
    </main>
</body>
</html>
