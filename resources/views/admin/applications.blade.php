@extends('layouts.portal')

@section('content')
    <div class="heading">
        <h1>Leave Applications</h1>
        <p>Review pending leave requests and record the final decision.</p>
    </div>

    <div class="toolbar">
        <input data-table-search="applications-table" placeholder="Search employee or application ID...">
    </div>

    <section class="panel">
        <div class="table-wrap">
            <table id="applications-table" class="applications-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Employee</th>
                        <th>Leave Type</th>
                        <th>Dates</th>
                        <th>Days</th>
                        <th>Status / Decision</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($applications as $application)
                        <tr>
                            <td class="application-id">LV-{{ str_pad((string) $application->id, 5, '0', STR_PAD_LEFT) }}</td>
                            <td>
                                <a
                                    class="application-form-link"
                                    href="{{ route('admin.applications.show', $application) }}"
                                    title="View leave application form"
                                    aria-haspopup="dialog"
                                    data-application-form-link
                                    data-application-form-title="LV-{{ str_pad((string) $application->id, 5, '0', STR_PAD_LEFT) }} · {{ $application->employee->name }} · {{ $application->leave_type }}"
                                >{{ $application->employee->name }}</a><br>
                                <span class="muted">{{ $application->employee->employee_id }}</span>
                            </td>
                            <td>
                                {{ $application->leave_type }}
                                @if ($application->leave_detail)
                                    <br><small class="muted">{{ $application->leave_detail }}@if ($application->leave_detail_specification): {{ $application->leave_detail_specification }}@endif</small>
                                @endif
                                @if ($application->reason)
                                    <br><small class="muted">{{ $application->reason }}</small>
                                @endif
                            </td>
                            <td>
                                {{ $application->leaveDatesLabel() }}
                            </td>
                            <td>{{ $application->formattedWorkingDays() }}</td>
                            <td>
                                <span class="status {{ $application->status }}">
                                    {{ $application->status }}
                                </span>

                                @if ($application->status === 'Pending')
                                    <form
                                        class="table-form"
                                        method="POST"
                                        action="{{ route('admin.applications.decide', $application) }}"
                                        data-confirm="Record this leave application decision?"
                                        data-decision-form
                                    >
                                        @csrf
                                        @method('PATCH')

                                        <div class="inline-form" data-decision-actions>
                                            <button
                                                class="btn small"
                                                name="decision"
                                                value="Approved"
                                                data-confirm="Approve this leave application?"
                                            >
                                                Approve
                                            </button>
                                            <button
                                                class="btn small danger"
                                                type="button"
                                                aria-expanded="false"
                                                aria-controls="reject-panel-{{ $application->id }}"
                                                data-reject-start
                                            >
                                                Reject
                                            </button>
                                        </div>

                                        <div id="reject-panel-{{ $application->id }}" class="reject-panel" hidden data-reject-panel>
                                            <textarea
                                                name="admin_comment"
                                                rows="2"
                                                maxlength="2000"
                                                aria-label="Reason for rejection"
                                                placeholder="Reason for rejection (optional)"
                                            ></textarea>

                                            <div class="inline-form">
                                                <button
                                                    class="btn small danger"
                                                    name="decision"
                                                    value="Rejected"
                                                    data-confirm="Reject this leave application?"
                                                >
                                                    Confirm Reject
                                                </button>
                                                <button class="btn small light" type="button" data-reject-cancel>
                                                    Cancel
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                @elseif ($application->admin_comment)
                                    <div class="field-help">{{ $application->admin_comment }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty">No leave applications yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <dialog
        class="leave-view-dialog"
        id="application-form-dialog"
        aria-labelledby="application-form-dialog-title"
        data-row-dialog
        data-application-form-dialog
    >
        <div class="leave-view-dialog-head">
            <div>
                <h3 id="application-form-dialog-title" data-application-form-dialog-title>Leave application</h3>
                <p>View only. Close this window to approve or reject the application.</p>
            </div>
            <button class="employee-edit-dialog-close" type="button" aria-label="Close" data-dialog-close>&times;</button>
        </div>
        <div class="leave-view-dialog-body" aria-live="polite" data-application-form-dialog-body></div>
    </dialog>
@endsection
