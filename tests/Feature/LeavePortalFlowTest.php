<?php

namespace Tests\Feature;

use App\Models\EmployeeLocationRecord;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class LeavePortalFlowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_sent_to_login_and_each_role_can_only_open_its_own_portal(): void
    {
        $this->get(route('employee.page', ['page' => 'dashboard']))
            ->assertRedirect(route('login'));

        $employee = $this->createUser('employee');
        $this->actingAs($employee)
            ->get(route('admin.page', ['page' => 'dashboard']))
            ->assertForbidden();

        $this->get(route('employee.page', ['page' => 'dashboard']))
            ->assertOk();

        $admin = $this->createUser('admin');
        $this->actingAs($admin)
            ->get(route('employee.page', ['page' => 'dashboard']))
            ->assertForbidden();
    }

    public function test_each_employee_and_admin_page_renders_for_the_correct_role(): void
    {
        $employee = $this->createUser('employee');
        foreach (['dashboard', 'apply', 'applications', 'calendar', 'balances', 'history', 'profile', 'settings'] as $page) {
            $this->actingAs($employee)
                ->get(route('employee.page', ['page' => $page]))
                ->assertOk();
        }

        $admin = $this->createUser('admin');
        foreach (['dashboard', 'employees', 'applications', 'calendar', 'balances', 'history', 'reports', 'accounts', 'settings'] as $page) {
            $this->actingAs($admin)
                ->get(route('admin.page', ['page' => $page]))
                ->assertOk();
        }

        $this->actingAs($employee)
            ->get(route('employee.page', ['page' => 'accounts']))
            ->assertNotFound();
    }

    public function test_login_checks_selected_role_and_active_account(): void
    {
        $employee = $this->createUser('employee', ['email' => 'staff@example.test']);

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $employee->email,
            'password' => 'password',
            'role' => 'admin',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->post(route('login.store'), [
            'email' => $employee->email,
            'password' => 'password',
            'role' => 'employee',
        ])->assertRedirect(route('employee.page', ['page' => 'dashboard']));

        auth()->logout();
        $employee->update(['active' => false]);

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $employee->email,
            'password' => 'password',
            'role' => 'employee',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
    }

    public function test_employee_can_sign_in_with_a_username_and_no_email_address(): void
    {
        $employee = $this->createUser('employee', [
            'username' => 'new.employee',
            'email' => null,
            'password' => 'TemporaryPassword123!',
        ]);

        $this->post(route('login.store'), [
            'username' => 'new.employee',
            'password' => 'TemporaryPassword123!',
            'role' => 'employee',
        ])->assertRedirect(route('employee.page', ['page' => 'dashboard']));

        $this->assertAuthenticatedAs($employee);
    }

    public function test_employee_application_stores_only_the_picked_dates_as_working_days(): void
    {
        $this->travelTo('2026-12-07 09:00:00');
        $employee = $this->createUser('employee');

        $this->actingAs($employee)->post(route('employee.apply'), [
            'leave_type' => 'Vacation Leave',
            'leave_detail' => 'Within the Philippines',
            'leave_dates' => ['2026-12-14', '2026-12-08', '2026-12-10', '2026-12-08'],
        ])->assertRedirect(route('employee.page', ['page' => 'applications']))
            ->assertSessionHas('success');

        $application = LeaveRequest::sole();
        $this->assertSame($employee->id, $application->user_id);
        $this->assertSame('Pending', $application->status);
        $this->assertSame(['2026-12-08', '2026-12-10', '2026-12-14'], $application->leave_dates);
        $this->assertSame('2026-12-08', $application->date_from->toDateString());
        $this->assertSame('2026-12-14', $application->date_to->toDateString());
        $this->assertSame('3.00', $application->working_days);

        $this->get(route('employee.page', ['page' => 'applications']))
            ->assertOk()
            ->assertSee('Dec 8, 10, 14, 2026');
    }

    #[DataProvider('supportedLeaveTypes')]
    public function test_employee_can_submit_each_supported_leave_type(string $leaveType): void
    {
        $this->travelTo('2026-12-07 09:00:00');
        $employee = $this->createUser('employee');
        $leaveDetails = LeaveRequest::LEAVE_DETAILS[$leaveType] ?? [];
        $leaveDetail = $leaveDetails[0] ?? null;
        $leaveDetailSpecification = in_array(
            $leaveDetail,
            LeaveRequest::LEAVE_DETAILS_REQUIRING_SPECIFICATION,
            true,
        ) ? 'Test specification' : null;

        $this->actingAs($employee)
            ->get(route('employee.page', ['page' => 'apply']))
            ->assertOk()
            ->assertSee('<option value="'.$leaveType.'"', false);

        $this->post(route('employee.apply'), [
            'leave_type' => $leaveType,
            'leave_detail' => $leaveDetail,
            'leave_detail_specification' => $leaveDetailSpecification,
            'leave_dates' => ['2026-12-08'],
        ])->assertRedirect(route('employee.page', ['page' => 'applications']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('leave_requests', [
            'user_id' => $employee->id,
            'leave_type' => $leaveType,
            'leave_detail' => $leaveDetail,
            'leave_detail_specification' => $leaveDetailSpecification,
            'working_days' => 1,
            'status' => 'Pending',
        ]);
    }

    public static function supportedLeaveTypes(): array
    {
        $leaveTypes = [];

        foreach (LeaveRequest::LEAVE_TYPES as $leaveType) {
            $leaveTypes[$leaveType] = [$leaveType];
        }

        return $leaveTypes;
    }

    public function test_employee_cannot_submit_invalid_or_overlapping_leave_dates(): void
    {
        $this->travelTo('2026-12-07 09:00:00');
        $employee = $this->createUser('employee');

        $this->actingAs($employee)->from(route('employee.page', ['page' => 'apply']))
            ->post(route('employee.apply'), [])->assertRedirect(route('employee.page', ['page' => 'apply']))
            ->assertSessionHasErrors(['leave_type', 'leave_dates' => 'Select at least one leave date.'])
            ->assertSessionDoesntHaveErrors(['reason']);

        $this->from(route('employee.page', ['page' => 'apply']))->post(route('employee.apply'), [
            'leave_type' => 'Unsupported Leave Type',
            'leave_dates' => ['2026-12-08'],
        ])->assertRedirect(route('employee.page', ['page' => 'apply']))
            ->assertSessionHasErrors('leave_type');

        LeaveRequest::create([
            'user_id' => $employee->id,
            'leave_type' => 'Vacation Leave',
            'date_from' => '2026-12-08',
            'date_to' => '2026-12-08',
            'working_days' => 1,
            'reason' => 'Existing request',
            'status' => 'Pending',
        ]);

        $this->from(route('employee.page', ['page' => 'apply']))->post(route('employee.apply'), [
            'leave_type' => 'Vacation Leave',
            'leave_detail' => 'Within the Philippines',
            'leave_dates' => ['2026-12-08', '2026-12-10'],
        ])->assertRedirect(route('employee.page', ['page' => 'apply']))
            ->assertSessionHasErrors(['leave_dates' => 'These dates overlap an existing pending or approved application.']);

        $this->assertDatabaseCount('leave_requests', 1);
    }

    public function test_employee_cannot_pick_past_or_weekend_leave_dates(): void
    {
        $this->travelTo('2026-12-07 09:00:00');
        $this->actingAs($this->createUser('employee'));

        $this->from(route('employee.page', ['page' => 'apply']))->post(route('employee.apply'), [
            'leave_type' => 'Sick Leave',
            'leave_detail' => 'Out patient (specify illness)',
            'leave_detail_specification' => 'Flu',
            'leave_dates' => ['2026-12-04', '2026-12-08'],
        ])->assertRedirect(route('employee.page', ['page' => 'apply']))
            ->assertSessionHasErrors(['leave_dates.0' => 'Leave dates cannot be in the past.']);

        $this->from(route('employee.page', ['page' => 'apply']))->post(route('employee.apply'), [
            'leave_type' => 'Sick Leave',
            'leave_detail' => 'Out patient (specify illness)',
            'leave_detail_specification' => 'Flu',
            'leave_dates' => ['2026-12-11', '2026-12-12', '2026-12-13'],
        ])->assertRedirect(route('employee.page', ['page' => 'apply']))
            ->assertSessionHasErrors(['leave_dates' => 'Leave can only be filed on working days. Remove Dec 12 and Dec 13; weekends and holidays are not counted.']);

        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_picked_leave_dates_only_overlap_on_days_both_applications_share(): void
    {
        $this->travelTo('2026-12-07 09:00:00');
        $employee = $this->createUser('employee');
        $this->createLeave($employee, [
            'date_from' => '2026-12-08',
            'date_to' => '2026-12-10',
            'leave_dates' => ['2026-12-08', '2026-12-10'],
        ]);
        $this->actingAs($employee);

        $this->post(route('employee.apply'), [
            'leave_type' => 'Vacation Leave',
            'leave_detail' => 'Within the Philippines',
            'leave_dates' => ['2026-12-09'],
        ])->assertRedirect(route('employee.page', ['page' => 'applications']))
            ->assertSessionHasNoErrors();

        $this->from(route('employee.page', ['page' => 'apply']))->post(route('employee.apply'), [
            'leave_type' => 'Vacation Leave',
            'leave_detail' => 'Within the Philippines',
            'leave_dates' => ['2026-12-10', '2026-12-11'],
        ])->assertRedirect(route('employee.page', ['page' => 'apply']))
            ->assertSessionHasErrors(['leave_dates' => 'These dates overlap an existing pending or approved application.']);

        $this->assertSame(
            [['2026-12-08', '2026-12-10'], ['2026-12-09']],
            LeaveRequest::orderBy('id')->get()->map(fn (LeaveRequest $application): array => $application->coveredDates())->all(),
        );
    }

    public function test_other_leave_is_only_a_heading_over_wellness_leave_and_cannot_be_chosen(): void
    {
        $this->travelTo('2026-12-07 09:00:00');
        $employee = $this->createUser('employee');

        $applyPage = $this->actingAs($employee)
            ->get(route('employee.page', ['page' => 'apply']))
            ->assertOk()
            ->assertDontSee('<option value="Other Leave"', false);
        $xpath = $this->xpathFor($applyPage->getContent());
        $this->assertSame(
            ['Wellness Leave'],
            array_map(
                fn (\DOMElement $option): string => $option->getAttribute('value'),
                iterator_to_array($xpath->query('//select[@id="leave_type"]/optgroup[@label="Other Leave"]/option')),
            ),
        );

        $this->from(route('employee.page', ['page' => 'apply']))->post(route('employee.apply'), [
            'leave_type' => 'Other Leave',
            'leave_dates' => ['2026-12-08'],
        ])->assertRedirect(route('employee.page', ['page' => 'apply']))
            ->assertSessionHasErrors('leave_type');

        $this->assertDatabaseCount('leave_requests', 0);
    }

    /**
     * @return array<string, array{string, ?string, int}>
     */
    public static function leaveTypesWithYearlyLimits(): array
    {
        return [
            'mandatory/forced leave' => ['Mandatory/Forced Leave', null, 5],
            'special privilege leave' => ['Special Privilege Leave', 'Within the Philippines', 3],
            'wellness leave' => ['Wellness Leave', null, 5],
            'solo parent leave' => ['Solo Parent Leave', null, 7],
        ];
    }

    #[DataProvider('leaveTypesWithYearlyLimits')]
    public function test_employee_cannot_file_more_days_than_left_in_the_yearly_limit(string $leaveType, ?string $leaveDetail, int $allowedDays): void
    {
        $this->travelTo('2026-11-30 09:00:00');
        $employee = $this->createUser('employee');
        $weekdays = collect(CarbonPeriod::create('2026-12-01', '2026-12-31'))
            ->reject(fn (CarbonInterface $date): bool => $date->isWeekend())
            ->map(fn (CarbonInterface $date): string => $date->toDateString())
            ->values();
        $filedDates = $weekdays->take($allowedDays - 1)->all();
        $this->createLeave($employee, [
            'leave_type' => $leaveType,
            'leave_detail' => $leaveDetail,
            'date_from' => min($filedDates),
            'date_to' => max($filedDates),
            'leave_dates' => $filedDates,
            'working_days' => count($filedDates),
            'status' => 'Pending',
        ]);
        $rejectedDates = $weekdays->slice($allowedDays + 1, 2)->values()->all();
        $this->createLeave($employee, [
            'leave_type' => $leaveType,
            'leave_detail' => $leaveDetail,
            'date_from' => min($rejectedDates),
            'date_to' => max($rejectedDates),
            'leave_dates' => $rejectedDates,
            'status' => 'Rejected',
        ]);
        $application = ['leave_type' => $leaveType, 'leave_detail' => $leaveDetail];
        $this->actingAs($employee);

        $this->from(route('employee.page', ['page' => 'apply']))->post(route('employee.apply'), [
            ...$application,
            'leave_dates' => $weekdays->slice($allowedDays - 1, 2)->values()->all(),
        ])->assertRedirect(route('employee.page', ['page' => 'apply']))
            ->assertSessionHasErrors(['leave_dates' => "{$leaveType} is limited to {$allowedDays} days a year. You have 1 day left for 2026 (pending and approved applications count), but selected 2."]);

        $this->post(route('employee.apply'), [
            ...$application,
            'leave_dates' => [$weekdays[$allowedDays - 1]],
        ])->assertRedirect(route('employee.page', ['page' => 'applications']))
            ->assertSessionHasNoErrors();

        $this->assertSame(
            $allowedDays,
            (int) LeaveRequest::where('user_id', $employee->id)->where('status', 'Pending')->sum('working_days'),
        );
    }

    public function test_yearly_leave_limits_are_counted_per_leave_type_and_start_over_each_year(): void
    {
        $this->travelTo('2026-12-07 09:00:00');
        $employee = $this->createUser('employee');
        $this->createLeave($employee, [
            'leave_type' => 'Special Privilege Leave',
            'leave_detail' => 'Within the Philippines',
            'date_from' => '2026-12-08',
            'date_to' => '2026-12-10',
            'leave_dates' => ['2026-12-08', '2026-12-09', '2026-12-10'],
            'working_days' => 3,
            'status' => 'Approved',
        ]);
        $this->actingAs($employee);

        $this->post(route('employee.apply'), [
            'leave_type' => 'Wellness Leave',
            'leave_dates' => ['2026-12-11'],
        ])->assertSessionHasNoErrors();

        $this->post(route('employee.apply'), [
            'leave_type' => 'Special Privilege Leave',
            'leave_detail' => 'Within the Philippines',
            'leave_dates' => ['2027-01-04', '2027-01-05', '2027-01-06'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(3, LeaveRequest::where('user_id', $employee->id)->count());
    }

    public function test_employee_must_select_and_specify_required_leave_details(): void
    {
        $this->travelTo('2026-12-07 09:00:00');
        $employee = $this->createUser('employee');
        $this->actingAs($employee);

        $this->from(route('employee.page', ['page' => 'apply']))
            ->post(route('employee.apply'), [
                'leave_type' => 'Vacation Leave',
                'leave_dates' => ['2026-12-08'],
            ])->assertRedirect(route('employee.page', ['page' => 'apply']))
            ->assertSessionHasErrors('leave_detail');

        $this->from(route('employee.page', ['page' => 'apply']))
            ->post(route('employee.apply'), [
                'leave_type' => 'Vacation Leave',
                'leave_detail' => 'In hospital (specify illness)',
                'leave_detail_specification' => 'Test illness',
                'leave_dates' => ['2026-12-08'],
            ])->assertRedirect(route('employee.page', ['page' => 'apply']))
            ->assertSessionHasErrors('leave_detail');

        $this->from(route('employee.page', ['page' => 'apply']))
            ->post(route('employee.apply'), [
                'leave_type' => 'Vacation Leave',
                'leave_detail' => 'Abroad (specify)',
                'leave_dates' => ['2026-12-08'],
            ])->assertRedirect(route('employee.page', ['page' => 'apply']))
            ->assertSessionHasErrors('leave_detail_specification');

        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_admin_approval_deducts_the_matching_balance_and_records_review(): void
    {
        $employee = $this->createUser('employee', ['vacation_balance' => 8]);
        $admin = $this->createUser('admin');
        $leave = $this->createLeave($employee, ['working_days' => 2]);

        $this->actingAs($admin)->patch(route('admin.applications.decide', $leave), [
            'decision' => 'Approved',
            'admin_comment' => 'Approved by HR',
        ])->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['id' => $employee->id, 'vacation_balance' => 6]);
        $this->assertDatabaseHas('leave_requests', [
            'id' => $leave->id,
            'status' => 'Approved',
            'admin_comment' => 'Approved by HR',
            'decided_by' => $admin->id,
        ]);
        $this->assertNotNull($leave->fresh()->decided_at);

        $employee = $employee->fresh();
        $this->actingAs($employee)
            ->get(route('employee.page', ['page' => 'balances']))
            ->assertOk()
            ->assertSee('<h2>6 <small>days</small></h2>', false);

        $this->actingAs($admin)
            ->get(route('admin.page', ['page' => 'reports']))
            ->assertOk()
            ->assertSee($employee->name)
            ->assertSee('2</td>', false);
    }

    public function test_admin_rejection_does_not_deduct_leave_balance_and_prevents_a_second_decision(): void
    {
        $employee = $this->createUser('employee', ['sick_balance' => 9]);
        $admin = $this->createUser('admin');
        $leave = $this->createLeave($employee, ['leave_type' => 'Sick Leave', 'working_days' => 3]);

        $this->actingAs($admin)->patch(route('admin.applications.decide', $leave), [
            'decision' => 'Rejected',
            'admin_comment' => 'Please provide a medical certificate.',
        ])->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['id' => $employee->id, 'sick_balance' => 9]);
        $this->assertDatabaseHas('leave_requests', ['id' => $leave->id, 'status' => 'Rejected']);

        $this->patch(route('admin.applications.decide', $leave), ['decision' => 'Approved'])
            ->assertSessionHasErrors('decision');

        $this->assertDatabaseHas('users', ['id' => $employee->id, 'sick_balance' => 9]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function leaveTypesWithoutCredits(): array
    {
        return [
            'special privilege leave' => ['Special Privilege Leave'],
            'maternity leave' => ['Maternity Leave'],
        ];
    }

    #[DataProvider('leaveTypesWithoutCredits')]
    public function test_admin_approval_of_leave_type_without_credits_is_saved_without_touching_vacation_or_sick_credits(string $leaveType): void
    {
        $employee = $this->createUser('employee', ['vacation_balance' => 1, 'sick_balance' => 1]);
        $admin = $this->createUser('admin');
        $leave = $this->createLeave($employee, [
            'leave_type' => $leaveType,
            'working_days' => 5,
        ]);

        $this->actingAs($admin)->patch(route('admin.applications.decide', $leave), [
            'decision' => 'Approved',
        ])->assertRedirect()
            ->assertSessionHas('success', 'Application decision saved.');

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'vacation_balance' => 1,
            'sick_balance' => 1,
        ]);
        $this->assertDatabaseHas('leave_requests', [
            'id' => $leave->id,
            'status' => 'Approved',
        ]);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function leaveTypesChargedToCredits(): array
    {
        return [
            'vacation leave' => ['Vacation Leave', 'vacation_balance'],
            'mandatory/forced leave' => ['Mandatory/Forced Leave', 'vacation_balance'],
            'sick leave' => ['Sick Leave', 'sick_balance'],
        ];
    }

    #[DataProvider('leaveTypesChargedToCredits')]
    public function test_admin_cannot_approve_leave_when_balance_is_insufficient(string $leaveType, string $balanceField): void
    {
        $employee = $this->createUser('employee', ['vacation_balance' => 15, 'sick_balance' => 15, $balanceField => 1]);
        $admin = $this->createUser('admin');
        $leave = $this->createLeave($employee, [
            'leave_type' => $leaveType,
            'working_days' => 2,
        ]);

        $this->actingAs($admin)->patch(route('admin.applications.decide', $leave), [
            'decision' => 'Approved',
        ])->assertRedirect()
            ->assertSessionHas('success', 'The employee does not have enough leave credits, so the application was declined automatically.');

        $this->assertDatabaseHas('users', ['id' => $employee->id, $balanceField => 1]);
        $this->assertDatabaseHas('leave_requests', [
            'id' => $leave->id,
            'status' => 'Rejected',
            'admin_comment' => 'Automatically declined because the employee does not have enough leave credits.',
        ]);
    }

    public function test_leave_balance_pages_show_and_edit_only_vacation_and_sick_credits(): void
    {
        $admin = $this->createUser('admin');
        $employee = $this->createUser('employee', ['vacation_balance' => 15, 'sick_balance' => 15]);

        $this->actingAs($admin)->get(route('admin.page', ['page' => 'balances']))
            ->assertOk()
            ->assertSee('name="vacation_balance"', false)
            ->assertSee('name="sick_balance"', false)
            ->assertDontSee('name="special_balance"', false)
            ->assertDontSee('Special Privilege');

        $this->from(route('admin.page', ['page' => 'balances']))
            ->put(route('admin.balances.update', $employee), [
                'vacation_balance' => 12.5,
                'sick_balance' => 7,
            ])->assertRedirect(route('admin.page', ['page' => 'balances']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Leave balances updated.');

        $this->assertDatabaseHas('users', ['id' => $employee->id, 'vacation_balance' => 12.5, 'sick_balance' => 7]);

        $this->actingAs($employee->fresh())->get(route('employee.page', ['page' => 'balances']))
            ->assertOk()
            ->assertSeeInOrder(['<p>Vacation Leave</p>', '<h2>12.5 <small>days</small></h2>', '<p>Sick Leave</p>', '<h2>7 <small>days</small></h2>'], false)
            ->assertDontSee('Special Privilege');
    }

    public function test_admin_can_create_and_disable_employee_accounts_and_update_leave_balances(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)->from(route('admin.page', ['page' => 'accounts']))
            ->post(route('admin.employees.store'), [
                'name' => 'New Employee',
                'username' => 'new.employee',
                'employee_id' => 'DTI-0002',
                'office' => 'DTI Bohol Provincial Office',
                'position' => 'Analyst',
                'password' => 'TemporaryPassword123!',
            ])->assertRedirect(route('admin.page', ['page' => 'accounts']))
            ->assertSessionHas('success');

        $employee = User::where('username', 'new.employee')->firstOrFail();
        $this->assertSame('employee', $employee->role);
        $this->assertTrue($employee->active);

        $this->from(route('admin.page', ['page' => 'employees']))
            ->patch(route('admin.employees.status', $employee))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['id' => $employee->id, 'active' => false]);

        $this->from(route('admin.page', ['page' => 'balances']))
            ->put(route('admin.balances.update', $employee), [
                'vacation_balance' => 12,
                'sick_balance' => 7,
            ])->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'vacation_balance' => 12,
            'sick_balance' => 7,
        ]);
    }

    public function test_deactivated_employee_who_is_still_signed_in_is_logged_out_on_their_next_request(): void
    {
        $employee = $this->createUser('employee');

        $this->actingAs($employee)
            ->get(route('employee.page', ['page' => 'dashboard']))
            ->assertOk();

        $employee->update(['active' => false]);

        $this->get(route('employee.page', ['page' => 'dashboard']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($employee->fresh())
            ->post(route('employee.apply'), [
                'leave_type' => 'Vacation Leave',
                'leave_dates' => [now()->next(Carbon::MONDAY)->toDateString()],
            ])->assertRedirect(route('login'));
        $this->assertDatabaseMissing('leave_requests', ['user_id' => $employee->id]);
    }

    public function test_account_management_has_a_search_bar_for_the_accounts_table(): void
    {
        $admin = $this->createUser('admin');
        $this->createUser('employee', ['name' => 'Searchable Employee', 'username' => 'searchable.employee']);

        $this->actingAs($admin)
            ->get(route('admin.page', ['page' => 'accounts']))
            ->assertOk()
            ->assertSee('data-table-search="accounts-table"', false)
            ->assertSee('<table id="accounts-table">', false)
            ->assertSee('Portal Accounts <span class="muted">(2)</span>', false)
            ->assertSee('searchable.employee');
    }

    public function test_admin_can_show_the_password_they_set_when_resetting_an_account(): void
    {
        $admin = $this->createUser('admin');
        $employee = $this->createUser('employee');
        $newPassword = 'Reset-Password-2026!';
        $this->actingAs($admin)
            ->put(route('admin.accounts.password', $employee), [
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
            ])
            ->assertSessionHasNoErrors();

        $response = $this->get(route('admin.accounts.password.show', $employee));

        $response->assertOk()
            ->assertExactJson(['password' => $newPassword])
            ->assertHeader('Cache-Control', 'no-store, private');

        $storedCopy = DB::table('users')->where('id', $employee->id)->value('admin_issued_password');
        $this->assertNotSame($newPassword, $storedCopy);
        $this->assertSame($newPassword, Crypt::decryptString($storedCopy));
    }

    public function test_admin_can_show_the_initial_password_of_an_account_they_created(): void
    {
        $admin = $this->createUser('admin');
        $this->actingAs($admin)
            ->post(route('admin.employees.store'), $this->newAccountPayload(['password' => 'Initial-Password-2026!']))
            ->assertSessionHasNoErrors();
        $employee = User::where('username', 'maria.santos')->firstOrFail();

        $response = $this->get(route('admin.accounts.password.show', $employee));

        $response->assertOk()
            ->assertExactJson(['password' => 'Initial-Password-2026!']);
    }

    /**
     * @param  list<string>  $existingEmployeeIds
     */
    #[DataProvider('suggestedEmployeeIds')]
    public function test_create_account_form_fills_in_the_next_free_dti_employee_id(array $existingEmployeeIds, string $expectedEmployeeId): void
    {
        $admin = $this->createUser('admin', ['employee_id' => 'ADMIN']);
        foreach ($existingEmployeeIds as $employeeId) {
            $this->createUser('employee', ['employee_id' => $employeeId]);
        }

        $response = $this->actingAs($admin)->get(route('admin.page', ['page' => 'accounts']));

        $response->assertOk()
            ->assertSee('name="employee_id" value="'.$expectedEmployeeId.'"', false);
    }

    /**
     * @return array<string, array{list<string>, string}>
     */
    public static function suggestedEmployeeIds(): array
    {
        return [
            'no DTI IDs yet' => [['VII-BHL-147'], 'DTI-0001'],
            'after the highest DTI ID, with or without a hyphen' => [['DTI-0001', 'DTI0041', 'DTI-0007', 'VII-23-012'], 'DTI-0042'],
            'past four digits' => [['DTI-9999'], 'DTI-10000'],
        ];
    }

    public function test_admin_can_replace_the_suggested_employee_id_when_creating_an_account(): void
    {
        $admin = $this->createUser('admin');

        $response = $this->actingAs($admin)
            ->post(route('admin.employees.store'), $this->newAccountPayload(['employee_id' => 'VII-BHL-150']));

        $response->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSame('VII-BHL-150', User::where('username', 'maria.santos')->value('employee_id'));
    }

    public function test_account_creation_rejects_an_employee_id_that_another_account_uses(): void
    {
        $admin = $this->createUser('admin');
        $this->createUser('employee', ['employee_id' => 'DTI-0042']);

        $response = $this->actingAs($admin)
            ->post(route('admin.employees.store'), $this->newAccountPayload(['employee_id' => 'DTI-0042']));

        $response->assertRedirect()
            ->assertSessionHasErrors(['employee_id' => 'Employee ID DTI-0042 is already used by another account. Enter a different ID.']);
        $this->assertDatabaseMissing('users', ['username' => 'maria.santos']);
    }

    public function test_show_password_returns_nothing_for_an_account_whose_password_no_admin_has_set(): void
    {
        $admin = $this->createUser('admin');
        $employee = $this->createUser('employee');

        $response = $this->actingAs($admin)->get(route('admin.accounts.password.show', $employee));

        $response->assertOk()
            ->assertExactJson(['password' => null]);
    }

    public function test_employee_cannot_view_account_passwords(): void
    {
        $employee = $this->createUser('employee');
        $anotherEmployee = $this->createUser('employee');

        $this->actingAs($employee)
            ->get(route('admin.accounts.password.show', $anotherEmployee))
            ->assertForbidden();
    }

    public function test_account_actions_offer_show_and_reset_password_without_putting_passwords_in_the_page(): void
    {
        $admin = $this->createUser('admin');
        $employee = $this->createUser('employee');
        $this->actingAs($admin)->put(route('admin.accounts.password', $employee), [
            'password' => 'Hidden-Password-2026!',
            'password_confirmation' => 'Hidden-Password-2026!',
        ]);

        $response = $this->get(route('admin.page', ['page' => 'accounts']));

        $response->assertOk()
            ->assertSeeInOrder([
                'data-account-action',
                '<option value="show-password-dialog-'.$employee->id.'">Show password</option>',
                '<option value="reset-password-dialog-'.$employee->id.'">Reset password</option>',
            ], false)
            ->assertSee('data-password-url="'.route('admin.accounts.password.show', $employee).'"', false)
            ->assertDontSee('Hidden-Password-2026!');
    }

    public function test_leave_balances_page_has_a_search_bar_for_the_balances_table(): void
    {
        $admin = $this->createUser('admin');
        $this->createUser('employee', ['name' => 'Searchable Employee', 'employee_id' => 'DTI-7781']);
        $this->createUser('employee', ['name' => 'Another Employee']);

        $response = $this->actingAs($admin)->get(route('admin.page', ['page' => 'balances']));

        $response->assertOk()
            ->assertSee('data-table-search="balances-table"', false)
            ->assertSee('<table id="balances-table">', false)
            ->assertSee('Employee Leave Credits <span class="muted">(2)</span>', false)
            ->assertSeeInOrder(['<table id="balances-table">', 'Searchable Employee', 'DTI-7781'], false);
    }

    public function test_employee_sidebar_counts_only_their_approved_and_rejected_applications_not_yet_seen(): void
    {
        $employee = $this->createUser('employee');
        $anotherEmployee = $this->createUser('employee');
        $this->createLeave($employee, ['status' => 'Approved', 'decided_at' => '2026-12-15 09:00:00']);
        $this->createLeave($employee, ['status' => 'Rejected', 'decided_at' => '2026-12-15 10:00:00']);
        $this->createLeave($employee, ['status' => 'Pending']);
        $this->createLeave($employee, ['status' => 'Approved', 'decided_at' => '2026-12-10 09:00:00'])
            ->forceFill(['decision_seen_at' => '2026-12-11 08:00:00'])->save();
        $this->createLeave($anotherEmployee, ['status' => 'Approved', 'decided_at' => '2026-12-15 11:00:00']);

        $response = $this->actingAs($employee)->get(route('employee.page', ['page' => 'dashboard']));

        $response->assertOk()
            ->assertSeeInOrder(['My Applications', '<span class="nav-badge" aria-hidden="true">2</span>', '(2 new decisions)'], false);
    }

    public function test_opening_my_applications_marks_decisions_as_seen_and_clears_the_sidebar_count(): void
    {
        $this->travelTo('2026-12-16 10:00:00');
        $employee = $this->createUser('employee');
        $anotherEmployee = $this->createUser('employee');
        $decidedLeave = $this->createLeave($employee, ['status' => 'Approved', 'decided_at' => '2026-12-15 09:00:00']);
        $pendingLeave = $this->createLeave($employee, ['status' => 'Pending']);
        $otherEmployeesLeave = $this->createLeave($anotherEmployee, ['status' => 'Rejected', 'decided_at' => '2026-12-15 09:00:00']);

        $response = $this->actingAs($employee)->get(route('employee.page', ['page' => 'applications']));

        $response->assertOk()
            ->assertDontSee('class="nav-badge"', false);

        $this->assertSame('2026-12-16 10:00:00', $decidedLeave->fresh()->decision_seen_at?->toDateTimeString());
        $this->assertNull($pendingLeave->fresh()->decision_seen_at);
        $this->assertNull($otherEmployeesLeave->fresh()->decision_seen_at);

        $this->get(route('employee.page', ['page' => 'dashboard']))
            ->assertOk()
            ->assertDontSee('class="nav-badge"', false);
    }

    public function test_admin_decision_appears_as_a_new_notification_in_the_employees_sidebar(): void
    {
        $admin = $this->createUser('admin');
        $employee = $this->createUser('employee', ['vacation_balance' => 10]);
        $leave = $this->createLeave($employee);

        $this->actingAs($admin)
            ->patch(route('admin.applications.decide', $leave), ['decision' => 'Approved'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($employee)
            ->get(route('employee.page', ['page' => 'calendar']))
            ->assertOk()
            ->assertSee('<span class="nav-badge" aria-hidden="true">1</span>', false)
            ->assertSee('(1 new decision)');
    }

    public function test_create_account_form_reopens_only_after_its_own_validation_errors(): void
    {
        $admin = $this->createUser('admin');
        $employee = $this->createUser('employee');
        $accountsPage = route('admin.page', ['page' => 'accounts']);

        $failedPasswordReset = $this->actingAs($admin)->from($accountsPage)->followingRedirects()
            ->put(route('admin.accounts.password', $employee), [
                'password' => 'weak',
                'password_confirmation' => 'weak',
            ])->assertOk()
            ->assertSee('class="alert alert-error"', false);
        $this->assertMatchesRegularExpression('/data-account-modal\s+hidden/', $failedPasswordReset->getContent());

        $failedAccountCreation = $this->from($accountsPage)->followingRedirects()
            ->post(route('admin.employees.store'), ['account_form' => 'create', 'name' => 'New Employee'])
            ->assertOk()
            ->assertSee('class="alert alert-error"', false)
            ->assertSee('value="New Employee"', false);
        $this->assertDoesNotMatchRegularExpression('/data-account-modal\s+hidden/', $failedAccountCreation->getContent());
    }

    public function test_employee_can_only_see_and_update_their_own_leave_and_profile(): void
    {
        $employee = $this->createUser('employee');
        $anotherEmployee = $this->createUser('employee');
        $ownLeave = $this->createLeave($employee, ['status' => 'Approved']);
        $otherLeave = $this->createLeave($anotherEmployee, [
            'leave_type' => 'Sick Leave',
            'date_from' => '2026-12-15',
            'date_to' => '2026-12-15',
            'status' => 'Rejected',
        ]);

        $this->actingAs($employee)
            ->get(route('employee.page', ['page' => 'history']))
            ->assertOk()
            ->assertSee('LV-'.str_pad((string) $ownLeave->id, 5, '0', STR_PAD_LEFT))
            ->assertDontSee('LV-'.str_pad((string) $otherLeave->id, 5, '0', STR_PAD_LEFT));

        $this->put(route('employee.profile.update'), [
            'name' => 'Updated Employee Name',
            'office' => 'Updated Office',
            'position' => 'Updated Position',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $employee->id, 'name' => 'Updated Employee Name']);
    }

    public function test_employee_pages_show_leave_credits_and_days_without_rounding_or_trailing_zeros(): void
    {
        $employee = $this->createUser('employee', [
            'vacation_balance' => 16.25,
            'sick_balance' => 1,
        ]);
        $this->createLeave($employee, ['status' => 'Approved', 'working_days' => 2]);

        $this->actingAs($employee)
            ->get(route('employee.page', ['page' => 'balances']))
            ->assertOk()
            ->assertSee('<h2>16.25 <small>days</small></h2>', false)
            ->assertSee('<h2>1 <small>day</small></h2>', false)
            ->assertDontSee('16.3');

        foreach (['applications', 'history'] as $page) {
            $this->get(route('employee.page', ['page' => $page]))
                ->assertOk()
                ->assertSee('<td>2</td>', false)
                ->assertDontSee('<td>2.00</td>', false);
        }

        $this->get(route('employee.page', ['page' => 'calendar', 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('2 days')
            ->assertDontSee('2.00 days');
    }

    public function test_employee_profile_requires_office_and_position_for_the_leave_form(): void
    {
        $employee = $this->createUser('employee', [
            'username' => 'profile.owner',
            'email' => null,
            'office' => 'DTI Bohol Provincial Office',
            'position' => 'Analyst',
        ]);

        $this->actingAs($employee)
            ->get(route('employee.page', ['page' => 'profile']))
            ->assertOk()
            ->assertSee('value="profile.owner"', false);

        $this->from(route('employee.page', ['page' => 'profile']))
            ->put(route('employee.profile.update'), ['name' => 'Profile Owner', 'office' => '', 'position' => ''])
            ->assertSessionHasErrors(['office', 'position']);

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'office' => 'DTI Bohol Provincial Office',
            'position' => 'Analyst',
        ]);
    }

    public function test_employee_downloads_their_reviewed_application_form_as_a_pdf_file(): void
    {
        $this->fakeLeaveFormPdfBrowser();
        $employee = $this->createUser('employee', [
            'name' => 'Form Owner',
            'office' => 'DTI Bohol Provincial Office',
            'position' => 'Analyst',
        ]);
        $ownLeave = $this->createLeave($employee, [
            'status' => 'Approved',
            'leave_detail' => 'Abroad (specify)',
            'leave_detail_specification' => 'Singapore <script>alert("x")</script>',
        ]);
        $downloadUrl = route('employee.applications.download', $ownLeave);
        $this->actingAs($employee)
            ->get(route('employee.page', ['page' => 'applications']))
            ->assertOk()
            ->assertSee('href="'.$downloadUrl.'"', false)
            ->assertDontSee('Print / Download');

        $response = $this->get($downloadUrl);

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('LV-'.str_pad((string) $ownLeave->id, 5, '0', STR_PAD_LEFT).'-Application-for-Leave.pdf');
        $this->assertSame('%PDF-1.7 placeholder leave form', $response->getContent());

        Process::assertRan(fn (PendingProcess $process): bool => $process->command[0] === '/opt/test-browser/chrome'
            && in_array('--headless=new', $process->command, true)
            && in_array('--no-pdf-header-footer', $process->command, true));

        $form = $this->latestLeaveFormPdfHtml()
            ->assertSee('APPLICATION FOR LEAVE')
            ->assertSee('>OWNER</div>', false)
            ->assertSee('>FORM</div>', false)
            ->assertSee('csf6-checkbox is-checked" data-form-option="Abroad (specify)"', false)
            ->assertSee('Singapore &lt;script&gt;', false)
            ->assertSee('src="file://'.public_path('images/leave-form/dti-bagong-pilipinas-logo.png').'"', false)
            ->assertDontSee('src="http', false);
        $this->assertStringNotContainsString('<script>alert("x")</script>', $form->getContent());

        $this->assertSame([], File::directories(storage_path('framework/leave-form-pdf')));
    }

    public function test_employee_cannot_download_another_employees_application_form(): void
    {
        $this->fakeLeaveFormPdfBrowser();
        $employee = $this->createUser('employee');
        $otherLeave = $this->createLeave($this->createUser('employee'), ['status' => 'Approved']);

        $this->actingAs($employee)
            ->get(route('employee.applications.download', $otherLeave))
            ->assertNotFound();

        Process::assertNothingRan();
    }

    public function test_pending_application_form_can_only_be_viewed_not_downloaded(): void
    {
        $this->fakeLeaveFormPdfBrowser();
        $employee = $this->createUser('employee');
        $pendingLeave = $this->createLeave($employee);
        $rejectedLeave = $this->createLeave($employee, [
            'status' => 'Rejected',
            'date_from' => '2026-12-14',
            'date_to' => '2026-12-14',
            'working_days' => 1,
        ]);

        $this->actingAs($employee)
            ->get(route('employee.page', ['page' => 'applications']))
            ->assertOk()
            ->assertSee('data-dialog-open="leave-view-dialog-'.$pendingLeave->id.'"', false)
            ->assertSee('id="leave-view-dialog-'.$pendingLeave->id.'"', false)
            ->assertSee('id="leave-form-'.$pendingLeave->id.'"', false)
            ->assertDontSee('href="'.route('employee.applications.download', $pendingLeave).'"', false)
            ->assertSee('href="'.route('employee.applications.download', $rejectedLeave).'"', false)
            ->assertDontSee('id="leave-view-dialog-'.$rejectedLeave->id.'"', false);

        $this->get(route('employee.applications.download', $pendingLeave))
            ->assertForbidden();
        Process::assertNothingRan();
    }

    public function test_application_form_download_reports_an_error_when_the_browser_fails(): void
    {
        Exceptions::fake();
        config()->set('leave_form.pdf_browser', '/opt/test-browser/chrome');
        Process::fake(['*' => Process::result(errorOutput: 'Chrome crashed', exitCode: 1)]);
        $employee = $this->createUser('employee');
        $approvedLeave = $this->createLeave($employee, ['status' => 'Approved']);

        $response = $this->actingAs($employee)->get(route('employee.applications.download', $approvedLeave));

        $response->assertInternalServerError();
        Exceptions::assertReported(fn (RuntimeException $exception): bool => str_contains($exception->getMessage(), 'Chrome crashed'));
        $this->assertSame([], File::directories(storage_path('framework/leave-form-pdf')));
    }

    public function test_admin_can_add_and_remove_holidays_and_holidays_cannot_be_picked_as_leave_dates(): void
    {
        $this->travelTo('2026-12-07 09:00:00');
        $admin = $this->createUser('admin');
        $employee = $this->createUser('employee');

        $this->actingAs($admin)->from(route('admin.page', ['page' => 'calendar']))
            ->post(route('admin.holidays.store'), [
                'name' => 'Office holiday',
                'date' => '2026-12-08',
                'holiday_type' => 'Regular Holiday',
            ])->assertSessionHas('success');

        $holiday = Holiday::whereDate('date', '2026-12-08')->firstOrFail();

        $this->assertDatabaseHas('holidays', ['id' => $holiday->id, 'holiday_type' => 'Regular Holiday']);

        $this->actingAs($employee)->from(route('employee.page', ['page' => 'apply']))->post(route('employee.apply'), [
            'leave_type' => 'Vacation Leave',
            'leave_detail' => 'Within the Philippines',
            'leave_dates' => ['2026-12-08', '2026-12-09'],
        ])->assertRedirect(route('employee.page', ['page' => 'apply']))
            ->assertSessionHasErrors(['leave_dates' => 'Leave can only be filed on working days. Remove Dec 8; weekends and holidays are not counted.']);
        $this->assertDatabaseCount('leave_requests', 0);

        $this->post(route('employee.apply'), [
            'leave_type' => 'Vacation Leave',
            'leave_detail' => 'Within the Philippines',
            'leave_dates' => ['2026-12-09'],
        ])->assertRedirect(route('employee.page', ['page' => 'applications']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('leave_requests', [
            'user_id' => $employee->id,
            'working_days' => 1,
            'status' => 'Pending',
        ]);

        $this->actingAs($admin)->from(route('admin.page', ['page' => 'calendar']))
            ->delete(route('admin.holidays.destroy', $holiday))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('holidays', ['id' => $holiday->id]);
    }

    public function test_login_page_renders_the_website_sign_in_form(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<h1 id="site-title">Leave Monitoring</h1>', false)
            ->assertDontSee('Portal')
            ->assertSee('id="login-form"', false)
            ->assertSee('Administrator')
            ->assertSee('Employee')
            ->assertSee('name="_token"', false);
    }

    public function test_login_page_selects_administrator_by_default(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSee('<input type="radio" name="role" value="admin" checked>', false)
            ->assertSee('<input type="radio" name="role" value="employee" >', false);
    }

    public function test_failed_sign_in_keeps_the_chosen_account_type_and_username_on_the_login_page(): void
    {
        $this->createUser('employee', ['username' => 'juan.employee']);
        $this->from(route('login'))->post(route('login.store'), [
            'username' => 'juan.employee',
            'password' => 'WrongPassword123!',
            'role' => 'employee',
        ])->assertRedirect(route('login'));

        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSee('<input type="radio" name="role" value="employee" checked>', false)
            ->assertSee('<input type="radio" name="role" value="admin" >', false)
            ->assertSee('value="juan.employee"', false)
            ->assertSee('aria-invalid="true" aria-describedby="login-error"', false)
            ->assertSeeText('The username or email, password, or selected account type is incorrect.');
        $this->assertGuest();
    }

    public function test_logout_ends_the_session_and_returns_the_user_to_login(): void
    {
        $employee = $this->createUser('employee');

        $this->actingAs($employee)->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->get(route('employee.page', ['page' => 'dashboard']))
            ->assertRedirect(route('login'));
    }

    public function test_sidebar_log_out_asks_yes_or_no_before_posting_the_logout_form(): void
    {
        $employee = $this->createUser('employee');

        $this->actingAs($employee)->get(route('employee.page', ['page' => 'dashboard']))
            ->assertOk()
            ->assertSee('<button class="logout-item" type="button" aria-haspopup="dialog" data-dialog-open="logout-confirm-dialog">', false)
            ->assertDontSee('<button class="logout-item" type="submit"', false)
            ->assertSeeInOrder([
                '<dialog class="logout-confirm-dialog" id="logout-confirm-dialog"',
                '<form method="POST" action="'.route('logout').'"',
                'Are you sure you want to log out',
                'data-dialog-close>No</button>',
                'type="submit">Yes</button>',
                '</dialog>',
            ], false);
    }

    public function test_guests_and_employees_cannot_use_admin_write_endpoints(): void
    {
        $employee = $this->createUser('employee');
        $otherEmployee = $this->createUser('employee');
        $leave = $this->createLeave($otherEmployee);

        $this->post(route('admin.employees.store'), [])->assertRedirect(route('login'));

        $this->actingAs($employee)
            ->post(route('admin.employees.store'), [])->assertForbidden();

        $this->patch(route('admin.applications.decide', $leave), ['decision' => 'Approved'])
            ->assertForbidden();

        $this->assertDatabaseHas('leave_requests', ['id' => $leave->id, 'status' => 'Pending']);
    }

    public function test_admin_balance_and_employee_forms_reject_invalid_values_without_saving(): void
    {
        $admin = $this->createUser('admin');
        $employee = $this->createUser('employee', ['vacation_balance' => 15]);

        $this->actingAs($admin)->from(route('admin.page', ['page' => 'balances']))
            ->put(route('admin.balances.update', $employee), [
                'vacation_balance' => -1,
                'sick_balance' => 7,
            ])->assertRedirect(route('admin.page', ['page' => 'balances']))
            ->assertSessionHasErrors('vacation_balance');

        $this->assertDatabaseHas('users', ['id' => $employee->id, 'vacation_balance' => 15]);

        $this->from(route('admin.page', ['page' => 'accounts']))
            ->post(route('admin.employees.store'), [
                'name' => 'Invalid Account',
                'email' => 'invalid@example.test',
                'employee_id' => 'DTI-INVALID',
                'office' => 'DTI Bohol Provincial Office',
                'position' => 'Staff',
                'password' => 'short',
            ])->assertRedirect(route('admin.page', ['page' => 'accounts']))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'invalid@example.test']);
    }

    public function test_admin_cannot_change_another_admins_account_status_or_leave_balance(): void
    {
        $admin = $this->createUser('admin');
        $anotherAdmin = $this->createUser('admin');

        $this->actingAs($admin)->patch(route('admin.employees.status', $anotherAdmin))
            ->assertNotFound();

        $this->put(route('admin.balances.update', $anotherAdmin), [
            'vacation_balance' => 10,
            'sick_balance' => 10,
        ])->assertNotFound();

        $this->assertDatabaseHas('users', [
            'id' => $anotherAdmin->id,
            'role' => 'admin',
            'active' => true,
            'vacation_balance' => 15,
        ]);
    }

    public function test_special_working_day_counts_as_a_workday_and_holiday_only_dates_are_rejected(): void
    {
        $this->travelTo('2026-12-07 09:00:00');
        $employee = $this->createUser('employee');
        Holiday::create([
            'name' => 'Special working day',
            'date' => '2026-12-08',
            'holiday_type' => 'Special Working Day',
        ]);
        Holiday::create([
            'name' => 'Regular holiday',
            'date' => '2026-12-09',
            'holiday_type' => 'Regular Holiday',
        ]);

        $this->actingAs($employee)->post(route('employee.apply'), [
            'leave_type' => 'Vacation Leave',
            'leave_detail' => 'Within the Philippines',
            'leave_dates' => ['2026-12-08'],
        ])->assertRedirect(route('employee.page', ['page' => 'applications']))
            ->assertSessionHas('success');

        $this->from(route('employee.page', ['page' => 'apply']))->post(route('employee.apply'), [
            'leave_type' => 'Vacation Leave',
            'leave_detail' => 'Within the Philippines',
            'leave_dates' => ['2026-12-09'],
        ])->assertRedirect(route('employee.page', ['page' => 'apply']))
            ->assertSessionHasErrors('leave_dates');

        $this->assertDatabaseCount('leave_requests', 1);
        $this->assertDatabaseHas('leave_requests', [
            'user_id' => $employee->id,
            'date_from' => '2026-12-08 00:00:00',
            'working_days' => 1,
        ]);
    }

    public function test_rejected_leave_dates_can_be_submitted_again(): void
    {
        $this->travelTo('2026-12-07 09:00:00');
        $employee = $this->createUser('employee');
        $this->createLeave($employee, ['status' => 'Rejected']);

        $this->actingAs($employee)->post(route('employee.apply'), [
            'leave_type' => 'Vacation Leave',
            'leave_detail' => 'Within the Philippines',
            'leave_dates' => ['2026-12-08', '2026-12-09'],
        ])->assertRedirect(route('employee.page', ['page' => 'applications']))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('leave_requests', 2);
        $this->assertDatabaseHas('leave_requests', ['user_id' => $employee->id, 'status' => 'Pending']);
    }

    public function test_employee_calendar_displays_approved_leave_and_holiday_for_selected_month(): void
    {
        $this->travelTo('2026-12-07 09:00:00');
        $employee = $this->createUser('employee', ['name' => 'Calendar Employee']);
        $this->createLeave($employee, ['status' => 'Approved']);
        Holiday::create([
            'name' => 'December Office Holiday',
            'date' => '2026-12-24',
            'holiday_type' => 'Regular Holiday',
        ]);

        $this->actingAs($this->createUser('employee'))
            ->get(route('employee.page', ['page' => 'calendar', 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('Calendar Employee')
            ->assertSee('December Office Holiday')
            ->assertSee('December 2026');
    }

    public function test_employee_calendar_shows_only_their_own_location_records_on_the_right_date(): void
    {
        $employee = $this->createUser('employee', ['name' => 'Calendar Owner']);
        $otherEmployee = $this->createUser('employee', ['name' => 'Someone Else']);
        $this->createLocationRecord($employee, ['recorded_at' => '2026-10-07 09:00:00', 'location_name' => 'Provincial Office', 'activity_title' => 'Team Meeting']);
        $this->createLocationRecord($otherEmployee, ['recorded_at' => '2026-10-07 10:00:00', 'location_name' => 'Hidden Client Site']);

        $response = $this->actingAs($employee)
            ->get(route('employee.page', ['page' => 'calendar', 'month' => '2026-10']))
            ->assertOk()
            ->assertDontSee('Hidden Client Site');

        $document = new \DOMDocument;
        $document->loadHTML($response->getContent());
        $xpath = new \DOMXPath($document);
        $dayCell = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " day ") and strong[normalize-space(.) = "7"]]')->item(0);

        $this->assertNotNull($dayCell);
        $this->assertSame('Team Meeting', trim($xpath->query('.//span[contains(@class, "my-activity-record")]/strong', $dayCell)->item(0)?->textContent ?? ''));
        $this->assertSame('Provincial Office · 9:00 AM', trim($xpath->query('.//span[contains(@class, "my-activity-record")]/small', $dayCell)->item(0)?->textContent ?? ''));
        $this->assertSame(1, $xpath->query('//span[contains(@class, "my-activity-record")]')->length);
    }

    public function test_admin_leave_history_tracks_processed_applications_for_selected_month(): void
    {
        $admin = $this->createUser('admin');
        $employee = $this->createUser('employee', [
            'name' => 'History Calendar Employee',
            'employee_id' => 'DTI-HISTORY-1',
        ]);
        $approvedLeave = $this->createLeave($employee, [
            'date_from' => '2026-12-11',
            'date_to' => '2026-12-14',
            'working_days' => 1,
            'status' => 'Approved',
        ]);
        $rejectedLeave = $this->createLeave($employee, [
            'leave_type' => 'Sick Leave',
            'date_from' => '2026-12-15',
            'date_to' => '2026-12-15',
            'status' => 'Rejected',
        ]);
        $pendingLeave = $this->createLeave($employee, [
            'date_from' => '2026-12-16',
            'date_to' => '2026-12-16',
            'status' => 'Pending',
        ]);
        $nextMonthLeave = $this->createLeave($employee, [
            'date_from' => '2027-01-04',
            'date_to' => '2027-01-04',
            'status' => 'Approved',
        ]);
        Holiday::create([
            'name' => 'History Tracker Holiday',
            'date' => '2026-12-11',
            'holiday_type' => 'Regular Holiday',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.page', ['page' => 'history', 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('December 2026 Leave Tracker')
            ->assertSee('DTI-HISTORY-1')
            ->assertSee('data-status="approved"', false)
            ->assertSee('data-status="rejected"', false)
            ->assertSee('Approved Applications')
            ->assertSee('Rejected Applications')
            ->assertSee('Leave Days in View');

        $response->assertSee('LV-'.str_pad((string) $approvedLeave->id, 5, '0', STR_PAD_LEFT));
        $response->assertSee('LV-'.str_pad((string) $rejectedLeave->id, 5, '0', STR_PAD_LEFT));
        $response->assertDontSee('LV-'.str_pad((string) $pendingLeave->id, 5, '0', STR_PAD_LEFT));
        $response->assertDontSee('LV-'.str_pad((string) $nextMonthLeave->id, 5, '0', STR_PAD_LEFT));
        $response->assertSee('<h2>2</h2>', false);
    }

    public function test_admin_leave_calendar_table_shows_approved_leave_on_weekdays_but_not_weekends(): void
    {
        $admin = $this->createUser('admin');
        $employee = $this->createUser('employee', ['name' => 'Weekday Leave Employee']);
        $this->createLeave($employee, [
            'date_from' => '2026-12-11',
            'date_to' => '2026-12-14',
            'working_days' => 2,
            'status' => 'Approved',
        ]);
        $this->createLeave($employee, [
            'leave_type' => 'Sick Leave',
            'date_from' => '2026-12-16',
            'date_to' => '2026-12-16',
            'status' => 'Pending',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.page', ['page' => 'calendar', 'section' => 'leave', 'locator_year' => 2026, 'locator_month' => 12]))
            ->assertOk()
            ->assertSee('Leave Calendar')
            ->assertSee('data-locator-search', false)
            ->assertDontSee('data-locator-dialog', false);

        $document = new \DOMDocument;
        $document->loadHTML($response->getContent());
        $xpath = new \DOMXPath($document);
        $leaveCellsOn = fn (string $date) => $xpath->query(
            '//tr[@data-date-row="'.$date.'"]/td[@data-employee-column="'.$employee->id.'"]/div[contains(@class, "has-leave")]'
        );

        foreach (['2026-12-11', '2026-12-14'] as $weekday) {
            $this->assertSame(1, $leaveCellsOn($weekday)->length);
            $this->assertSame('Vacation Leave', trim($leaveCellsOn($weekday)->item(0)->getElementsByTagName('strong')->item(0)->textContent));
        }

        foreach (['2026-12-12', '2026-12-13', '2026-12-16'] as $dayWithoutApprovedLeave) {
            $this->assertSame(0, $leaveCellsOn($dayWithoutApprovedLeave)->length);
        }
    }

    public function test_admin_locator_calendar_all_months_view_shows_january_through_december(): void
    {
        $admin = $this->createUser('admin');
        $employee = $this->createUser('employee', ['name' => 'Year View Employee']);
        $this->createLocationRecord($employee, ['recorded_at' => '2026-03-10 09:00:00', 'location_name' => 'Client Office']);
        $this->createLocationRecord($this->createUser('employee'), ['recorded_at' => '2027-02-02 09:00:00']);
        Holiday::create([
            'name' => 'Year View Holiday',
            'date' => '2026-06-12',
            'holiday_type' => 'Regular Holiday',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.page', ['page' => 'calendar', 'section' => 'locator', 'month' => '2026-12', 'period' => 'all']))
            ->assertOk()
            ->assertSee('January – December 2026')
            ->assertSeeInOrder(['January 2026', 'February 2026', 'June 2026', 'December 2026'])
            ->assertSee('Year View Holiday')
            ->assertSee(e(route('admin.page', ['page' => 'calendar', 'section' => 'locator', 'month' => '2025-12', 'period' => 'all'])), false);

        $document = new \DOMDocument;
        $document->loadHTML($response->getContent());
        $xpath = new \DOMXPath($document);

        $this->assertSame(12, $xpath->query('//h4[@class="calendar-month-title"]')->length);
        $this->assertSame('All months', trim($xpath->query('//select[@id="calendar-month-select"]/option[@selected]')->item(0)?->textContent ?? ''));
        $locatorEntries = $xpath->query('//button[contains(@class, "locator-day-record")]');
        $this->assertSame(1, $locatorEntries->length);
        $this->assertSame('2026-03-10', $locatorEntries->item(0)->getAttribute('data-date'));
        $this->assertSame('Year View Employee', trim($xpath->query('./strong', $locatorEntries->item(0))->item(0)->textContent));
        $this->assertSame('Other · Client Office', trim($xpath->query('./small', $locatorEntries->item(0))->item(0)->textContent));
        $this->assertSame(0, $xpath->query('//h3[normalize-space(.) = "Location Records"]')->length);
        $this->assertSame(0, $xpath->query('//button[contains(@class, "locator-calendar-add")]')->length);
    }

    public function test_admin_locator_search_shows_only_the_selected_employee_and_add_buttons_on_working_days(): void
    {
        $admin = $this->createUser('admin');
        $selectedEmployee = $this->createUser('employee', ['name' => 'Searched Employee']);
        $otherEmployee = $this->createUser('employee', ['name' => 'Other Employee']);
        $this->createLocationRecord($selectedEmployee, ['recorded_at' => '2026-12-10 09:00:00', 'location_name' => 'Meeting Room A', 'activity_title' => 'Client Meeting']);
        $this->createLocationRecord($otherEmployee, ['recorded_at' => '2026-12-10 10:00:00', 'location_name' => 'Distant Plant Site']);

        $response = $this->actingAs($admin)
            ->get(route('admin.page', ['page' => 'calendar', 'section' => 'locator', 'month' => '2026-12', 'locator_employee_id' => $selectedEmployee->id]))
            ->assertOk()
            ->assertSee('<h1>Staff Locator</h1>', false)
            ->assertSee('data-locator-search', false)
            ->assertSee('data-locator-dialog', false)
            ->assertDontSee('Distant Plant Site');

        $document = new \DOMDocument;
        $document->loadHTML($response->getContent());
        $xpath = new \DOMXPath($document);

        $selectedRecord = $xpath->query('//button[contains(@class, "locator-day-record") and @data-date="2026-12-10"]')->item(0);
        $this->assertNotNull($selectedRecord);
        $this->assertSame('Client Meeting', trim($xpath->query('./strong', $selectedRecord)->item(0)->textContent));
        $this->assertSame('Other · Meeting Room A · 9:00 AM', trim($xpath->query('./small', $selectedRecord)->item(0)->textContent));

        $this->assertSame((string) $selectedEmployee->id, $xpath->query('//input[@data-employee-filter]')->item(0)?->getAttribute('value'));
        $this->assertSame(23, $xpath->query('//button[contains(@class, "locator-calendar-add")]')->length);
        $this->assertSame(0, $xpath->query('//button[contains(@class, "locator-calendar-add") and @data-date="2026-12-12"]')->length);
        $this->assertStringContainsString(
            'locator_employee_id='.$selectedEmployee->id,
            $xpath->query('//a[@data-calendar-all-months]')->item(0)?->getAttribute('href') ?? ''
        );
    }

    public function test_admin_calendar_defaults_to_all_months_and_shows_only_the_selected_month(): void
    {
        $this->travelTo('2026-12-11 09:00:00');
        $admin = $this->createUser('admin');

        $defaultResponse = $this->actingAs($admin)
            ->get(route('admin.page', ['page' => 'calendar', 'section' => 'locator']))
            ->assertOk()
            ->assertSee('January – December 2026')
            ->assertDontSee('Today');

        $defaultDocument = new \DOMDocument;
        $defaultDocument->loadHTML($defaultResponse->getContent());
        $defaultXpath = new \DOMXPath($defaultDocument);

        $this->assertSame(12, $defaultXpath->query('//h4[@class="calendar-month-title"]')->length);
        $this->assertSame('All', trim($defaultXpath->query('//a[@data-calendar-all-months]')->item(0)?->textContent ?? ''));

        $monthResponse = $this->actingAs($admin)
            ->get(route('admin.page', ['page' => 'calendar', 'section' => 'locator', 'month' => '2026-03']))
            ->assertOk()
            ->assertSee('March 2026')
            ->assertDontSee('January – December 2026');

        $monthDocument = new \DOMDocument;
        $monthDocument->loadHTML($monthResponse->getContent());
        $monthXpath = new \DOMXPath($monthDocument);

        $this->assertSame(0, $monthXpath->query('//h4[@class="calendar-month-title"]')->length);
        $this->assertSame('March', trim($monthXpath->query('//select[@id="calendar-month-select"]/option[@selected]')->item(0)?->textContent ?? ''));
        $this->assertSame(
            route('admin.page', ['page' => 'calendar', 'section' => 'locator', 'month' => '2026-03', 'period' => 'all']),
            $monthXpath->query('//a[@data-calendar-all-months]')->item(0)?->getAttribute('href')
        );
    }

    public function test_full_flow_admin_creates_employee_who_applies_and_approved_leave_appears_on_every_calendar(): void
    {
        $this->travelTo('2026-12-11 09:00:00');
        $this->createUser('admin', ['username' => 'flow.admin', 'password' => 'AdminPassword123!']);
        Holiday::create(['name' => 'Flow Test Holiday', 'date' => '2026-12-16', 'holiday_type' => 'Regular Holiday']);

        $this->post(route('login.store'), ['username' => 'flow.admin', 'password' => 'AdminPassword123!', 'role' => 'admin'])
            ->assertRedirect(route('admin.page', ['page' => 'dashboard']));
        $this->from(route('admin.page', ['page' => 'accounts']))
            ->post(route('admin.employees.store'), [
                'name' => 'Flow Test Employee',
                'employee_id' => 'DTI-FLOW-1',
                'username' => 'Flow.Employee',
                'password' => 'TemporaryPassword123!',
                'office' => 'DTI Bohol Provincial Office',
                'position' => 'Trade Specialist',
            ])
            ->assertRedirect(route('admin.page', ['page' => 'accounts']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
        $this->post(route('logout'))->assertRedirect(route('login'));

        $employee = User::where('username', 'flow.employee')->firstOrFail();
        $this->assertSame('employee', $employee->role);
        $this->assertEquals(15, $employee->vacation_balance);

        $this->post(route('login.store'), ['username' => 'flow.employee', 'password' => 'TemporaryPassword123!', 'role' => 'employee'])
            ->assertRedirect(route('employee.page', ['page' => 'dashboard']));
        $this->get(route('employee.page', ['page' => 'apply']))->assertOk()->assertSee('Flow Test Employee');
        $this->post(route('employee.apply'), [
            'leave_type' => 'Vacation Leave',
            'leave_detail' => 'Within the Philippines',
            'leave_dates' => ['2026-12-14', '2026-12-15', '2026-12-18'],
        ])->assertRedirect(route('employee.page', ['page' => 'applications']))->assertSessionHasNoErrors();
        $this->get(route('employee.page', ['page' => 'applications']))->assertOk()->assertSee('Vacation Leave')->assertSee('Pending')->assertSee('Dec 14–15, 18, 2026');
        $this->post(route('logout'));

        $leaveRequest = LeaveRequest::where('user_id', $employee->id)->firstOrFail();
        $this->assertSame(3, (int) $leaveRequest->working_days);

        $this->post(route('login.store'), ['username' => 'flow.admin', 'password' => 'AdminPassword123!', 'role' => 'admin']);
        $this->get(route('admin.page', ['page' => 'applications']))->assertOk()->assertSee('Flow Test Employee')->assertSee('Pending');
        $this->assertSame(0, $this->leaveTableCells($employee, '2026-12')->length, 'Pending leave must not appear on the leave calendar.');

        $this->from(route('admin.page', ['page' => 'applications']))
            ->patch(route('admin.applications.decide', $leaveRequest), ['decision' => 'Approved'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
        $this->assertSame('Approved', $leaveRequest->fresh()->status);
        $this->assertEquals(12, $employee->fresh()->vacation_balance);

        $leaveCells = $this->leaveTableCells($employee, '2026-12');
        $this->assertSame(['2026-12-14', '2026-12-15', '2026-12-18'], collect($leaveCells)->map(fn ($cell) => $cell->parentNode->parentNode->getAttribute('data-date-row'))->all());

        $defaultLeavePage = $this->get(route('admin.page', ['page' => 'calendar', 'section' => 'leave']))->assertOk();
        $defaultLeaveXpath = $this->xpathFor($defaultLeavePage->getContent());
        $this->assertSame(3, $defaultLeaveXpath->query('//td[@data-employee-column="'.$employee->id.'"]/div[contains(@class, "has-leave")]')->length);
        $searchableEmployees = json_decode($defaultLeaveXpath->query('//script[@data-locator-employees]')->item(0)->textContent, true);
        $this->assertIsArray($searchableEmployees, 'The employee search list must be valid JSON for locator.js.');
        $this->assertContains('Flow Test Employee', array_column($searchableEmployees, 'name'));

        $selectedEmployeeXpath = $this->xpathFor($this->get(route('admin.page', ['page' => 'calendar', 'section' => 'leave', 'locator_year' => 2026, 'locator_month' => 12, 'locator_employee_id' => $employee->id]))->assertOk()->getContent());
        $this->assertSame(3, $selectedEmployeeXpath->query('//span[contains(@class, "locator-calendar-entry") and contains(@class, "is-leave")]')->length);

        $locatorXpath = $this->xpathFor($this->get(route('admin.page', ['page' => 'calendar', 'section' => 'locator', 'month' => '2026-12']))->assertOk()->getContent());
        $this->assertSame(3, $locatorXpath->query('//span[contains(@class, "is-leave") and strong[normalize-space(.) = "Flow Test Employee"]]')->length);
        $this->post(route('logout'));

        $this->post(route('login.store'), ['username' => 'flow.employee', 'password' => 'TemporaryPassword123!', 'role' => 'employee']);
        $employeeCalendarXpath = $this->xpathFor($this->get(route('employee.page', ['page' => 'calendar', 'month' => '2026-12']))->assertOk()->getContent());
        $this->assertSame(3, $employeeCalendarXpath->query('//span[contains(@class, "is-leave") and strong[normalize-space(.) = "Flow Test Employee"]]')->length);
        $this->get(route('employee.page', ['page' => 'applications']))->assertOk()->assertSee('Approved');
    }

    public function test_activity_submitted_by_an_employee_is_recorded_in_philippine_time(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 01:00:00', 'UTC'));
        $employee = $this->createUser('employee');

        $this->actingAs($employee)
            ->post(route('employee.location-records.store'), [
                'location_type' => 'Office',
                'location_name' => 'DTI Bohol Provincial Office',
                'activity_type' => 'Meeting',
                'activity_title' => 'Morning huddle',
            ])
            ->assertRedirect(route('employee.page', ['page' => 'activity']));

        $this->assertSame('2026-12-11 09:00', EmployeeLocationRecord::where('user_id', $employee->id)->firstOrFail()->recorded_at->format('Y-m-d H:i'));
        $this->get(route('employee.page', ['page' => 'activity']))->assertOk()->assertSee('Dec 11, 2026 · 9:00 AM');
    }

    public function test_dti_activity_submitted_by_an_employee_shows_its_activity_type_in_the_admin_staff_locator(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 01:00:00', 'UTC'));
        $admin = $this->createUser('admin');
        $employee = $this->createUser('employee', ['name' => 'Field Monitor Employee']);

        $this->actingAs($employee)
            ->post(route('employee.location-records.store'), [
                'location_type' => 'Field Work',
                'location_name' => 'Tagbilaran City Public Market',
                'activity_type' => 'Price and Supply Monitoring',
                'activity_title' => 'BNPC price monitoring',
            ])
            ->assertRedirect(route('employee.page', ['page' => 'activity']))
            ->assertSessionHasNoErrors();

        $response = $this->actingAs($admin)
            ->get(route('admin.page', ['page' => 'calendar', 'section' => 'locator', 'month' => '2026-12']));

        $response->assertOk();
        $xpath = $this->xpathFor($response->getContent());
        $locatorEntry = $xpath->query('//button[contains(@class, "locator-day-record") and @data-date="2026-12-11"]')->item(0);
        $this->assertNotNull($locatorEntry);
        $this->assertSame('Field Monitor Employee', trim($xpath->query('./strong', $locatorEntry)->item(0)->textContent));
        $this->assertSame('Price and Supply Monitoring · Tagbilaran City Public Market', trim($xpath->query('./small', $locatorEntry)->item(0)->textContent));
    }

    public function test_employee_activity_rejects_activity_types_outside_the_dti_list(): void
    {
        $employee = $this->createUser('employee');

        $response = $this->actingAs($employee)
            ->from(route('employee.page', ['page' => 'activity']))
            ->post(route('employee.location-records.store'), [
                'location_type' => 'Office',
                'location_name' => 'DTI Bohol Provincial Office',
                'activity_type' => 'Programming',
                'activity_title' => 'Daily work',
            ]);

        $response->assertRedirect(route('employee.page', ['page' => 'activity']))
            ->assertSessionHasErrors(['activity_type' => 'The selected activity type is invalid.']);
        $this->assertDatabaseCount('employee_location_records', 0);
    }

    /** @return \DOMNodeList<\DOMElement> */
    private function leaveTableCells(User $employee, string $month): \DOMNodeList
    {
        [$year, $monthNumber] = explode('-', $month);
        $response = $this->get(route('admin.page', ['page' => 'calendar', 'section' => 'leave', 'locator_year' => (int) $year, 'locator_month' => (int) $monthNumber]))->assertOk();

        return $this->xpathFor($response->getContent())->query('//td[@data-employee-column="'.$employee->id.'"]/div[contains(@class, "has-leave")]');
    }

    private function xpathFor(string $html): \DOMXPath
    {
        $document = new \DOMDocument;
        $document->loadHTML($html);

        return new \DOMXPath($document);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function newAccountPayload(array $overrides = []): array
    {
        return [
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'username' => 'maria.santos',
            'employee_id' => 'DTI-5521',
            'office' => 'DTI Bohol Provincial Office',
            'position' => 'Trade-Industry Development Specialist',
            'password' => 'Initial-Password-2026!',
            ...$overrides,
        ];
    }

    private function createUser(string $role, array $attributes = []): User
    {
        return User::factory()->create([
            'role' => $role,
            'employee_id' => fake()->unique()->bothify('DTI-####'),
            'active' => true,
            'password' => 'password',
            ...$attributes,
        ]);
    }

    public function test_admin_locator_calendar_shows_approved_leave_in_red_and_color_codes_meetings_and_travel(): void
    {
        $admin = $this->createUser('admin');
        $employee = $this->createUser('employee', ['name' => 'Color Coded Employee']);
        $this->createLeave($employee, [
            'leave_type' => 'Sick Leave',
            'date_from' => '2026-10-09',
            'date_to' => '2026-10-12',
            'working_days' => 2,
            'status' => 'Approved',
        ]);
        $this->createLeave($employee, [
            'date_from' => '2026-10-20',
            'date_to' => '2026-10-20',
            'status' => 'Pending',
        ]);
        $this->createLocationRecord($employee, ['recorded_at' => '2026-10-05 09:00:00', 'activity_type' => 'Meeting', 'activity_title' => 'Staff meeting']);
        $this->createLocationRecord($employee, ['recorded_at' => '2026-10-06 08:00:00', 'location_type' => 'Field Work', 'activity_type' => 'Travel', 'activity_title' => 'Trip to Talibon']);
        $this->createLocationRecord($employee, ['recorded_at' => '2026-10-07 10:00:00', 'activity_type' => 'Documentation', 'activity_title' => 'Report writing']);

        $response = $this->actingAs($admin)
            ->get(route('admin.page', ['page' => 'calendar', 'section' => 'locator', 'month' => '2026-10']))
            ->assertOk()
            ->assertSee('calendar-legend', false);

        $document = new \DOMDocument;
        $document->loadHTML($response->getContent());
        $xpath = new \DOMXPath($document);
        $dayCell = fn (int $day) => $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " day ") and strong[normalize-space(.) = "'.$day.'"]]')->item(0);
        $tagsIn = fn (int $day, string $category) => $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " calendar-tag ") and contains(concat(" ", normalize-space(@class), " "), " is-'.$category.' ")]', $dayCell($day));

        foreach ([9, 12] as $leaveWorkingDay) {
            $this->assertSame(1, $tagsIn($leaveWorkingDay, 'leave')->length);
            $this->assertSame('Color Coded Employee', trim($tagsIn($leaveWorkingDay, 'leave')->item(0)->getElementsByTagName('strong')->item(0)->textContent));
            $this->assertSame('Sick Leave', trim($tagsIn($leaveWorkingDay, 'leave')->item(0)->getElementsByTagName('small')->item(0)->textContent));
        }
        foreach ([10, 11, 20] as $dayWithoutApprovedLeave) {
            $this->assertSame(0, $tagsIn($dayWithoutApprovedLeave, 'leave')->length);
        }

        $this->assertSame(1, $tagsIn(5, 'meeting')->length);
        $this->assertSame(1, $tagsIn(6, 'travel')->length);
        $this->assertSame(1, $tagsIn(7, 'other')->length);

        $selectedResponse = $this->actingAs($admin)
            ->get(route('admin.page', ['page' => 'calendar', 'section' => 'locator', 'month' => '2026-10', 'locator_employee_id' => $employee->id]))
            ->assertOk();

        $selectedDocument = new \DOMDocument;
        $selectedDocument->loadHTML($selectedResponse->getContent());
        $selectedXpath = new \DOMXPath($selectedDocument);

        $this->assertSame(0, $selectedXpath->query('//button[contains(@class, "locator-calendar-add") and @data-date="2026-10-09"]')->length);
        $this->assertSame(1, $selectedXpath->query('//button[contains(@class, "locator-calendar-add") and @data-date="2026-10-08"]')->length);
    }

    private function createLocationRecord(User $employee, array $attributes = []): EmployeeLocationRecord
    {
        return EmployeeLocationRecord::create([
            'user_id' => $employee->id,
            'recorded_at' => '2026-12-10 09:00:00',
            'location_type' => 'Office',
            'location_name' => 'Main Office',
            'activity_type' => 'Other',
            'activity_title' => 'Daily work',
            ...$attributes,
        ]);
    }

    private function createLeave(User $employee, array $attributes = []): LeaveRequest
    {
        return LeaveRequest::create([
            'user_id' => $employee->id,
            'leave_type' => 'Vacation Leave',
            'date_from' => '2026-12-08',
            'date_to' => '2026-12-09',
            'working_days' => 2,
            'reason' => 'Test leave request',
            'status' => 'Pending',
            ...$attributes,
        ]);
    }
}
