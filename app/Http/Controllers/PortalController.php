<?php

namespace App\Http\Controllers;

use App\Mail\EmployeeAccountCreated;
use App\Models\EmployeeLocationRecord;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use SensitiveParameter;
use Throwable;

class PortalController extends Controller
{
    private const EMPLOYEE_PAGES = ['dashboard', 'apply', 'applications', 'calendar', 'activity', 'balances', 'history', 'profile', 'settings'];

    private const ADMIN_PAGES = ['dashboard', 'employees', 'applications', 'calendar', 'balances', 'history', 'reports', 'accounts', 'settings'];

    public function page(Request $request, string $page = 'dashboard'): View|RedirectResponse
    {
        $area = $request->user()->role;
        if (! in_array($page, $area === 'admin' ? self::ADMIN_PAGES : self::EMPLOYEE_PAGES, true)) {
            abort(404);
        }

        $user = $request->user();
        $monthInput = $request->query('month');
        $hasSelectedMonth = is_string($monthInput) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthInput) === 1;
        $calendarMonth = $hasSelectedMonth
            ? Carbon::createFromFormat('!Y-m', $monthInput)
            : now()->startOfMonth();
        $calendarSection = $area === 'admin' && $page === 'calendar' && $request->query('section') === 'locator'
            ? 'locator'
            : 'leave';
        $data = ['page' => $page, 'user' => $user, 'calendarMonth' => $calendarMonth, 'calendarSection' => $calendarSection];

