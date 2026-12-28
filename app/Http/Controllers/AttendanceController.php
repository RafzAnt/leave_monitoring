<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    private const STATUSES = ['Present', 'Absent', 'Late', 'Excused'];

    public function index(Request $request): View
    {
        $report = $this->reportData($request);

        return view('admin.attendance', [
            ...$report,
            'page' => 'attendance',
            'user' => $request->user(),
            'pendingCount' => DB::table('leave_requests')->where('status', 'Pending')->count(),
            'employeeOptions' => User::where('role', 'employee')->orderBy('name')->get(['id', 'name', 'employee_id']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where('role', 'employee')],
            'date' => ['required', 'date'],
            'status' => ['required', Rule::in(self::STATUSES)],
        ]);

        Attendance::updateOrCreate(
            ['user_id' => $validated['user_id'], 'date' => $validated['date']],
            ['status' => $validated['status']],
        );

        return back()->with('success', 'Attendance saved.');
    }

    public function destroy(Attendance $attendance): RedirectResponse
    {
        $attendance->delete();

        return back()->with('success', 'Attendance entry removed.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $report = $this->reportData($request);
        $filename = sprintf('attendance-%s-%s.csv', $report['year'], $report['month'] ?? 'all-months');

        return response()->streamDownload(function () use ($report): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv(
                $output,
                ['MONTH / DATE', ...$report['employees']->map(fn (User $employee): string => $this->safeCsvValue($employee->name))->all()],
                ',',
                '"',
                '',
            );

            foreach ($report['periods'] as $period) {
                fputcsv($output, [strtoupper($period['month']->format('F Y'))], ',', '"', '');

                foreach ($period['dates'] as $date) {
                    $row = [$date->format('M d')];
                    foreach ($report['employees'] as $employee) {
                        $row[] = $report['attendanceByDate'][$date->toDateString().'_'.$employee->id] ?? 'Not marked';
                    }
                    fputcsv($output, $row, ',', '"', '');
                }
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function print(Request $request): View
    {
        return view('admin.attendance-print', $this->reportData($request));
    }

    /**
     * @return array{
     *     year: int,
     *     month: ?int,
     *     employeeFilter: ?string,
     *     search: string,
     *     employees: Collection<int, User>,
     *     periods: array<int, array{month: Carbon, dates: CarbonPeriod}>,
     *     attendanceByDate: array<string, string>,
     *     attendanceIds: array<string, int>,
     *     statistics: array{present: int, absent: int, late: int, excused: int}
     * }
     */
    private function reportData(Request $request): array
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'month' => ['nullable', Rule::in(['all', ...range(1, 12)])],
            'employee' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'employee')],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $year = (int) ($validated['year'] ?? now()->year);
        $monthInput = (string) ($validated['month'] ?? now()->month);
        $month = $monthInput === 'all' ? null : (int) $monthInput;
        $start = Carbon::create($year, $month ?? 1, 1)->startOfDay();
        $end = $month === null ? $start->copy()->endOfYear() : $start->copy()->endOfMonth();
        $search = trim((string) ($validated['search'] ?? ''));
        $employeeFilter = isset($validated['employee']) ? (string) $validated['employee'] : null;

        $employees = User::query()
            ->where('role', 'employee')
            ->where(function ($query) use ($start, $end): void {
                $query->where('active', true)
                    ->orWhereHas('attendanceRecords', function ($attendanceQuery) use ($start, $end): void {
                        $attendanceQuery->whereBetween('date', [$start->toDateString(), $end->toDateString()]);
                    });
            })
            ->when($employeeFilter, fn ($query) => $query->whereKey($employeeFilter))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($employeeQuery) use ($search): void {
                    $employeeQuery->where('name', 'like', '%'.$search.'%')
                        ->orWhere('employee_id', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('name')
            ->get();

        $attendance = Attendance::query()
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->whereIn('user_id', $employees->modelKeys())
            ->get(['user_id', 'date', 'status']);

        $attendanceByDate = $attendance->mapWithKeys(fn (Attendance $record): array => [
            $record->date->toDateString().'_'.$record->user_id => $record->status,
        ])->all();
        $attendanceIds = $attendance->mapWithKeys(fn (Attendance $record): array => [
            $record->date->toDateString().'_'.$record->user_id => $record->id,
        ])->all();

        $months = $month === null ? range(1, 12) : [$month];
        $periods = array_map(function (int $monthNumber) use ($year): array {
            $monthStart = Carbon::create($year, $monthNumber, 1)->startOfDay();

            return [
                'month' => $monthStart,
                'dates' => CarbonPeriod::create($monthStart, $monthStart->copy()->endOfMonth()),
            ];
        }, $months);

        return [
            'year' => $year,
            'month' => $month,
            'employeeFilter' => $employeeFilter,
            'search' => $search,
            'employees' => $employees,
            'periods' => $periods,
            'attendanceByDate' => $attendanceByDate,
            'attendanceIds' => $attendanceIds,
            'statistics' => [
                'present' => $attendance->where('status', 'Present')->count(),
                'absent' => $attendance->where('status', 'Absent')->count(),
                'late' => $attendance->where('status', 'Late')->count(),
                'excused' => $attendance->where('status', 'Excused')->count(),
            ],
        ];
    }

    private function safeCsvValue(string $value): string
    {
        return preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }
}
