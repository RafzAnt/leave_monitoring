@extends('layouts.portal')

@section('content')
    <div class="heading">
        <h1>Settings</h1>
        <p>Account details and help for the DTI Leave Monitoring System.</p>
    </div>

    <div class="settings-layout">
        <section class="settings-card">
            <h3>Account</h3>
            <p>
                {{ $user->username ?? $user->email }}<br>
                Employee ID: {{ $user->employee_id }}
            </p>
        </section>
        <section class="settings-card">
            <h3>Appearance</h3>
            <p>Choose a display theme for your portal.</p>
            <div class="theme-controls" aria-label="Choose color theme">
                <button type="button" class="btn light" data-theme-choice="light" aria-pressed="true">Light</button>
                <button type="button" class="btn light" data-theme-choice="dark" aria-pressed="false">Dark</button>
            </div>
        </section>
        <section class="settings-card">
            <h3>Leave Application</h3>
            <p>Pick each day you will be on leave. Weekends and holidays cannot be picked, so only working days are counted.</p>
        </section>
        <section class="settings-card">
            <h3>Need help?</h3>
            <p>Contact the DTI Bohol Provincial Office HR Administrator for account and leave balance questions.</p>
        </section>
    </div>
@endsection
