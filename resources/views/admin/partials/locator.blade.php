@php
    $selectedLocatorEmployee = ! empty($locatorFilters['locator_employee_id']) ? $locatorEmployees->first() : null;
    $locatorCalendarMonth = $locatorMonth === 'all' ? null : \Carbon\Carbon::create($locatorYear, (int) $locatorMonth, 1);
    $locatorCalendarDays = $locatorCalendarMonth
        ? collect(range(1, $locatorCalendarMonth->daysInMonth))->map(fn (int $day) => $locatorCalendarMonth->copy()->day($day))
        : collect();
@endphp

<div class="heading locator-heading">
    <div>
        <h1>Leave Calendar</h1>
        <p>Review the employee leave schedule and approved requests.</p>
    </div>
</div>

@include('admin.partials.employee-search', ['searchHelp' => 'Choose one employee to view their monthly leave calendar. Only approved leave applications are shown.'])

<section class="panel locator-matrix-panel">
    <form class="locator-calendar-nav" method="GET" action="{{ route('admin.page', ['page' => 'calendar']) }}" data-locator-calendar-nav>
        <input type="hidden" name="section" value="leave">
        <input type="hidden" name="locator_year" value="{{ $locatorYear }}" data-locator-year>
        <input type="hidden" name="locator_employee_id" value="{{ $selectedLocatorEmployee?->id }}" data-employee-filter>
        <button class="locator-calendar-button" type="button" aria-label="Previous {{ $locatorMonth === 'all' ? 'year' : 'month' }}" data-locator-previous>‹</button>
        <input type="hidden" name="locator_month" value="{{ $locatorMonth }}" data-locator-month>
        <span class="locator-period-label">
            {{ $locatorCalendarMonth?->format('F Y') ?? 'All months · '.$locatorYear }}
        </span>
        <button class="locator-calendar-button" type="button" aria-label="Next {{ $locatorMonth === 'all' ? 'year' : 'month' }}" data-locator-next>›</button>
        <a class="locator-calendar-button locator-all-button {{ $locatorMonth === 'all' ? 'active' : '' }}" href="{{ route('admin.page', ['page' => 'calendar', 'section' => 'leave', 'locator_year' => $locatorYear, 'locator_month' => 'all']) }}" data-locator-all>All</a>
    </form>
    @if ($locatorMonth === 'all' || ! $selectedLocatorEmployee)
        <div class="locator-table-wrap {{ $locatorMonth === 'all' ? 'is-year-view' : 'is-month-view' }}" tabindex="0" aria-label="All employees leave calendar for {{ $locatorMonth === 'all' ? $locatorYear : $locatorCalendarMonth->format('F Y') }}">
            <table class="locator-table">
                <thead>
                    <tr>
                        <th class="locator-sticky-date">Day / Date</th>
                        @forelse ($locatorEmployees as $employee)
                            <th class="locator-employee-head" data-employee-column="{{ $employee->id }}">
                                <strong>{{ $employee->name }}</strong>
                                <small>{{ $employee->employee_id }}</small>
                            </th>
                        @empty
                            <th class="locator-empty-head">No employees found</th>
                        @endforelse
                    </tr>
                </thead>
                <tbody>
                    @forelse ($locatorMonths as $monthData)
                        <tr class="locator-month-row">
                            <th colspan="{{ 1 + max(1, $locatorEmployees->count()) }}">{{ $monthData['date']->format('F Y') }}</th>
                        </tr>
                        @foreach ($monthData['days'] as $date)
                            @php
                                $holiday = $holidays->first(fn ($item) => $item->date->isSameDay($date));
                                $isNonWorkingDay = $date->isWeekend() || ($holiday && $holiday->holiday_type !== 'Special Working Day');
                            @endphp
                            <tr class="locator-date-row {{ $isNonWorkingDay ? 'is-non-working-day' : '' }}" data-date-row="{{ $date->toDateString() }}">
                                <th class="locator-date-cell {{ $holiday ? 'is-holiday' : '' }}"><strong>{{ $date->format('M d') }}</strong><small>{{ $date->format('D') }}</small>@if ($holiday)<span class="locator-holiday-label">{{ $holiday->name }}</span>@endif</th>
                                @foreach ($locatorEmployees as $employee)
                                    @php
                                        $cellLeave = $isNonWorkingDay ? null : ($locatorLeaveByDay[$employee->id.'|'.$date->toDateString()] ?? null);
                                    @endphp
                                    <td class="locator-cell-wrap" data-employee-column="{{ $employee->id }}">
                                        <div class="locator-cell is-static {{ $isNonWorkingDay ? 'is-non-working-cell' : ($cellLeave ? 'has-leave' : 'empty-cell') }}" title="{{ $isNonWorkingDay ? ($holiday?->name ?? 'Weekend') : ($cellLeave ? $cellLeave->leave_type.' · '.$cellLeave->leaveDatesLabel() : 'No approved leave') }}">
                                            @if ($cellLeave)
                                                <strong>{{ $cellLeave->leave_type }}</strong>
                                                <small>{{ $cellLeave->leaveDatesLabel() }}</small>
                                            @endif
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    @empty
                        <tr><td colspan="{{ 1 + max(1, $locatorEmployees->count()) }}" class="locator-empty-state">No dates available for this year.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="locator-map-note">Approved leave appears in each employee's column. Weekends and non-working holidays are excluded; holidays are marked beside their dates.</p>
    @elseif ($selectedLocatorEmployee)
        <div class="locator-selected-calendar">
            <aside class="locator-employee-sticky" aria-label="Selected employee">
                <div class="locator-employee-sticky-title">Employee</div>
                <div class="locator-employee-sticky-labels"><span>ID No.</span><span>Employee Name</span></div>
                <div class="locator-employee-sticky-values"><span>{{ $selectedLocatorEmployee->employee_id }}</span><strong>{{ $selectedLocatorEmployee->name }}</strong></div>
            </aside>
            <div class="locator-calendar-wrap" aria-label="{{ $selectedLocatorEmployee->name }} leave calendar for {{ $locatorCalendarMonth->format('F Y') }}">
                <div class="locator-calendar-grid">
                @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $weekday)
                    <div class="locator-calendar-weekday">{{ $weekday }}</div>
                @endforeach

                @for ($blankDay = 0; $blankDay < $locatorCalendarMonth->copy()->startOfMonth()->dayOfWeek; $blankDay++)
                    <div class="locator-calendar-empty" aria-hidden="true"></div>
                @endfor

                @foreach ($locatorCalendarDays as $date)
                    @php
                        $dayLeave = $locatorLeaveByDay[$selectedLocatorEmployee->id.'|'.$date->toDateString()] ?? null;
                        $holiday = $holidays->first(fn ($item) => $item->date->toDateString() === $date->toDateString());
                    @endphp
                    <div class="locator-calendar-day {{ $holiday ? 'has-holiday' : '' }}">
                        <strong class="locator-calendar-day-number">{{ $date->day }}</strong>
                        @if ($holiday)
                            <span class="locator-calendar-holiday">{{ $holiday->name }}</span>
                        @endif
                        @if ($dayLeave)
                            <span class="locator-calendar-entry is-leave" title="{{ $dayLeave->leave_type }} · {{ $dayLeave->leaveDatesLabel() }}">{{ $dayLeave->leave_type }}</span>
                        @endif
                    </div>
                @endforeach
                </div>
            </div>
        </div>
        <p class="locator-map-note">Approved leave is shown on each working day it covers.</p>
    @else
        <p class="empty locator-select-employee">Search above and choose one employee to view their monthly leave calendar.</p>
    @endif
</section>
