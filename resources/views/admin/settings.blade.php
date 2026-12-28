@extends('layouts.portal')

@section('content')
    <div class="heading">
        <h1>Settings</h1>
        <p>System information and administration help.</p>
    </div>

    <div class="settings-layout">
        <section class="settings-card">
            <h3>Appearance</h3>
            <p>The portal uses the DTI blue color theme and adapts to mobile screens.</p>
            <div class="theme-controls" aria-label="Choose color theme">
                <button type="button" class="btn light" data-theme-choice="light" aria-pressed="true">Light</button>
                <button type="button" class="btn light" data-theme-choice="dark" aria-pressed="false">Dark</button>
            </div>
        </section>
        <section class="settings-card">
            <h3>Employee Accounts</h3>
            <p>Create, enable, or disable employee access from Employee Management.</p>
        </section>
        <section class="settings-card">
            <h3>Leave Credits</h3>
            <p>Review credits from Leave Balances. Approved applications deduct weekdays.</p>
        </section>
        <section class="settings-card">
            <h3>Application Review</h3>
            <p>Pending requests can be approved or rejected from the Applications page.</p>
        </section>
        <section class="settings-card">
            <h3>Database</h3>
            <p>Application data is stored in MySQL. Use phpMyAdmin in XAMPP to view the dti_leave_tracker database.</p>
        </section>
        <section class="settings-card">
            <h3>About</h3>
            <p>DTI Bohol Provincial Office Leave Monitoring System.</p>
        </section>
    </div>
@endsection
