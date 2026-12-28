<?php

namespace App\Http\Controllers;

use App\Models\EmployeeLocationRecord;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeLocationRecordController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRecord($request);
        $validated['entered_by'] = $request->user()->id;
        $validated['source'] = 'manual';

        EmployeeLocationRecord::create($validated);

        return back()->with('success', 'Location activity record added.');
    }

    public function storeForEmployee(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->recordValidationRules(includeTiming: false));
        $validated['recorded_at'] = now();
        $validated['user_id'] = $request->user()->id;
        $validated['entered_by'] = $request->user()->id;
        $validated['source'] = 'manual';

        EmployeeLocationRecord::create($validated);

        return redirect()->route('employee.page', ['page' => 'activity'])->with('success', 'Your activity was added to the Staff Locator.');
    }

    public function update(Request $request, EmployeeLocationRecord $locationRecord): RedirectResponse
    {
        $locationRecord->update([
            ...$this->validateRecord($request),
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Location activity record updated.');
    }

    public function destroy(Request $request, EmployeeLocationRecord $locationRecord): RedirectResponse
    {
        $locationRecord->update(['deleted_by' => $request->user()->id]);
        $locationRecord->delete();

        return back()->with('success', 'Location activity record removed.');
    }

    public function export(Request $request): StreamedResponse
    {
        $records = $this->filteredRecords($request)->orderBy('recorded_at')->get();

        return Response::streamDownload(function () use ($records): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Employee ID', 'Employee', 'Department', 'Position', 'Date and time', 'Location type', 'Location', 'Address', 'Activity type', 'Activity', 'Description', 'Start time', 'End time', 'Latitude', 'Longitude', 'Source']);

            foreach ($records as $record) {
                fputcsv($output, [
                    $this->spreadsheetSafe($record->employee->employee_id),
                    $this->spreadsheetSafe($record->employee->name),
                    $this->spreadsheetSafe($record->employee->office),
                    $this->spreadsheetSafe($record->employee->position),
                    $record->recorded_at->format('Y-m-d H:i'),
                    $record->location_type,
                    $this->spreadsheetSafe($record->location_name),
                    $this->spreadsheetSafe($record->address),
                    $record->activity_type,
                    $this->spreadsheetSafe($record->activity_title),
                    $this->spreadsheetSafe($record->activity_description),
                    $record->started_at?->format('Y-m-d H:i'),
                    $record->ended_at?->format('Y-m-d H:i'),
                    $record->latitude,
                    $record->longitude,
                    'Manual entry',
                ]);
            }

            fclose($output);
        }, 'staff-locator-report.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array<string, mixed> */
    private function validateRecord(Request $request): array
    {
        return $request->validate($this->recordValidationRules(true));
    }

    /** @return array<string, array<int, mixed>> */
    private function recordValidationRules(bool $includeEmployeeId = false, bool $includeTiming = true): array
    {
        $rules = [
            'location_type' => ['required', Rule::in(EmployeeLocationRecord::LOCATION_TYPES)],
            'location_name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'activity_type' => ['required', Rule::in(EmployeeLocationRecord::ACTIVITY_TYPES)],
            'activity_title' => ['required', 'string', 'max:255'],
            'activity_description' => ['nullable', 'string', 'max:5000'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
        ];

        if ($includeTiming) {
            $rules['recorded_at'] = ['required', 'date'];
            $rules['started_at'] = ['nullable', 'date'];
            $rules['ended_at'] = ['nullable', 'date', 'after_or_equal:started_at'];
        }

        if ($includeEmployeeId) {
            $rules['user_id'] = ['required', 'integer', Rule::exists('users', 'id')->where('role', 'employee')];
        }

        return $rules;
    }

    private function filteredRecords(Request $request): Builder
    {
        $filters = $request->validate([
            'locator_year' => ['nullable', 'integer', 'between:2000,2100'],
            'locator_month' => ['nullable', Rule::in(['all', ...array_map('strval', range(1, 12))])],
            'locator_employee_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'employee')],
            'locator_department' => ['nullable', 'string', 'max:255'],
            'locator_location' => ['nullable', Rule::in(EmployeeLocationRecord::LOCATION_TYPES)],
            'locator_activity' => ['nullable', Rule::in(EmployeeLocationRecord::ACTIVITY_TYPES)],
            'locator_from' => ['nullable', 'date'],
            'locator_to' => ['nullable', 'date', 'after_or_equal:locator_from'],
        ]);
        $year = (int) ($filters['locator_year'] ?? now()->year);
        $month = $filters['locator_month'] ?? 'all';
        $start = Carbon::create($year, $month === 'all' ? 1 : (int) $month, 1)->startOfDay();
        $end = $month === 'all' ? $start->copy()->endOfYear() : $start->copy()->endOfMonth();

        if (! empty($filters['locator_from'])) {
            $start = $start->max(Carbon::parse($filters['locator_from'])->startOfDay());
        }
        if (! empty($filters['locator_to'])) {
            $end = $end->min(Carbon::parse($filters['locator_to'])->endOfDay());
        }

        $query = EmployeeLocationRecord::query()
            ->with('employee:id,name,employee_id,office,position');

        if ($start->greaterThan($end)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereBetween('recorded_at', [$start, $end])
            ->when($filters['locator_employee_id'] ?? null, fn (Builder $query, int $employeeId) => $query->where('user_id', $employeeId))
            ->when($filters['locator_department'] ?? null, fn (Builder $query, string $department) => $query->whereHas('employee', fn (Builder $employeeQuery) => $employeeQuery->where('office', $department)))
            ->when($filters['locator_location'] ?? null, fn (Builder $query, string $location) => $query->where('location_type', $location))
            ->when($filters['locator_activity'] ?? null, fn (Builder $query, string $activity) => $query->where('activity_type', $activity));
    }

    private function spreadsheetSafe(?string $value): string
    {
        $value = $value ?? '';

        return preg_match('/^[=+@\-\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
