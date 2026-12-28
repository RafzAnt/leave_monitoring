<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#063f70">
    <meta http-equiv="refresh" content="2;url={{ $loginUrl }}">
    <title>DTI Bohol | Leave Monitoring</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}" sizes="any">
    <link rel="stylesheet" href="{{ asset('css/base.css') }}?v={{ filemtime(public_path('css/base.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}?v={{ filemtime(public_path('css/login.css')) }}">
</head>
<body class="login-page">
    <main class="auth-card" aria-labelledby="site-title">
        <div class="auth-brand">
            <img src="{{ asset('images/dti-logo.png') }}" alt="DTI">
            <h1 id="site-title">Leave Monitoring</h1>
            <p>DTI Bohol Provincial Office</p>
        </div>

        <div class="auth-redirect" role="status">
            <span class="auth-spinner" aria-hidden="true"></span>
            <p>Please wait, redirecting to login form...</p>
        </div>

        <p class="auth-help"><a href="{{ $loginUrl }}">Open the login form now</a></p>
    </main>
</body>
</html>
