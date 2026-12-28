<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Report · {{ $year }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}" sizes="any">
    <link rel="stylesheet" href="{{ asset('css/attendance.css') }}?v={{ filemtime(public_path('css/attendance.css')) }}">
</head>
<body class="attendance-print-page">
    <header class="attendance-print-header">
        <div>
            <h1>Attendance Report</h1>
            <p>{{ $month ? \Carbon\Carbon::create($year, $month, 1)->format('F Y') : 'January – December' }} {{ $year }}</p>
        </div>
        <button class="btn print-action" type="button" onclick="window.print()">Print / Save as PDF</button>
    </header>

    @foreach ($periods as $period)
        <section class="attendance-print-month">
            <h2>{{ $period['month']->format('F Y') }}</h2>
            <div class="attendance-table-wrap">
                <table class="attendance-table">
                    <thead>
                        <tr>
                            <th>MONTH / DATE</th>
                            @foreach ($employees as $employee)
                                <th>{{ $employee->name }}<small>{{ $employee->employee_id }}</small></th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($period['dates'] as $date)
                            <tr>
                                <th>{{ $date->format('M d') }}</th>
                                @foreach ($employees as $employee)
                                    @php($currentStatus = $attendanceByDate[$date->toDateString().'_'.$employee->id] ?? 'Not marked')
                                    <td>{{ $currentStatus }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
</body>
</html>
