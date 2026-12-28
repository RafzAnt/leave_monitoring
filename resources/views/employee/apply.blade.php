@extends('layouts.portal')

@section('content')
    <div class="heading">
        <h1>Apply for Leave</h1>
        <p>Complete the form to submit your leave request to the DTI Bohol administrator.</p>
    </div>

    <form
        class="panel"
        method="POST"
        action="{{ route('employee.apply') }}"
        data-leave-form
        data-holidays="{{ $holidays->reject(fn ($holiday) => $holiday->holiday_type === 'Special Working Day')->map(fn ($holiday) => $holiday->date->toDateString())->implode(',') }}"
        data-leave-details="{{ json_encode(\App\Models\LeaveRequest::LEAVE_DETAILS) }}"
        data-leave-details-requiring-specification="{{ json_encode(\App\Models\LeaveRequest::LEAVE_DETAILS_REQUIRING_SPECIFICATION) }}"
    >
        @csrf

        <div class="section-label">Employee Information</div>

        <div class="form-grid">
            <div class="field">
                <label for="employee-name">Employee Name</label>
                <input id="employee-name" value="{{ $user->name }}" readonly>
            </div>
            <div class="field">
                <label for="employee-id">Employee ID</label>
                <input id="employee-id" value="{{ $user->employee_id }}" readonly>
            </div>
            <div class="field">
                <label for="office">Office</label>
                <input id="office" value="{{ $user->office }}" readonly>
            </div>
            <div class="field">
                <label for="position">Position</label>
                <input id="position" value="{{ $user->position }}" readonly>
            </div>

            <div class="section-label">Leave Details</div>

            <div class="field full">
                <label for="leave_type">Leave Type</label>
                <select id="leave_type" name="leave_type" required>
                    <option value="">Choose a leave type</option>
                    @foreach (array_diff(\App\Models\LeaveRequest::LEAVE_TYPES, \App\Models\LeaveRequest::OTHER_LEAVE_TYPES) as $type)
                        <option value="{{ $type }}" @selected(old('leave_type') === $type)>
                            {{ $type }}
                        </option>
                    @endforeach
                    <optgroup label="Other Leave">
                        @foreach (\App\Models\LeaveRequest::OTHER_LEAVE_TYPES as $type)
                            <option value="{{ $type }}" @selected(old('leave_type') === $type)>
                                {{ $type }}
                            </option>
                        @endforeach
                    </optgroup>
                </select>
            </div>
            <div class="field full leave-detail-fields" data-leave-detail-fields hidden>
                <label for="leave_detail">Details of Leave</label>
                <select id="leave_detail" name="leave_detail" data-leave-detail-select disabled>
                    <option value="">Choose details of leave</option>
                    @if (old('leave_detail'))
                        <option value="{{ old('leave_detail') }}" selected>{{ old('leave_detail') }}</option>
                    @endif
                </select>
            </div>
            <div class="field full" data-leave-detail-specification-field hidden>
                <label for="leave_detail_specification">Destination or illness details</label>
                <input
                    id="leave_detail_specification"
                    name="leave_detail_specification"
                    value="{{ old('leave_detail_specification') }}"
                    maxlength="255"
                    placeholder="Please specify"
                    data-leave-detail-specification
                    disabled
                >
            </div>
            <div class="field full">
                <label id="leave-dates-label">Select Dates</label>
                <div class="leave-date-layout">
                    <div
                        class="leave-date-picker"
                        role="group"
                        aria-labelledby="leave-dates-label"
                        data-leave-date-picker
                        data-min-date="{{ now()->toDateString() }}"
                    >
                        <div class="leave-date-picker-head">
                            <button class="btn light small" type="button" aria-label="Previous month" data-date-picker-previous>&lsaquo;</button>
                            <strong aria-live="polite" data-date-picker-month></strong>
                            <button class="btn light small" type="button" aria-label="Next month" data-date-picker-next>&rsaquo;</button>
                        </div>
                        <div class="leave-date-picker-grid" data-date-picker-grid></div>
                    </div>
                    <div class="leave-date-summary">
                        <label for="working-days">Working days</label>
                        <input id="working-days" value="Select leave dates" readonly data-working-days>
                        <p class="leave-date-summary-title">Selected dates</p>
                        <div class="leave-date-chips" aria-live="polite" data-selected-leave-dates>
                            <span class="muted">No dates selected yet.</span>
                        </div>
                        <p class="leave-date-error" hidden data-leave-dates-error>Select at least one leave date.</p>
                        <p class="field-help">
                            Click each day you will be on leave; click it again to remove it. Hold Shift and click another day to add every working day in between. Weekends, holidays and past dates cannot be selected.
                        </p>
                    </div>
                </div>
                <div hidden data-leave-date-inputs>
                    @foreach ((array) old('leave_dates', []) as $leaveDate)
                        <input type="hidden" name="leave_dates[]" value="{{ $leaveDate }}">
                    @endforeach
                </div>
            </div>
        </div>

        <div class="note">
            Your application will be marked Pending until reviewed. Only Vacation Leave and Sick Leave have credits: Vacation and Mandatory/Forced Leave are deducted from Vacation Leave credits, and Sick Leave from Sick Leave credits. Other leave types, including Special Privilege Leave, are recorded without a credit deduction.
            Yearly limits: {{ collect(\App\Models\LeaveRequest::YEARLY_ALLOWANCES)->map(fn (int $days, string $type): string => "{$type} {$days} days")->join(', ', ' and ') }}. Wellness Leave is listed under Other Leave.
        </div>

        <div class="form-actions">
            <button class="btn" type="submit">Submit Application</button>
        </div>
    </form>
@endsection
