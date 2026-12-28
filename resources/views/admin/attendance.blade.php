@extends('layouts.portal')

@section('content')
    <div class="attendance-page">
        <div class="heading attendance-heading">
            <div>
                <h1>Leave Monitoring System</h1>
                <p>Review and update daily attendance records across your team.</p>
            </div>
            <div class="attendance-actions">
                <a class="btn light" href="{{ route('admin.page', ['page' => 'employees']) }}">Manage employees</a>
                <a class="btn light" href="{{ route('admin.page', ['page' => 'accounts']) }}">Add employee</a>
                <a class="btn light" href="{{ route('admin.attendance.print', request()->query()) }}" target="_blank" rel="noopener">Print / Save PDF</a>
                <a class="btn" href="{{ route('admin.attendance.export', request()->query()) }}">Export Excel CSV</a>
            </div>
        </div>
        
        <section class="attendance-stats" aria-label="Attendance summary">
            <article class="attendance-stat">
                <span class="attendance-stat-icon members" aria-hidden="true">♙</span>
                <div><p>Total Members</p><strong>{{ $employees->count() }}</strong><small>In this view</small></div>
            </article>
            <article class="attendance-stat">
                <span class="attendance-stat-icon present" aria-hidden="true">✓</span>
                <div><p>Present</p><strong>{{ $statistics['present'] }}</strong><small>Attendance records</small></div>
            </article>
            ]
            
            <article class="attendance-stat">
                <span class="attendance-stat-icon absent" aria-hidden="true">×</span>
                <div><p>Absent</p><strong>{{ $statistics['absent'] }}</strong><small>Attendance records</small></div>
            </article>
            <article class="attendance-stat">
                <span class="attendance-stat-icon late" aria-hidden="true">◷</span>
                <div><p>Late</p><strong>{{ $statistics['late'] }}</strong><small>Attendance records</small></div>
            </article>
        </section>

        <section class="panel attendance-controls-panel">
            <form class="attendance-filters" method="GET" action="{{ route('admin.attendance.index') }}">
                <div class="field">
                    <label for="attendance-month">Month</label>
                    <select id="attendance-month" name="month">
                        <option value="all" @selected($month === null)>All months</option>
                        @foreach (range(1, 12) as $monthNumber)
                            <option value="{{ $monthNumber }}" @selected($month === $monthNumber)>
                                {{ \Carbon\Carbon::create($year, $monthNumber, 1)->format('F') }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="field attendance-year-field">
                    <label for="attendance-year">Year</label>
                    <input id="attendance-year" type="number" min="2000" max="2100" name="year" value="{{ $year }}" required>
                </div>
                <div class="field">
                    <label for="attendance-employee">Employee</label>
                    <select id="attendance-employee" name="employee">
                        <option value="">All employees</option>
                        @foreach ($employeeOptions as $employeeOption)
                            <option value="{{ $employeeOption->id }}" @selected($employeeFilter === (string) $employeeOption->id)>
                                {{ $employeeOption->name }} · {{ $employeeOption->employee_id }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="field attendance-search-field">
                    <label for="attendance-search">Search</label>
                    <input id="attendance-search" type="search" name="search" value="{{ $search }}" placeholder="Name or employee ID">
                </div>
                <button class="btn attendance-filter-button" type="submit">Apply filters</button>
            </form>
        </section>

        <section class="panel attendance-table-panel">
            <div class="attendance-table-heading">
                <div>
                    <h2>{{ $month ? \Carbon\Carbon::create($year, $month, 1)->format('F Y') : 'Yearly attendance · '.$year }}</h2>
                    <p>Choose a status in an employee’s column, then save that date’s record.</p>
                </div>
                <div class="attendance-legend" aria-label="Attendance status legend">
                    <span class="status-badge status-present">Present</span>
                    <span class="status-badge status-absent">Absent</span>
                    <span class="status-badge status-late">Late</span>
                    <span class="status-badge status-excused">Excused</span>
                </div>
            </div>

            <div class="attendance-table-wrap">
                <table class="attendance-table">
                    <thead>
                        <tr>
                            <th class="attendance-date-heading">MONTH / DATE</th>
                            @foreach ($employees as $employee)
                                <th class="attendance-employee-heading">
                                    <strong>{{ $employee->name }}</strong>
                                    <small>{{ $employee->employee_id }}</small>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($periods as $period)
                            <tr class="attendance-month-row">
                                <th colspan="{{ $employees->count() + 1 }}">{{ strtoupper($period['month']->format('F Y')) }}</th>
                            </tr>
                            @foreach ($period['dates'] as $date)
                                <tr>
                                    <th class="attendance-date-cell" scope="row">{{ $date->format('M d') }}</th>
                                    @foreach ($employees as $employee)
                                        @php($recordKey = $date->toDateString().'_'.$employee->id)
                                        @php($currentStatus = $attendanceByDate[$recordKey] ?? '')
                                        <td>
                                            <form class="attendance-cell-form" method="POST" action="{{ route('admin.attendance.store') }}">
                                                @csrf
                                                <input type="hidden" name="user_id" value="{{ $employee->id }}">
                                                <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                                                <label class="sr-only" for="attendance-{{ $employee->id }}-{{ $date->format('Ymd') }}">
                                                    {{ $employee->name }} on {{ $date->format('F j, Y') }}
                                                </label>
                                                <select
                                                    id="attendance-{{ $employee->id }}-{{ $date->format('Ymd') }}"
                                                    name="status"
                                                    class="attendance-status-select {{ $currentStatus ? 'status-select-'.strtolower($currentStatus) : '' }}"
                                                    required
                                                >
                                                    <option value="" disabled @selected($currentStatus === '')>Not marked</option>
                                                    @foreach (['Present', 'Absent', 'Late', 'Excused'] as $attendanceStatus)
                                                        <option value="{{ $attendanceStatus }}" @selected($currentStatus === $attendanceStatus)>{{ $attendanceStatus }}</option>
                                                    @endforeach
                                                </select>
                                                <button class="attendance-save-button" type="submit" aria-label="Save {{ $employee->name }} attendance for {{ $date->format('F j, Y') }}">Save</button>
                                            </form>
                                            @if ($currentStatus !== '')
                                                <form method="POST" action="{{ route('admin.attendance.destroy', $attendanceIds[$recordKey]) }}" data-confirm="Remove this attendance record?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="attendance-remove-button" type="submit" aria-label="Remove {{ $employee->name }} attendance for {{ $date->format('F j, Y') }}">×</button>
                                                </form>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="{{ $employees->count() + 1 }}" class="attendance-empty">
                                    No attendance dates are available for this period.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($employees->isEmpty())
                <p class="attendance-empty-note">No employees match these filters. Create an employee account to start recording attendance.</p>
            @endif
        </section>
    </div>
@endsection
