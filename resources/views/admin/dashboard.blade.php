@extends('layouts.portal')

@use('Illuminate\Support\Number')

@section('content')
    @php($formatDays = fn (float|int|string $days): string => Number::format((float) $days, maxPrecision: 2))

    <section class="dash-hero" aria-labelledby="dash-admin-title">
        <div class="dash-hero-copy">
            <h1 id="dash-admin-title">Admin Dashboard</h1>
            <p class="dash-hero-meta">Leave activity and employee records for DTI Bohol Provincial Office.</p>
        </div>

        <nav class="dash-hero-actions" aria-label="Quick actions">
            <a class="dash-hero-btn is-primary" href="{{ route('admin.page', ['page' => 'employees']) }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                Add Employee
            </a>
            <a class="dash-hero-btn" href="{{ route('admin.page', ['page' => 'applications']) }}">Review Applications</a>
        </nav>
    </section>

    <div class="dash-kpis is-three">
        <article class="dash-kpi">
            <h2>Pending applications</h2>
            <p class="dash-kpi-value">{{ $pendingCount }}</p>
            <p class="dash-kpi-foot">Need your review</p>
        </article>
        <article class="dash-kpi">
            <h2>Approved applications</h2>
            <p class="dash-kpi-value">{{ $approvedCount }}</p>
            <p class="dash-kpi-foot">All time</p>
        </article>
        <article class="dash-kpi">
            <h2>Rejected applications</h2>
            <p class="dash-kpi-value">{{ $rejectedCount }}</p>
            <p class="dash-kpi-foot">All time</p>
        </article>
    </div>

    <div class="dash-grid is-even">
        <section class="panel dash-panel" aria-labelledby="dash-review-title">
            <div class="panel-head">
                <h3 id="dash-review-title">Applications awaiting review</h3>
                <a class="link-blue" href="{{ route('admin.page', ['page' => 'applications']) }}">Review all →</a>
            </div>

            <ul class="dash-list">
                @forelse ($applications->where('status', 'Pending')->take(5) as $application)
                    <li class="dash-application">
                        <div class="dash-application-body">
                            <strong>{{ $application->employee->name }}</strong>
                            <small>{{ $application->leave_type }}</small>
                            <small>{{ $application->leaveDatesLabel() }} · {{ $formatDays($application->working_days) }} {{ (float) $application->working_days === 1.0 ? 'day' : 'days' }}</small>
                        </div>
                        <span class="status Pending">Pending</span>
                    </li>
                @empty
                    <li class="dash-empty"><p>No applications are waiting for review.</p></li>
                @endforelse
            </ul>
        </section>

        <section class="panel dash-panel" aria-labelledby="dash-balances-title">
            <div class="panel-head">
                <h3 id="dash-balances-title">Employee leave balances</h3>
                <a class="link-blue" href="{{ route('admin.page', ['page' => 'balances']) }}">Manage balances →</a>
            </div>

            <ul class="dash-list">
                @forelse ($employees->take(6) as $employee)
                    <li>
                        <div class="dash-event-body">
                            <strong>{{ $employee->name }}</strong>
                            <small>{{ collect([$employee->employee_id, $employee->office])->filter()->join(' · ') }}</small>
                        </div>
                        <dl class="dash-balance-figures">
                            <div>
                                <dt>VL</dt>
                                <dd>{{ $formatDays($employee->vacation_balance) }}</dd>
                            </div>
                            <div>
                                <dt>SL</dt>
                                <dd>{{ $formatDays($employee->sick_balance) }}</dd>
                            </div>
                        </dl>
                    </li>
                @empty
                    <li class="dash-empty"><p>No employee accounts yet.</p></li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
