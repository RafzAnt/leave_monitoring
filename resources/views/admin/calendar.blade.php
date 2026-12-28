@extends('layouts.portal')

@section('content')
    @if ($calendarSection === 'leave')
        @include('admin.partials.locator')
    @else
    <div class="heading">
        <h1>Staff Locator</h1>
        <p>Review recorded staff locations and daily activities.</p>
    </div>

    @php
        $holidaysByDate = $holidays->keyBy(fn ($holiday) => $holiday->date->toDateString());
        $previousPeriod = $calendarShowsAllMonths ? $calendarMonth->copy()->subYear() : $calendarMonth->copy()->subMonth();
        $nextPeriod = $calendarShowsAllMonths ? $calendarMonth->copy()->addYear() : $calendarMonth->copy()->addMonth();
        $employeeQuery = $locatorSelectedEmployee ? ['locator_employee_id' => $locatorSelectedEmployee->id] : [];
        $periodQuery = ($calendarShowsAllMonths ? ['period' => 'all'] : []) + $employeeQuery;
        $recordsByDate = $locationRecords->groupBy(fn ($record) => $record->recorded_at->toDateString());
        $employeePayload = fn ($employee) => [
            'id' => $employee->id,
            'name' => $employee->name,
            'employee_id' => $employee->employee_id,
            'office' => $employee->office,
            'position' => $employee->position,
            'photo_url' => $employee->profile_photo_path ? asset('storage/'.$employee->profile_photo_path) : null,
        ];
        $recordPayload = fn ($record) => [
            'id' => $record->id,
            'recorded_at' => $record->recorded_at->format('Y-m-d H:i'),
            'date' => $record->recorded_at->toDateString(),
            'location_type' => $record->location_type,
            'location_name' => $record->location_name,
            'address' => $record->address,
            'activity_type' => $record->activity_type,
            'activity_title' => $record->activity_title,
            'activity_description' => $record->activity_description,
            'started_at' => $record->started_at?->format('Y-m-d H:i'),
            'ended_at' => $record->ended_at?->format('Y-m-d H:i'),
            'latitude' => $record->latitude,
            'longitude' => $record->longitude,
            'source' => $record->source,
        ];
    @endphp

    @include('admin.partials.employee-search', ['searchHelp' => 'Choose one employee to show only their location records, then select + on a date to add one. Clear the search to show everyone.'])

    <form method="GET" action="{{ route('admin.page', ['page' => 'calendar']) }}" hidden>
        <input type="hidden" name="section" value="locator">
        <input type="hidden" name="month" value="{{ $calendarMonth->format('Y-m') }}">
        @if ($calendarShowsAllMonths)
            <input type="hidden" name="period" value="all">
        @endif
        <input type="hidden" name="locator_employee_id" value="{{ $locatorSelectedEmployee?->id }}" data-employee-filter>
    </form>

    <section class="panel calendar-main locator-month-calendar" id="locator-calendar">
            <div class="panel-head">
                <h3>{{ $calendarShowsAllMonths ? 'January – December '.$calendarMonth->year : $calendarMonth->format('F Y') }}</h3>
                <div class="month-controls">
                    <a
                        class="btn light small"
                        href="{{ route('admin.page', ['page' => 'calendar', 'section' => 'locator', 'month' => $previousPeriod->format('Y-m'), ...$periodQuery]) }}"
                        aria-label="Previous {{ $calendarShowsAllMonths ? 'year' : 'month' }}"
                    >‹</a>
                    <label class="sr-only" for="calendar-month-select">Select month</label>
                    <select id="calendar-month-select" class="calendar-month-select" data-calendar-month-select>
                        <option
                            value="{{ route('admin.page', ['page' => 'calendar', 'section' => 'locator', 'month' => $calendarMonth->format('Y-m'), 'period' => 'all', ...$employeeQuery]) }}"
                            @selected($calendarShowsAllMonths)
                        >All months</option>
                        @foreach (range(1, 12) as $monthNumber)
                            @php
                                $optionMonth = $calendarMonth->copy()->month($monthNumber);
                            @endphp
                            <option
                                value="{{ route('admin.page', ['page' => 'calendar', 'section' => 'locator', 'month' => $optionMonth->format('Y-m'), ...$employeeQuery]) }}"
                                @selected(! $calendarShowsAllMonths && $calendarMonth->month === $monthNumber)
                            >{{ $optionMonth->format('F') }}</option>
                        @endforeach
                    </select>
                    <a
                        class="btn small {{ $calendarShowsAllMonths ? '' : 'light' }}"
                        href="{{ route('admin.page', ['page' => 'calendar', 'section' => 'locator', 'month' => $calendarMonth->format('Y-m'), 'period' => 'all', ...$employeeQuery]) }}"
                        @if ($calendarShowsAllMonths) aria-current="page" @endif
                        data-calendar-all-months
                    >All</a>
                    <a
                        class="btn light small"
                        href="{{ route('admin.page', ['page' => 'calendar', 'section' => 'locator', 'month' => $nextPeriod->format('Y-m'), ...$periodQuery]) }}"
                        aria-label="Next {{ $calendarShowsAllMonths ? 'year' : 'month' }}"
                    >›</a>
                </div>
            </div>

            <div class="calendar-legend" aria-label="Color legend">
                <span><i class="is-leave"></i>Leave</span>
                <span><i class="is-meeting"></i>Meeting</span>
                <span><i class="is-travel"></i>Travel</span>
                <span><i></i>Other work</span>
            </div>

            <div class="{{ $calendarShowsAllMonths ? 'calendar-year-scroll' : '' }}" @if ($calendarShowsAllMonths) tabindex="0" aria-label="Staff locator calendar for {{ $calendarMonth->year }}" @endif>
                @foreach ($calendarMonths as $displayMonth)
                    <div class="calendar-month-block">
                        @if ($calendarShowsAllMonths)
                            <h4 class="calendar-month-title">{{ $displayMonth->format('F Y') }}</h4>
                        @endif

                        <div class="calendar-grid">
                            @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $weekday)
                                <div class="day head">{{ $weekday }}</div>
                            @endforeach

                            @for ($i = 0; $i < $displayMonth->copy()->startOfMonth()->dayOfWeek; $i++)
                                <div class="day"></div>
                            @endfor

                            @for ($day = 1; $day <= $displayMonth->daysInMonth; $day++)
                                @php
                                    $currentDate = $displayMonth->copy()->day($day);
                                    $holiday = $holidaysByDate->get($currentDate->toDateString());
                                    $dayRecordsByEmployee = $recordsByDate->get($currentDate->toDateString(), collect())->groupBy('user_id');
                                    $canAddRecord = $locatorSelectedEmployee
                                        && ! $locatorLeavesByDate->has($currentDate->toDateString())
                                        && ! $currentDate->isWeekend()
                                        && ! ($holiday && $holiday->holiday_type !== 'Special Working Day');
                                @endphp

                                <div class="day {{ $holiday ? 'holiday-day' : '' }}">
                                    <strong>{{ $day }}</strong>

                                    @if ($holiday)
                                        <span class="holiday-event">{{ $holiday->name }}</span>
                                    @endif

                                    @foreach ($locatorLeavesByDate->get($currentDate->toDateString(), collect()) as $leave)
                                        <span
                                            class="locator-day-record calendar-tag is-leave"
                                            title="{{ $leave->employee->name }} · {{ $leave->leave_type }} · {{ $leave->leaveDatesLabel() }}"
                                        >
                                            <strong>{{ $locatorSelectedEmployee ? 'On leave' : $leave->employee->name }}</strong>
                                            <small>{{ $leave->leave_type }}</small>
                                        </span>
                                    @endforeach

                                    @foreach ($dayRecordsByEmployee as $employeeRecords)
                                        @php
                                            $firstRecord = $employeeRecords->first();
                                        @endphp
                                        <button
                                            type="button"
                                            class="locator-calendar-entry locator-day-record calendar-tag is-{{ $firstRecord->calendarCategory() }}"
                                            title="{{ $firstRecord->employee->name }} · {{ $firstRecord->activity_type }} · {{ $firstRecord->activity_title }} · {{ $firstRecord->location_name }} · {{ $firstRecord->recorded_at->format('g:i A') }}"
                                            data-records="{{ $employeeRecords->map($recordPayload)->values()->toJson() }}"
                                            data-employee="{{ json_encode($employeePayload($firstRecord->employee)) }}"
                                            data-date="{{ $currentDate->toDateString() }}"
                                        >
                                            <strong>{{ $locatorSelectedEmployee ? $firstRecord->activity_title : $firstRecord->employee->name }}</strong>
                                            <small>{{ $firstRecord->activity_type }} · {{ $firstRecord->location_name }}@if ($locatorSelectedEmployee) · {{ $firstRecord->recorded_at->format('g:i A') }}@endif</small>
                                            @if ($employeeRecords->count() > 1)
                                                <small class="locator-day-record-more">+{{ $employeeRecords->count() - 1 }} more</small>
                                            @endif
                                        </button>
                                    @endforeach

                                    @if ($canAddRecord)
                                        <button
                                            type="button"
                                            class="locator-calendar-add"
                                            aria-label="Add location record for {{ $currentDate->format('M d, Y') }}"
                                            title="Add location record"
                                            data-records="[]"
                                            data-employee="{{ json_encode($employeePayload($locatorSelectedEmployee)) }}"
                                            data-date="{{ $currentDate->toDateString() }}"
                                        >+</button>
                                    @endif
                                </div>
                            @endfor
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

    @include('admin.partials.location-record-dialog')
    @endif
@endsection