        if ($area === 'employee') {
            if ($page === 'applications') {
                LeaveRequest::where('user_id', $user->id)
                    ->whereNotNull('decided_at')
                    ->whereNull('decision_seen_at')
                    ->update(['decision_seen_at' => now()]);
            }

            $data['applications'] = LeaveRequest::where('user_id', $user->id)->latest()->get();
            $data['unseenDecisionCount'] = $data['applications']
                ->filter(fn (LeaveRequest $application): bool => $application->decided_at !== null && $application->decision_seen_at === null)
                ->count();
            if ($page === 'dashboard') {
                $data = [...$data, ...$this->employeeDashboardData($user, $data['applications'])];
            }
            if ($page === 'activity') {
                $data['myLocationRecords'] = EmployeeLocationRecord::query()
                    ->where('user_id', $user->id)
                    ->latest('recorded_at')
                    ->limit(20)
                    ->get();
            }
            if ($page === 'calendar') {
                $data['myCalendarLocationRecords'] = EmployeeLocationRecord::query()
                    ->where('user_id', $user->id)
                    ->whereBetween('recorded_at', [$calendarMonth->copy()->startOfMonth(), $calendarMonth->copy()->endOfMonth()])
                    ->orderBy('recorded_at')
                    ->get();
            }
            $data['balance'] = ['Vacation Leave' => $user->vacation_balance, 'Sick Leave' => $user->sick_balance];
            $data['allLeaves'] = LeaveRequest::with('employee')->where('status', 'Approved')->whereDate('date_from', '<=', $calendarMonth->copy()->endOfMonth())->whereDate('date_to', '>=', $calendarMonth)->get();
            $data['holidays'] = $page === 'apply'
                ? Holiday::orderBy('date')->get()
                : Holiday::whereBetween('date', [$calendarMonth->copy()->startOfYear(), $calendarMonth->copy()->endOfYear()])->orderBy('date')->get();
        } else {
            $data['employees'] = User::where('role', 'employee')->orderBy('name')->get();
            if ($page === 'accounts') {
                $data['accounts'] = User::query()->orderBy('role')->orderBy('name')->get();
                $data['suggestedEmployeeId'] = User::nextEmployeeId();
            }
            $data['applications'] = LeaveRequest::with('employee')->latest()->get();
            $data['pendingCount'] = LeaveRequest::where('status', 'Pending')->count();
            $data['approvedCount'] = LeaveRequest::where('status', 'Approved')->count();
            $data['rejectedCount'] = LeaveRequest::where('status', 'Rejected')->count();
            $data['allLeaves'] = LeaveRequest::with('employee')->where('status', 'Approved')->whereDate('date_from', '<=', $calendarMonth->copy()->endOfMonth())->whereDate('date_to', '>=', $calendarMonth)->get();
            $data['holidays'] = Holiday::whereBetween('date', [$calendarMonth->copy()->startOfYear(), $calendarMonth->copy()->endOfYear()])->orderBy('date')->get();
            $data['calendarShowsAllMonths'] = $page === 'calendar'
                && $calendarSection === 'locator'
                && ($request->query('period') === 'all' || ! $hasSelectedMonth);
            $data['calendarMonths'] = $data['calendarShowsAllMonths']
                ? collect(range(0, 11))->map(fn (int $offset): Carbon => $calendarMonth->copy()->startOfYear()->addMonths($offset))
                : collect([$calendarMonth]);

            if ($page === 'calendar' && $calendarSection === 'locator') {
                $locatorSearch = $request->validate([
                    'locator_employee_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'employee')],
                ]);
                $locatorPeriodStart = $data['calendarShowsAllMonths'] ? $calendarMonth->copy()->startOfYear() : $calendarMonth->copy()->startOfMonth();
                $locatorPeriodEnd = $data['calendarShowsAllMonths'] ? $calendarMonth->copy()->endOfYear() : $calendarMonth->copy()->endOfMonth();

                $data['locatorSelectedEmployee'] = $data['employees']->firstWhere('id', (int) ($locatorSearch['locator_employee_id'] ?? 0));
                $data['locationRecords'] = EmployeeLocationRecord::query()
                    ->with('employee')
                    ->whereBetween('recorded_at', [$locatorPeriodStart, $locatorPeriodEnd])
                    ->when($data['locatorSelectedEmployee'], fn ($query, User $employee) => $query->where('user_id', $employee->id))
                    ->orderBy('recorded_at')
                    ->get();
                $locatorApprovedLeaves = LeaveRequest::query()
                    ->with('employee')
                    ->where('status', 'Approved')
                    ->when($data['locatorSelectedEmployee'], fn ($query, User $employee) => $query->where('user_id', $employee->id))
                    ->whereDate('date_from', '<=', $locatorPeriodEnd)
                    ->whereDate('date_to', '>=', $locatorPeriodStart)
                    ->orderBy('date_from')
                    ->get();
                $data['locatorLeavesByDate'] = collect($this->leaveWorkingDays(
                    $locatorApprovedLeaves,
                    $locatorPeriodStart,
                    $locatorPeriodEnd,
                    $data['holidays']->keyBy(fn (Holiday $holiday): string => $holiday->date->toDateString()),
                ))->groupBy('date')->map(fn ($leaveDays) => $leaveDays->pluck('leave'));
            }

            if ($page === 'calendar' && $calendarSection === 'leave') {
                $filters = $request->validate([
                    'locator_year' => ['nullable', 'integer', 'between:2000,2100'],
                    'locator_month' => ['nullable', Rule::in(['all', ...array_map('strval', range(1, 12))])],
                    'locator_employee_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'employee')],
                    'locator_department' => ['nullable', 'string', 'max:255'],
                    'locator_from' => ['nullable', 'date'],
                    'locator_to' => ['nullable', 'date', 'after_or_equal:locator_from'],
                ]);
                $locatorYear = (int) ($filters['locator_year'] ?? now()->year);
                $requestedLocatorMonth = $filters['locator_month'] ?? 'all';
                $locatorMonth = $requestedLocatorMonth === 'all' && ! empty($filters['locator_employee_id'])
                    ? (string) now()->month
                    : $requestedLocatorMonth;
                $locatorStart = Carbon::create($locatorYear, $locatorMonth === 'all' ? 1 : (int) $locatorMonth, 1)->startOfDay();
                $locatorEnd = $locatorMonth === 'all' ? $locatorStart->copy()->endOfYear() : $locatorStart->copy()->endOfMonth();

                if (! empty($filters['locator_from'])) {
                    $locatorStart = $locatorStart->max(Carbon::parse($filters['locator_from'])->startOfDay());
                }
                if (! empty($filters['locator_to'])) {
                    $locatorEnd = $locatorEnd->min(Carbon::parse($filters['locator_to'])->endOfDay());
                }

                $data['holidays'] = Holiday::query()
                    ->whereBetween('date', [$locatorStart, $locatorEnd])
                    ->orderBy('date')
                    ->get();
                $locatorHolidayDates = $data['holidays']->keyBy(fn (Holiday $holiday): string => $holiday->date->toDateString());

                $locatorEmployees = User::query()
                    ->where('role', 'employee')
                    ->when($filters['locator_department'] ?? null, fn ($query, $office) => $query->where('office', $office))
                    ->when($filters['locator_employee_id'] ?? null, fn ($query, $employeeId) => $query->where('id', $employeeId))
                    ->orderBy('name')
                    ->get();
                $validLocatorRange = $locatorStart->lessThanOrEqualTo($locatorEnd);
                $approvedLeaves = $validLocatorRange
                    ? LeaveRequest::query()
                        ->where('status', 'Approved')
                        ->whereIn('user_id', $locatorEmployees->modelKeys())
                        ->whereDate('date_from', '<=', $locatorEnd)
                        ->whereDate('date_to', '>=', $locatorStart)
                        ->orderBy('date_from')
                        ->get()
                    : collect();
                $leaveByEmployeeDay = [];
                foreach ($this->leaveWorkingDays($approvedLeaves, $locatorStart, $locatorEnd, $locatorHolidayDates) as $leaveDay) {
                    $leaveByEmployeeDay[$leaveDay['leave']->user_id.'|'.$leaveDay['date']] = $leaveDay['leave'];
                }
                $locatorMonths = [];
                if ($validLocatorRange) {
                    $dates = CarbonPeriod::create($locatorStart->copy()->startOfDay(), $locatorEnd->copy()->startOfDay());
                    foreach ($dates as $date) {
                        $holidayDateKey = $date->toDateString();
                        if ($date->isWeekend() && ! $locatorHolidayDates->has($holidayDateKey)) {
                            continue;
                        }

                        $monthKey = $date->format('Y-m');
                        if (! isset($locatorMonths[$monthKey])) {
                            $locatorMonths[$monthKey] = ['date' => $date->copy()->startOfMonth(), 'days' => []];
                        }
                        $locatorMonths[$monthKey]['days'][] = $date->copy();
                    }
                }

                $data['locatorEmployees'] = $locatorEmployees;
                $data['locatorLeaveByDay'] = $leaveByEmployeeDay;
                $data['locatorMonths'] = $locatorMonths;
                $data['locatorFilters'] = $filters;
                $data['locatorYear'] = $locatorYear;
                $data['locatorMonth'] = $locatorMonth;
            }

            if ($page === 'history') {
                $data['historyApplications'] = LeaveRequest::with('employee')
                    ->whereIn('status', ['Approved', 'Rejected'])
                    ->whereDate('date_from', '<=', $calendarMonth->copy()->endOfMonth())
                    ->whereDate('date_to', '>=', $calendarMonth->copy()->startOfMonth())
                    ->orderBy('date_from')
                    ->orderBy('id')
                    ->get();

                $data['historyLeaveDayCount'] = count($this->leaveWorkingDays(
                    $data['historyApplications'],
                    $calendarMonth->copy()->startOfMonth(),
                    $calendarMonth->copy()->endOfMonth(),
                    $data['holidays']->keyBy(fn (Holiday $holiday): string => $holiday->date->toDateString()),
                ));
            }
        }

