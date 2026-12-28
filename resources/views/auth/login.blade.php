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
    <header class="site-header">
        <a class="site-brand" href="{{ route('login') }}">
            <span class="site-brand-mark" aria-hidden="true"><img src="{{ asset('images/dti-logo.png') }}" alt=""></span>
            <span>
                <span class="site-brand-name">DTI Bohol</span>
                <span class="site-brand-system">Leave Monitoring System</span>
            </span>
        </a>
        <p class="site-header-note">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
            Authorized personnel only
        </p>
    </header>

    <main class="site-main">
        <div class="site-hero">
            <section class="site-intro" aria-labelledby="site-title">
                <p class="site-eyebrow">Department of Trade and Industry · Bohol Provincial Office</p>
                <h1 id="site-title">Leave Monitoring</h1>
                <p class="site-lead">File leave applications online, follow each one until it is reviewed, and keep track of your leave credits in one place.</p>

                <ul class="site-features">
                    <li class="site-feature">
                        <span class="site-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/></svg></span>
                        <span>
                            <strong>Leave applications</strong>
                            <span>Pick your leave dates and follow the review.</span>
                        </span>
                    </li>
                    <li class="site-feature">
                        <span class="site-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/></svg></span>
                        <span>
                            <strong>Leave credits</strong>
                            <span>See your vacation, sick, and special privilege balances.</span>
                        </span>
                    </li>
                    <li class="site-feature">
                        <span class="site-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg></span>
                        <span>
                            <strong>Office calendar</strong>
                            <span>View holidays and approved leave schedules.</span>
                        </span>
                    </li>
                    <li class="site-feature">
                        <span class="site-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg></span>
                        <span>
                            <strong>My activity</strong>
                            <span>Record where you are working for the office locator.</span>
                        </span>
                    </li>
                </ul>
            </section>

            <section class="auth-card" id="login-form" aria-labelledby="login-heading">
                <p class="auth-card-eyebrow">Welcome back</p>
                <h2 id="login-heading">Sign in to your account</h2>
                <p class="auth-card-lead">Use the username and password issued by the system administrator.</p>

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
                        <legend>Account type</legend>
                        <div class="auth-role-options">
                            <label class="auth-role">
                                <input type="radio" name="role" value="admin" @checked(old('role', 'admin') === 'admin')>
                                <span>
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                                    Administrator
                                </span>
                            </label>
                            <label class="auth-role">
                                <input type="radio" name="role" value="employee" @checked(old('role') === 'employee')>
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
                                value="{{ old('username', old('email')) }}"
                                placeholder="e.g. juan.delacruz"
                                autocomplete="username"
                                required
                                autofocus
                                @if ($errors->any()) aria-invalid="true" aria-describedby="login-error" @endif
                            >
                        </div>
                    </div>

                    <div class="auth-field">
                        <label for="password">Password</label>
                        <div class="auth-input has-toggle">
                            <svg class="auth-input-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                            <input id="password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
                            <button type="button" class="auth-password-toggle" data-password-toggle="password" aria-label="Show password">Show</button>
                        </div>
                    </div>

                    <button type="submit" class="auth-submit">
                        Sign in
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                    </button>
                </form>

                <p class="auth-help">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                    <span>Forgot your password? Ask the system administrator to reset it for you.</span>
                </p>
            </section>
        </div>
    </main>

    <footer class="site-footer">
        <p>© {{ now()->year }} Department of Trade and Industry · Bohol Provincial Office</p>
        <p>Leave Monitoring System</p>
    </footer>
</body>
</html>
