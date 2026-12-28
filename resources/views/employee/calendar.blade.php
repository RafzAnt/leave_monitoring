@extends('layouts.portal')

@section('content')
    <div class="heading">
        <h1>Leave Calendar</h1>
        <p>Approved employee leave schedules, Philippine public holidays, and your recorded locations.</p>
    </div>

    <div class="calendar-legend" aria-label="Color legend">
        <span><i class="is-leave"></i>Leave</span>
        <span><i class="is-meeting"></i>Meeting</span>
        <span><i class="is-travel"></i>Travel</span>
        <span><i></i>Other work</span>
    </div>

    @php($monthStart = $calendarMonth->copy()->startOfMonth())
    @php($myRecordsByDate = $myCalendarLocationRecords->groupBy(fn ($record) => $record->recorded_at->toDateString()))

    <div class="calendar-layout">
        <section class="panel calendar-main" id="leave-calendar">
            <div class="panel-head">
                <h3>{{ $calendarMonth->format('F Y') }}</h3>
                <div class="month-controls">
                    <a
                        class="btn light small"
                        href="{{ route('employee.page', ['page' => 'calendar', 'month' => $calendarMonth->copy()->subMonth()->format('Y-m')]) }}"
                    >‹</a>
                    <a class="btn light small" href="{{ route('employee.page', ['page' => 'calendar']) }}">
                        Today
                    </a>
                    <a
                        class="btn light small"
                        href="{{ route('employee.page', ['page' => 'calendar', 'month' => $calendarMonth->copy()->addMonth()->format('Y-m')]) }}"
                    >›</a>
                </div>
            </div>

            <div class="calendar-grid">
                @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $weekday)
                    <div class="day head">{{ $weekday }}</div>
                @endforeach

                @for ($i = 0; $i < $monthStart->dayOfWeek; $i++)
                    <div class="day"></div>
                @endfor

                @for ($day = 1; $day <= $calendarMonth->daysInMonth; $day++)
                    @php($holiday = $holidays->first(fn ($item) => $item->date->month === $calendarMonth->month && $item->date->day === $day))
                    @php($currentDate = $calendarMonth->copy()->day($day))

                    <div class="day {{ $holiday ? 'holiday-day' : '' }}">
                        <strong>{{ $day }}</strong>

                        @if ($holiday)
                            <span class="holiday-event">{{ $holiday->name }}</span>
                        @endif

                        @foreach ($allLeaves->filter(fn ($leave) => ! $currentDate->isWeekend() && ! ($holiday && $holiday->holiday_type !== 'Special Working Day') && $leave->coversDate($currentDate)) as $leave)
                            <span class="event calendar-tag is-leave">
                                <strong>{{ $leave->employee->name }}</strong>
                                <small>{{ $leave->leave_type }}</small>
                            </span>
                        @endforeach

                        @foreach ($myRecordsByDate->get($currentDate->toDateString(), collect()) as $record)
                            <span class="my-activity-record calendar-tag is-{{ $record->calendarCategory() }}" title="{{ $record->activity_title }} · {{ $record->location_name }} · {{ $record->recorded_at->format('g:i A') }}">
                                <strong>{{ $record->activity_title }}</strong>
                                <small>{{ $record->location_name }} · {{ $record->recorded_at->format('g:i A') }}</small>
                            </span>
                        @endforeach
                    </div>
                @endfor
            </div>
        </section>

        <aside class="panel holiday-panel" id="holiday-locator">
            <h3>Philippine Holidays · {{ $calendarMonth->year }}</h3>
            <p class="muted">Holidays entered by the administrator.</p>

            @forelse ($holidays as $holiday)
                <div class="list-item">
                    <div>
                        <strong>{{ $holiday->date->format('M j') }} · {{ $holiday->name }}</strong>
                        <small>{{ $holiday->holiday_type }}</small>
                    </div>
                </div>
            @empty
                <p class="empty">No holidays have been added for this year.</p>
            @endforelse
        </aside>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h3>Approved Leave Schedule</h3>
        </div>

        @forelse ($allLeaves as $leave)
            <div class="list-item">
                <div>
                    <strong>{{ $leave->employee->name }}</strong>
                    <small>
                        {{ $leave->leave_type }} ·
                        {{ $leave->leaveDatesLabel() }}
                    </small>
                </div>
                <span class="status Approved">{{ $leave->formattedWorkingDays() }} {{ (float) $leave->working_days === 1.0 ? 'day' : 'days' }}</span>
            </div>
        @empty
            <p class="empty">No approved leave this month.</p>
        @endforelse
    </section>
@endsection