        return view($area.'.'.$page, $data);
    }

    public function apply(Request $request): RedirectResponse
    {
        $leaveDetails = LeaveRequest::LEAVE_DETAILS[$request->input('leave_type')] ?? [];
        $requiresSpecification = in_array(
            $request->input('leave_detail'),
            LeaveRequest::LEAVE_DETAILS_REQUIRING_SPECIFICATION,
            true,
        );

        $validated = $request->validate([
            'leave_type' => ['required', Rule::in(LeaveRequest::LEAVE_TYPES)],
            'leave_detail' => [Rule::requiredIf($leaveDetails !== []), 'nullable', Rule::in($leaveDetails)],
            'leave_detail_specification' => [
                Rule::requiredIf($requiresSpecification),
                'nullable',
                'string',
                'max:255',
            ],
            'leave_dates' => ['required', 'array', 'max:366'],
            'leave_dates.*' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ], [
            'leave_dates.required' => 'Select at least one leave date.',
            'leave_dates.max' => 'You can select up to 366 leave dates in one application.',
            'leave_dates.*.date_format' => 'Each leave date must be a valid date.',
            'leave_dates.*.after_or_equal' => 'Leave dates cannot be in the past.',
        ]);

        /** @var Collection<int, string> $leaveDates */
        $leaveDates = collect($validated['leave_dates'])->unique()->sort()->values();
        $firstDate = $leaveDates->first();
        $lastDate = $leaveDates->last();

        $holidayDates = Holiday::whereDate('date', '>=', $firstDate)
            ->whereDate('date', '<=', $lastDate)
            ->where('holiday_type', '!=', 'Special Working Day')
            ->pluck('date')->map(fn ($date): string => $date->format('Y-m-d'))->all();
        $nonWorkingDates = $leaveDates->filter(fn (string $date): bool => Carbon::parse($date)->isWeekend() || in_array($date, $holidayDates, true));
        if ($nonWorkingDates->isNotEmpty()) {
            $nonWorkingLabels = $nonWorkingDates->map(fn (string $date): string => Carbon::parse($date)->format('M j'))->join(', ', ' and ');

            return back()->withErrors(['leave_dates' => "Leave can only be filed on working days. Remove {$nonWorkingLabels}; weekends and holidays are not counted."])->withInput();
        }

        $hasOverlap = LeaveRequest::where('user_id', $request->user()->id)
            ->whereIn('status', ['Pending', 'Approved'])
            ->whereDate('date_from', '<=', $lastDate)
            ->whereDate('date_to', '>=', $firstDate)
            ->get()
            ->contains(fn (LeaveRequest $existing): bool => $leaveDates->contains(
                fn (string $date): bool => $existing->coversDate(Carbon::parse($date))
            ));
        if ($hasOverlap) {
            return back()->withErrors(['leave_dates' => 'These dates overlap an existing pending or approved application.'])->withInput();
        }

        $allowanceType = (new LeaveRequest([
            'leave_type' => $validated['leave_type'],
            'leave_detail' => $validated['leave_detail'] ?? null,
        ]))->yearlyAllowanceType();
        if ($allowanceType !== null) {
            $allowedDays = LeaveRequest::YEARLY_ALLOWANCES[$allowanceType];

            foreach ($leaveDates->groupBy(fn (string $date): string => substr($date, 0, 4)) as $year => $datesInYear) {
                $daysLeft = max(0, $allowedDays - $this->yearlyAllowanceDaysFiled($request->user(), $allowanceType, (int) $year));

                if ($datesInYear->count() > $daysLeft) {
                    $daysLeftLabel = $daysLeft.' '.Str::plural('day', $daysLeft);

                    return back()->withErrors(['leave_dates' => "{$allowanceType} is limited to {$allowedDays} days a year. You have {$daysLeftLabel} left for {$year} (pending and approved applications count), but selected {$datesInYear->count()}."])->withInput();
                }
            }
        }

        LeaveRequest::create([
            ...$validated,
            'leave_detail_specification' => $requiresSpecification ? $validated['leave_detail_specification'] : null,
            'user_id' => $request->user()->id,
            'date_from' => $firstDate,
            'date_to' => $lastDate,
            'leave_dates' => $leaveDates->all(),
            'working_days' => $leaveDates->count(),
            'status' => 'Pending',
        ]);

        return redirect()->route('employee.page', ['page' => 'applications'])->with('success', 'Your leave application was submitted for review.');
    }

    /**
     * Show the filled-in CS Form No. 6 of an application, read-only, so the admin can review it before deciding.
     */
    public function showApplicationForm(LeaveRequest $leaveRequest): View
    {
        $leaveRequest->load('employee');

        return view('admin.application-form', ['application' => $leaveRequest]);
    }

    public function decide(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['Approved', 'Rejected'])],
            'admin_comment' => ['nullable', 'string', 'max:2000'],
        ]);

        /** @var 'Approved'|'Rejected'|null $savedDecision */
        $savedDecision = DB::transaction(function () use ($leaveRequest, $validated, $request): ?string {
            $leaveRequest = LeaveRequest::lockForUpdate()->findOrFail($leaveRequest->id);
            if ($leaveRequest->status !== 'Pending') {
                return null;
            }

            $employee = User::lockForUpdate()->findOrFail($leaveRequest->user_id);
            $balanceField = $leaveRequest->balanceField();
            $decision = $validated['decision'];
            $comment = $validated['admin_comment'] ?? null;
            $creditsBeforeDecision = [
                'vacation_credits_earned' => $employee->vacation_balance,
                'sick_credits_earned' => $employee->sick_balance,
            ];

            if ($decision === 'Approved' && $balanceField !== null && (float) $employee->{$balanceField} < (float) $leaveRequest->working_days) {
                $decision = 'Rejected';
                $comment = 'Automatically declined because the employee does not have enough leave credits.'.($comment ? ' '.$comment : '');
            } elseif ($decision === 'Approved' && $balanceField !== null) {
                $employee->decrement($balanceField, $leaveRequest->working_days);
            }

            $leaveRequest->update([
                ...$creditsBeforeDecision,
                'status' => $decision,
                'admin_comment' => $comment,
                'decided_by' => $request->user()->id,
                'decided_at' => now(),
            ]);

            return $decision;
        });

        if ($savedDecision === null) {
            return back()->withErrors(['decision' => 'This application has already been reviewed.']);
        }

        if ($savedDecision !== $validated['decision']) {
            return back()->with('success', 'The employee does not have enough leave credits, so the application was declined automatically.');
        }

        return back()->with('success', 'Application decision saved.');
    }

    public function saveEmployee(Request $request): RedirectResponse
    {
        if ($request->filled('username')) {
            $request->merge(['username' => Str::lower(trim((string) $request->input('username')))]);
        }

        if ($request->filled('email')) {
            $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        }

        if ($request->filled('email') && ! $request->filled('username')) {
            $request->merge(['username' => Str::lower(trim((string) $request->input('employee_id')))]);
        }

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'username' => ['required', 'string', 'regex:/^[a-z0-9._-]+$/', 'min:3', 'max:50', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'employee_id' => ['required', 'string', 'max:50', 'unique:users,employee_id'],
            'office' => ['required', 'string', 'max:255'],
            'position' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ], [
            'employee_id.unique' => 'Employee ID :input is already used by another account. Enter a different ID.',
        ]);

        $validated['username'] = Str::lower($validated['username']);
        $validated['email'] ??= null;

        $employee = new User([...$validated, 'role' => 'employee', 'active' => true]);
        $employee->admin_issued_password = $validated['password'];
        $employee->save();

        if ($employee->email === null) {
            return back()->with('success', 'Employee account created.');
        }

        if (! $this->emailAccountCredentials($employee, $validated['password'])) {
            return back()
                ->with('success', 'Employee account created.')
                ->with('warning', "The sign-in details could not be emailed to {$employee->email}. Share the username and password with the employee privately.");
        }

        return back()->with('success', "Employee account created. The username and password were emailed to {$employee->email}.");
    }

    /**
     * Email a new account's username and password. A mail problem is reported instead of thrown,
     * because the account itself has already been saved.
     */
    private function emailAccountCredentials(User $employee, #[SensitiveParameter] string $temporaryPassword): bool
    {
        // The log mailer delivers nothing and would leave the password readable in the log file.
        if (config('mail.default') === 'log') {
            return false;
        }

        try {
            Mail::to($employee->email)->send(new EmployeeAccountCreated($employee, $temporaryPassword));
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }

        return true;
    }

    public function setEmployeeStatus(User $user): RedirectResponse
    {
        abort_unless($user->role === 'employee', 404);
        $user->update(['active' => ! $user->active]);

        return back()->with('success', 'Employee account status updated.');
    }

    public function updateEmployee(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'employee', 404);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'employee_id' => ['required', 'string', 'max:50', Rule::unique('users', 'employee_id')->ignore($user)],
            'office' => ['required', 'string', 'max:255'],
            'position' => ['required', 'string', 'max:255'],
        ]);

        $user->update($validated);

        return back()->with('success', 'Employee details updated.');
    }

    public function resetAccountPassword(Request $request, User $user): RedirectResponse
    {
        abort_unless(in_array($user->role, ['admin', 'employee'], true), 404);

        $validated = $request->validate([
            'password' => ['required', 'string', Password::min(12)->letters()->mixedCase()->numbers()->symbols(), 'confirmed'],
        ]);

        $user->forceFill([
            'password' => $validated['password'],
            'admin_issued_password' => $validated['password'],
            'remember_token' => Str::random(60),
        ])->save();

        return back()->with('success', 'Account password reset. Share the new password privately with its owner.');
    }

    /**
     * Return the password an admin last set for the account, or null when none was saved.
     */
    public function showAccountPassword(User $user): JsonResponse
    {
        abort_unless(in_array($user->role, ['admin', 'employee'], true), 404);

        try {
            $password = $user->admin_issued_password;
        } catch (DecryptException) {
            // Saved with a different APP_KEY; the admin can reset the password to save a new copy.
            $password = null;
        }

        return response()
            ->json(['password' => $password])
            ->header('Cache-Control', 'no-store, private');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'office' => ['required', 'string', 'max:255'],
            'position' => ['required', 'string', 'max:255'],
        ]);
        $request->user()->update($validated);

        return back()->with('success', 'Profile updated.');
    }

    public function updateBalance(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'employee', 404);
        $validated = $request->validate([
            'vacation_balance' => ['required', 'numeric', 'min:0', 'max:9999'],
            'sick_balance' => ['required', 'numeric', 'min:0', 'max:9999'],
        ]);
        $user->update($validated);

        return back()->with('success', 'Leave balances updated.');
    }

    public function saveHoliday(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date', 'unique:holidays,date'],
            'holiday_type' => ['required', Rule::in(['Regular Holiday', 'Special Non-Working Day', 'Additional Special Non-Working Day', 'Special Working Day'])],
        ]);
        Holiday::create($validated);

        return back()->with('success', 'Holiday added to the calendar.');
    }

    public function deleteHoliday(Holiday $holiday): RedirectResponse
    {
        $holiday->delete();

        return back()->with('success', 'Holiday removed from the calendar.');
    }

    /**
     * Gather what the employee dashboard shows: leave credits, this year's leave usage per month,
     * upcoming leave and holidays, colleagues out of office this week, and recent activity.
     *
     * Leave days are counted per working day, so weekends and non-working holidays never count.
     *
     * @param  Collection<int, LeaveRequest>  $applications
     * @return array{
     *     today: Carbon,
     *     greeting: string,
     *     firstName: string,
     *     todayStatus: array{tone: 'leave'|'holiday'|'weekend'|'work', label: string, detail: ?string},
     *     leaveCredits: list<array{label: string, balance: float, used: int}>,
     *     pendingCount: int,
     *     pendingDays: float,
     *     monthlyLeaveUsage: Collection<int, array{month: Carbon, taken: int, scheduled: int, total: int, is_current: bool}>,
     *     chartMax: int,
     *     leaveAllowances: list<array{label: string, used: int, allowed: int, detail: string}>,
     *     mandatoryLeaveDaysLeft: int,
     *     upcomingLeaves: Collection<int, array{leave: LeaveRequest, starts_on: Carbon, days_left: int}>,
     *     upcomingHolidays: Collection<int, Holiday>,
     *     weekDays: list<array{date: Carbon, holiday: ?Holiday}>,
     *     weekIsNext: bool,
     *     teamAway: Collection<int, array{employee: User, leave_types_by_date: array<string, string>}>,
     *     teamAwayToday: int,
     *     recentActivities: Collection<int, EmployeeLocationRecord>,
     *     activitiesLoggedToday: int,
     * }
     */
    private function employeeDashboardData(User $user, Collection $applications): array
    {
        $today = today();
        $todayKey = $today->toDateString();
        $yearStart = $today->copy()->startOfYear();
        $weekIsNext = $today->isWeekend();
        $weekStart = $weekIsNext ? $today->copy()->next(Carbon::MONDAY) : $today->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $weekStart->copy()->addDays(4);

        $holidays = Holiday::query()
            ->whereDate('date', '>=', $weekStart->lessThan($yearStart) ? $weekStart : $yearStart)
            ->orderBy('date')
            ->get();
        $holidaysByDate = $holidays->keyBy(fn (Holiday $holiday): string => $holiday->date->toDateString());
        $nonWorkingHoliday = function (string $dateKey) use ($holidaysByDate): ?Holiday {
            $holiday = $holidaysByDate->get($dateKey);

            return $holiday && $holiday->holiday_type !== 'Special Working Day' ? $holiday : null;
        };

        $leaveDaysThisYear = collect($this->leaveWorkingDays(
            $applications->where('status', 'Approved'),
            $yearStart,
            $today->copy()->endOfYear(),
            $holidaysByDate,
        ));
        $daysUsed = fn (array $leaveTypes): int => $leaveDaysThisYear
            ->filter(fn (array $leaveDay): bool => in_array($leaveDay['leave']->leave_type, $leaveTypes, true))
            ->count();
        $allowanceDaysUsed = fn (string $allowanceType): int => $leaveDaysThisYear
            ->filter(fn (array $leaveDay): bool => $leaveDay['leave']->yearlyAllowanceType() === $allowanceType)
            ->count();
        $mandatoryDaysUsed = $allowanceDaysUsed('Mandatory/Forced Leave');
        $allowanceDetails = [
            'Mandatory/Forced Leave' => 'Required each year; deducted from Vacation Leave credits',
            'Special Privilege Leave' => 'Not deducted from leave credits; unused days do not carry over',
            'Wellness Leave' => 'Listed under Other Leave; not deducted from leave credits',
            'Solo Parent Leave' => 'For solo parents; not deducted from leave credits',
        ];

        $leaveDaysByMonth = $leaveDaysThisYear->groupBy(fn (array $leaveDay): int => (int) substr($leaveDay['date'], 5, 2));
        $monthlyLeaveUsage = collect(range(1, 12))->map(function (int $month) use ($leaveDaysByMonth, $today, $todayKey): array {
            $monthLeaveDays = $leaveDaysByMonth->get($month, collect());
            $takenDays = $monthLeaveDays->filter(fn (array $leaveDay): bool => $leaveDay['date'] <= $todayKey)->count();

            return [
                'month' => Carbon::create($today->year, $month, 1),
                'taken' => $takenDays,
                'scheduled' => $monthLeaveDays->count() - $takenDays,
                'total' => $monthLeaveDays->count(),
                'is_current' => $month === $today->month,
            ];
        });

        $upcomingLeaves = collect($this->leaveWorkingDays(
            $applications->whereIn('status', ['Pending', 'Approved']),
            $today,
            $today->copy()->addYear(),
            $holidaysByDate,
        ))
            ->groupBy(fn (array $leaveDay): int => $leaveDay['leave']->id)
            ->map(fn (Collection $leaveDays): array => [
                'leave' => $leaveDays->first()['leave'],
                'starts_on' => Carbon::parse($leaveDays->min('date')),
                'days_left' => $leaveDays->count(),
            ])
            ->sortBy(fn (array $upcomingLeave): string => $upcomingLeave['starts_on']->toDateString())
            ->values();
        $leaveToday = $upcomingLeaves->first(fn (array $upcomingLeave): bool => $upcomingLeave['leave']->status === 'Approved'
            && $upcomingLeave['starts_on']->isSameDay($today)
        );
        $holidayToday = $nonWorkingHoliday($todayKey);

        $weekLeaves = LeaveRequest::query()
            ->with('employee:id,name')
            ->where('status', 'Approved')
            ->whereDate('date_from', '<=', $weekEnd)
            ->whereDate('date_to', '>=', $weekStart)
            ->get();
        $teamAway = collect($this->leaveWorkingDays($weekLeaves, $weekStart, $weekEnd, $holidaysByDate))
            ->groupBy(fn (array $leaveDay): int => $leaveDay['leave']->user_id)
            ->map(fn (Collection $leaveDays): array => [
                'employee' => $leaveDays->first()['leave']->employee,
                'leave_types_by_date' => $leaveDays->mapWithKeys(fn (array $leaveDay): array => [$leaveDay['date'] => $leaveDay['leave']->leave_type])->all(),
            ])
            ->sortBy(fn (array $away): string => ($away['employee']->is($user) ? '0' : '1').$away['employee']->name)
            ->values();
        $pendingApplications = $applications->where('status', 'Pending');

        return [
            'today' => $today,
            'greeting' => match (true) {
                now()->hour < 12 => 'Good morning',
                now()->hour < 18 => 'Good afternoon',
                default => 'Good evening',
            },
            'firstName' => $user->leaveFormNameParts()['first'] ?: $user->name,
            'todayStatus' => match (true) {
                $leaveToday !== null => ['tone' => 'leave', 'label' => 'On leave today', 'detail' => $leaveToday['leave']->leave_type],
                $holidayToday !== null => ['tone' => 'holiday', 'label' => 'Holiday today', 'detail' => $holidayToday->name],
                $today->isWeekend() => ['tone' => 'weekend', 'label' => 'Weekend', 'detail' => null],
                default => ['tone' => 'work', 'label' => 'Working day', 'detail' => null],
            },
            'leaveCredits' => [
                ['label' => 'Vacation leave', 'balance' => (float) $user->vacation_balance, 'used' => $daysUsed(['Vacation Leave', 'Mandatory/Forced Leave', 'Mandatory Leave'])],
                ['label' => 'Sick leave', 'balance' => (float) $user->sick_balance, 'used' => $daysUsed(['Sick Leave'])],
            ],
            'pendingCount' => $pendingApplications->count(),
            'pendingDays' => (float) $pendingApplications->sum('working_days'),
            'monthlyLeaveUsage' => $monthlyLeaveUsage,
            'chartMax' => max(4, (int) ceil($monthlyLeaveUsage->max('total') / 2) * 2),
            'leaveAllowances' => collect(LeaveRequest::YEARLY_ALLOWANCES)
                ->map(fn (int $allowedDays, string $allowanceType): array => [
                    'label' => $allowanceType,
                    'used' => $allowanceDaysUsed($allowanceType),
                    'allowed' => $allowedDays,
                    'detail' => $allowanceDetails[$allowanceType],
                ])
                ->values()
                ->all(),
            'mandatoryLeaveDaysLeft' => max(0, LeaveRequest::YEARLY_ALLOWANCES['Mandatory/Forced Leave'] - $mandatoryDaysUsed),
            'upcomingLeaves' => $upcomingLeaves->take(3),
            'upcomingHolidays' => $holidays->filter(fn (Holiday $holiday): bool => $holiday->date->greaterThanOrEqualTo($today))->take(3)->values(),
            'weekDays' => collect(CarbonPeriod::create($weekStart, $weekEnd))
                ->map(fn (CarbonInterface $date): array => ['date' => Carbon::instance($date), 'holiday' => $nonWorkingHoliday($date->toDateString())])
                ->all(),
            'weekIsNext' => $weekIsNext,
            'teamAway' => $teamAway,
            'teamAwayToday' => $teamAway->filter(fn (array $away): bool => isset($away['leave_types_by_date'][$todayKey]))->count(),
            'recentActivities' => EmployeeLocationRecord::query()
                ->where('user_id', $user->id)
                ->latest('recorded_at')
                ->limit(3)
                ->get(),
            'activitiesLoggedToday' => EmployeeLocationRecord::query()
                ->where('user_id', $user->id)
                ->whereDate('recorded_at', $today)
                ->count(),
        ];
    }

    /**
     * Count the working days of the employee's pending and approved applications that fall in the year
     * and count against the given yearly allowance.
     */
    private function yearlyAllowanceDaysFiled(User $employee, string $allowanceType, int $year): int
    {
        $yearStart = Carbon::create($year)->startOfYear();
        $yearEnd = $yearStart->copy()->endOfYear();

        $applications = LeaveRequest::where('user_id', $employee->id)
            ->whereIn('status', ['Pending', 'Approved'])
            ->whereDate('date_from', '<=', $yearEnd)
            ->whereDate('date_to', '>=', $yearStart)
            ->get()
            ->filter(fn (LeaveRequest $application): bool => $application->yearlyAllowanceType() === $allowanceType);
        $holidaysByDate = Holiday::whereDate('date', '>=', $yearStart)
            ->whereDate('date', '<=', $yearEnd)
            ->get()
            ->keyBy(fn (Holiday $holiday): string => $holiday->date->toDateString());

        return count($this->leaveWorkingDays($applications, $yearStart, $yearEnd, $holidaysByDate));
    }

    /**
     * List each working day (no weekends or non-working holidays) that the leave applications cover inside the range.
     *
     * @param  Collection<int, LeaveRequest>  $leaves
     * @param  Collection<string, Holiday>  $holidaysByDate
     * @return list<array{date: string, leave: LeaveRequest}>
     */
    private function leaveWorkingDays(Collection $leaves, Carbon $rangeStart, Carbon $rangeEnd, Collection $holidaysByDate): array
    {
        $leaveDays = [];
        $firstDateKey = $rangeStart->toDateString();
        $lastDateKey = $rangeEnd->toDateString();

        foreach ($leaves as $leave) {
            foreach ($leave->coveredDates() as $dateKey) {
                if ($dateKey < $firstDateKey || $dateKey > $lastDateKey) {
                    continue;
                }

                $holiday = $holidaysByDate->get($dateKey);
                if (Carbon::parse($dateKey)->isWeekend() || ($holiday && $holiday->holiday_type !== 'Special Working Day')) {
                    continue;
                }

                $leaveDays[] = ['date' => $dateKey, 'leave' => $leave];
            }
        }

        return $leaveDays;
    }
}
