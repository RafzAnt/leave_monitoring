@extends('layouts.portal')

@section('content')
    <div class="heading">
        <h1>My Applications</h1>
        <p>Track your applications. Pending applications can only be viewed; once reviewed, you can download the leave form as a PDF.</p>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h3>Application List</h3>
            <a class="btn" href="{{ route('employee.page', ['page' => 'apply']) }}">
                ＋ New Application
            </a>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Application ID</th>
                        <th>Leave Type</th>
                        <th>Date Filed</th>
                        <th>Leave Dates</th>
                        <th>Days</th>
                        <th>Status</th>
                        <th>Admin Comment</th>
                        <th>Form</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($applications as $application)
                        <tr>
                            <td>LV-{{ str_pad((string) $application->id, 5, '0', STR_PAD_LEFT) }}</td>
                            <td>
                                {{ $application->leave_type }}
                                @if ($application->leave_detail)
                                    <br><small class="muted">{{ $application->leave_detail }}@if ($application->leave_detail_specification): {{ $application->leave_detail_specification }}@endif</small>
                                @endif
                            </td>
                            <td>{{ $application->created_at->format('M j, Y') }}</td>
                            <td>
                                {{ $application->leaveDatesLabel() }}
                            </td>
                            <td>{{ $application->formattedWorkingDays() }}</td>
                            <td>
                                <span class="status {{ $application->status }}">
                                    {{ $application->status }}
                                </span>
                            </td>
                            <td>{{ $application->admin_comment ?: '—' }}</td>
                            <td>
                                @if ($application->status === 'Pending')
                                    <button
                                        class="btn light small"
                                        type="button"
                                        aria-haspopup="dialog"
                                        data-dialog-open="leave-view-dialog-{{ $application->id }}"
                                    >View</button>
                                @else
                                    <a
                                        class="btn light small"
                                        href="{{ route('employee.applications.download', $application) }}"
                                        download
                                    >Download PDF</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty">No applications have been submitted.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @foreach ($applications as $application)
        @if ($application->status === 'Pending')
            <dialog
                class="leave-view-dialog"
                id="leave-view-dialog-{{ $application->id }}"
                aria-labelledby="leave-view-dialog-{{ $application->id }}-title"
                data-row-dialog
            >
                <div class="leave-view-dialog-head">
                    <div>
                        <h3 id="leave-view-dialog-{{ $application->id }}-title">
                            LV-{{ str_pad((string) $application->id, 5, '0', STR_PAD_LEFT) }} · {{ $application->leave_type }}
                        </h3>
                        <p>This application is still pending. You can download it once it has been reviewed.</p>
                    </div>
                    <button class="employee-edit-dialog-close" type="button" aria-label="Close" data-dialog-close>&times;</button>
                </div>
                <div class="leave-view-dialog-body">
                    @include('employee.application-print-form', ['application' => $application])
                </div>
            </dialog>
        @endif
    @endforeach
@endsection
