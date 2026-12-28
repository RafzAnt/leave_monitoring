@extends('layouts.portal')

@section('content')
    @php
        $historyEmployees = $historyApplications->groupBy('user_id');
        $daysInMonth = $calendarMonth->daysInMonth;
        $leaveCodes = [
            'Vacation Leave' => 'VL',
            'Mandatory/Forced Leave' => 'FL',
            'Mandatory Leave' => 'FL',
            'Sick Leave' => 'SL',
            'Maternity Leave' => 'ML',
            'Paternity Leave' => 'PL',
            'Special Privilege Leave' => 'SPL',
            'Solo Parent Leave' => 'SoPL',
            '10-Day VAWC Leave' => 'VAWCL',
            'VAWC Leave' => 'VAWCL',
            'Rehabilitation Privilege Leave' => 'RL',
            'Special Leave Benefits for Women' => 'SLBW',
            'Special Emergency (Calamity) Leave' => 'SEL',
            'Adoption Leave' => 'AL',
            'Wellness Leave' => 'WELL',
            'Other Leave' => 'OTH',
        ];
        $legend = [
            'VL' => 'Vacation Leave', 'FL' => 'Mandatory/Forced Leave', 'SL' => 'Sick Leave',
            'ML' => 'Maternity Leave', 'PL' => 'Paternity Leave', 'SPL' => 'Special Privilege Leave',
            'SoPL' => 'Solo Parent Leave', 'VAWCL' => 'VAWC Leave', 'RL' => 'Rehabilitation Privilege Leave',
            'SLBW' => 'Special Leave Benefits for Women', 'SEL' => 'Special Emergency (Calamity) Leave',
            'AL' => 'Adoption Leave', 'WELL' => 'Wellness Leave', 'OTH' => 'Other Leave',
        ];
    @endphp

    <div class="heading">
        <h1>Leave History</h1>
        <p>Track processed employee leave schedules in a monthly calendar.</p>
    </div>

    <section class="panel history-panel">
        <div class="panel-head history-panel-head">
            <div>
                <h3>{{ $calendarMonth->format('F Y') }} Leave Tracker</h3>
                <p class="muted">Each row represents an employee. Colored entries show processed leave for each workday.</p>
            </div>
            <div class="history-month-controls">
                <a
                    class="btn light small"
                    href="{{ route('admin.page', ['page' => 'history', 'month' => $calendarMonth->copy()->subMonth()->format('Y-m')]) }}"
                    aria-label="Previous month"
                >‹</a>
                <form method="GET" action="{{ route('admin.page', ['page' => 'history']) }}" class="history-month-picker" data-history-month-form>
                    <label class="sr-only" for="history-month">Select month</label>
                    <input id="history-month" type="month" name="month" value="{{ $calendarMonth->format('Y-m') }}" data-history-month-input>
                </form>
                <a class="btn light small" href="{{ route('admin.page', ['page' => 'history']) }}">Today</a>
                <a
                    class="btn light small"
                    href="{{ route('admin.page', ['page' => 'history', 'month' => $calendarMonth->copy()->addMonth()->format('Y-m')]) }}"
                    aria-label="Next month"
                >›</a>
            </div>
        </div>

        <div class="history-legend" aria-label="Leave type legend">
            <strong>Leave type legend</strong>
            @foreach ($legend as $code => $label)
                <span><i class="history-entry leave-code-{{ strtolower($code) }}">{{ $code }}</i>{{ $label }}</span>
            @endforeach
        </div>

        <div class="stats history-stats">
            <article class="stat tone-blue">
                <p>Employees Shown</p>
                <h2>{{ $historyEmployees->count() }}</h2>
            </article>
            <article class="stat tone-green">
                <p>Approved Applications</p>
                <h2>{{ $historyApplications->where('status', 'Approved')->count() }}</h2>
            </article>
            <article class="stat tone-red">
                <p>Rejected Applications</p>
                <h2>{{ $historyApplications->where('status', 'Rejected')->count() }}</h2>
            </article>
            <article class="stat tone-teal">
                <p>Leave Days in View</p>
                <h2>{{ $historyLeaveDayCount }}</h2>
            </article>
        </div>
 
        <div class="toolbar history-toolbar">
            <label class="sr-only" for="history-search">Search leave history</label>
            <input id="history-search" data-history-search placeholder="Search employee name, ID, or application ID...">
            <label class="sr-only" for="history-status">Filter by status</label>
            <select id="history-status" data-history-status-filter>
                <option value="all">All Processed Statuses</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
            </select>
        </div>

        <div class="history-table-wrap">
            <table class="history-table" id="history-table">
                <thead>
                    <tr class="history-month-row">
                        <th colspan="2">Employee</th>
                        <th colspan="{{ $daysInMonth }}">{{ $calendarMonth->format('F Y') }}</th>
                    </tr>
                    <tr>
                        <th class="history-id-column">ID No.</th>
                        <th class="history-name-column">Employee Name</th>
                        @for ($day = 1; $day <= $daysInMonth; $day++)
                            @php
                                $date = $calendarMonth->copy()->day($day);
                            @endphp
                            <th class="history-date-column {{ $date->isWeekend() ? 'is-weekend' : '' }}">
                                <span>{{ $date->format('D') }}</span>
                                <strong>{{ $day }}</strong>
                            </th>
                        @endfor
                    </tr>
                </thead>
                <tbody>
                    @forelse ($historyEmployees as $employeeApplications)
                        @php
                            $employee = $employeeApplications->first()->employee;
                            $applicationSearch = $employeeApplications->map(fn ($application) => 'LV-'.str_pad((string) $application->id, 5, '0', STR_PAD_LEFT).' '.$application->leave_type)->implode(' ');
                            $rowSearch = strtolower(($employee?->name ?? 'Former employee').' '.($employee?->employee_id ?? '').' '.$applicationSearch);
                        @endphp
                        <tr class="history-employee-row" data-history-row data-search="{{ $rowSearch }}">
                            <td class="history-id-column">{{ $employee?->employee_id ?? '—' }}</td>
                            <td class="history-name-column">{{ $employee?->name ?? 'Former employee' }}</td>
                            @for ($day = 1; $day <= $daysInMonth; $day++)
                                @php
                                    $date = $calendarMonth->copy()->day($day);
                                    $holiday = $holidays->first(fn ($item) => $item->date->isSameDay($date));
                                    $entries = $date->isWeekend() || ($holiday && $holiday->holiday_type !== 'Special Working Day')
                                        ? collect()
                                        : $employeeApplications->filter(fn ($application) => $application->coversDate($date));
                                @endphp
                                <td class="history-date-cell {{ $date->isWeekend() ? 'is-weekend' : '' }} {{ $holiday ? 'is-holiday' : '' }}">
                                    @foreach ($entries as $application)
                                        @php
                                            $code = $leaveCodes[$application->leave_type] ?? 'OTH';
                                        @endphp
                                        <span
                                            class="history-entry leave-code-{{ strtolower($code) }} {{ strtolower($application->status) }}"
                                            data-history-entry
                                            data-status="{{ strtolower($application->status) }}"
                                            title="LV-{{ str_pad((string) $application->id, 5, '0', STR_PAD_LEFT) }} · {{ $application->leave_type }} · {{ $application->status }} · {{ $application->leaveDatesLabel() }}"
                                        >{{ $code }}</span>
                                    @endforeach
                                </td>
                            @endfor
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $daysInMonth + 2 }}" class="empty">No approved or rejected leave applications for this month.</td>
                        </tr>
                    @endforelse
                    @if ($historyApplications->isNotEmpty())
                        <tr data-history-no-results hidden>
                            <td colspan="{{ $daysInMonth + 2 }}" class="empty">No leave history matches your search or status filter.</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        <div class="history-summary">
            <span><i class="history-status-key approved-key"></i>Approved</span>
            <span><i class="history-status-key rejected-key"></i>Rejected</span>
            <small>Hover over a colored entry to view its application details. A red outline marks rejected leave.</small>
        </div>
    </section>
@endsection
