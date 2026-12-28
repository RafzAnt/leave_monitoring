@extends('layouts.portal')

@section('content')
    <div class="heading">
        <h1>Leave History</h1>
        <p>Completed leave decisions for your account.</p>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h3>Previous Applications</h3>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Application ID</th>
                        <th>Leave Type</th>
                        <th>Leave Dates</th>
                        <th>Days</th>
                        <th>Decision Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($applications->whereIn('status', ['Approved', 'Rejected']) as $application)
                        <tr>
                            <td>LV-{{ str_pad((string) $application->id, 5, '0', STR_PAD_LEFT) }}</td>
                            <td>{{ $application->leave_type }}</td>
                            <td>
                                {{ $application->leaveDatesLabel() }}
                            </td>
                            <td>{{ $application->formattedWorkingDays() }}</td>
                            <td>{{ $application->decided_at?->format('M j, Y') ?: '—' }}</td>
                            <td>
                                <span class="status {{ $application->status }}">
                                    {{ $application->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty">No finalized leave history.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
