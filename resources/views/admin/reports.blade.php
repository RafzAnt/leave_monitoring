@extends('layouts.portal')

@use('Illuminate\Support\Number')

@section('content')
    <div class="heading">
        <h1>Leave Reports</h1>
        <p>Summary of leave applications recorded in the system.</p>
    </div>

    <div class="stats">
        <article class="stat tone-violet">
            <p>Total Applications</p>
            <h2>{{ $applications->count() }}</h2>
            <small>All leave types</small>
        </article>
        <article class="stat tone-amber">
            <p>Pending</p>
            <h2>{{ $pendingCount }}</h2>
            <small>Awaiting decision</small>
        </article>
        <article class="stat tone-green">
            <p>Approved</p>
            <h2>{{ $approvedCount }}</h2>
            <small>Final approvals</small>
        </article>
        <article class="stat tone-red">
            <p>Rejected</p>
            <h2>{{ $rejectedCount }}</h2>
            <small>Declined applications</small>
        </article>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h3>Application Breakdown by Leave Type</h3>
        </div>

        @foreach (\App\Models\LeaveRequest::LEAVE_TYPES as $type)
            @php($count = $applications->where('leave_type', $type)->count())
            <div class="list-item">
                <div>
                    <strong>{{ $type }}</strong>
                    <small>{{ $count }} application(s)</small>
                </div>
                <span class="status Pending">
                    {{ $applications->where('leave_type', $type)->where('status', 'Pending')->count() }} pending
                </span>
            </div>
        @endforeach
    </section>

    <section class="panel">
        <div class="panel-head">
            <h3>Employee Usage</h3>
            <button type="button" class="btn light" data-print>Print Report</button>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Approved requests</th>
                        <th>Approved days</th>
                        <th>Vacation balance</th>
                        <th>Sick balance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($employees as $employee)
                        @php($approved = $applications->where('user_id', $employee->id)->where('status', 'Approved'))
                        <tr>
                            <td>{{ $employee->name }}</td>
                            <td>{{ $approved->count() }}</td>
                            <td>{{ Number::format((float) $approved->sum('working_days'), maxPrecision: 2) }}</td>
                            <td>{{ Number::format((float) $employee->vacation_balance, maxPrecision: 2) }}</td>
                            <td>{{ Number::format((float) $employee->sick_balance, maxPrecision: 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty">No employees to report.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
