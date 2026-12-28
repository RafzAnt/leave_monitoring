<?php

namespace Tests\Feature;

use App\Models\EmployeeLocationRecord;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EmployeeDashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_credit_tiles_show_balances_and_count_only_this_years_approved_leave_days_as_used(): void
    {
        $this->travelTo('2026-12-15 09:00:00');
        $employee = $this->createEmployee(['vacation_balance' => 11.5, 'sick_balance' => 7.25]);
        $this->createLeave($employee, ['2026-12-01', '2026-12-02']);
        $this->createLeave($employee, ['2026-11-02'], ['leave_type' => 'Mandatory/Forced Leave']);
        $this->createLeave($employee, ['2025-12-29', '2025-12-30'], ['leave_type' => 'Sick Leave']);
        $this->createLeave($employee, ['2026-12-21'], ['status' => 'Pending']);
        $this->createLeave($employee, ['2026-12-03'], ['leave_type' => 'Sick Leave', 'status' => 'Rejected']);

        $response = $this->actingAs($employee)->get(route('employee.page', ['page' => 'dashboard']));

        $response->assertOk()
            ->assertSeeTextInOrder([
                'Vacation leave', '11.5 days available', '3 days used in 2026',
                'Sick leave', '7.25 days available', '0 days used in 2026',
                'Pending requests', '1 awaiting review', '1 day requested in total',
            ])
            ->assertDontSeeText('Special privilege leave');
    }

    public function test_monthly_chart_counts_working_days_and_splits_taken_from_scheduled_days(): void
    {
        $this->travelTo('2026-12-15 09:00:00');
        $employee = $this->createEmployee();
        Holiday::create(['name' => 'Feast of the Immaculate Conception', 'date' => '2026-12-08', 'holiday_type' => 'Special Non-Working Day']);
        $this->createLeave($employee, ['2026-12-07', '2026-12-09'], ['leave_dates' => null]);
        $this->createLeave($employee, ['2026-12-15'], ['leave_type' => 'Sick Leave']);
        $this->createLeave($employee, ['2026-12-17'], ['leave_type' => 'Sick Leave']);
        $this->createLeave($employee, ['2026-11-06', '2026-11-09'], ['leave_dates' => null]);

        $response = $this->actingAs($employee)->get(route('employee.page', ['page' => 'dashboard']));

        $response->assertOk()
            ->assertSee('aria-label="January: 0 days, 0 taken, 0 scheduled"', false)
            ->assertSee('aria-label="November: 2 days, 2 taken, 0 scheduled"', false)
            ->assertSee('aria-label="December: 4 days, 3 taken, 1 scheduled"', false)
            ->assertSeeText('6 days this year');
    }

    public function test_yearly_allowance_panel_counts_approved_days_against_each_yearly_leave_limit(): void
    {
        $this->travelTo('2026-12-15 09:00:00');
        $employee = $this->createEmployee();
        $this->createLeave($employee, ['2026-11-02'], ['leave_type' => 'Special Privilege Leave']);
        $this->createLeave($employee, ['2026-11-03'], ['leave_type' => 'Special Privilege Leave', 'status' => 'Pending']);
        $this->createLeave($employee, ['2026-11-04', '2026-11-05'], ['leave_type' => 'Wellness Leave']);
        $this->createLeave($employee, ['2026-11-09', '2026-11-10', '2026-11-11'], ['leave_type' => 'Solo Parent Leave']);
        $this->createLeave($employee, ['2025-11-03'], ['leave_type' => 'Solo Parent Leave']);

        $response = $this->actingAs($employee)->get(route('employee.page', ['page' => 'dashboard']));

        $response->assertOk();
        $allowanceSection = strip_tags($this->dashboardSection($response, 'dash-allowance-title'));
        $this->assertSame(
            ['Mandatory/Forced Leave 0 of 5 days', 'Special Privilege Leave 1 of 3 days', 'Wellness Leave 2 of 5 days', 'Solo Parent Leave 3 of 7 days'],
            $this->allowanceMeterTexts($allowanceSection),
        );
    }

    public function test_mandatory_leave_reminder_shows_the_days_still_required_this_year(): void
    {
        $this->travelTo('2026-12-15 09:00:00');
        $employee = $this->createEmployee();
        $this->createLeave($employee, ['2026-11-02', '2026-11-03'], ['leave_type' => 'Mandatory/Forced Leave']);

        $response = $this->actingAs($employee)->get(route('employee.page', ['page' => 'dashboard']));

        $response->assertOk()
            ->assertSeeTextInOrder(['2 of 5 days', '3 Mandatory Leave days still to take', 'Schedule them before December 31, 2026.'])
            ->assertDontSee('Mandatory Leave complete');
    }

    public function test_mandatory_leave_reminder_confirms_the_requirement_once_five_days_are_approved(): void
    {
        $this->travelTo('2026-12-15 09:00:00');
        $employee = $this->createEmployee();
        $this->createLeave($employee, ['2026-11-02', '2026-11-03', '2026-11-04', '2026-11-05', '2026-11-06'], ['leave_type' => 'Mandatory/Forced Leave']);

        $response = $this->actingAs($employee)->get(route('employee.page', ['page' => 'dashboard']));

        $response->assertOk()
            ->assertSeeText('Mandatory Leave complete for 2026')
            ->assertDontSee('still to take');
    }

    public function test_coming_up_lists_future_pending_and_approved_leave_and_the_next_three_holidays(): void
    {
        $this->travelTo('2026-12-15 09:00:00');
        $employee = $this->createEmployee();
        $this->createLeave($employee, ['2027-01-05'], ['leave_type' => 'Sick Leave', 'status' => 'Pending']);
        $this->createLeave($employee, ['2026-12-22', '2026-12-23']);
        $this->createLeave($employee, ['2026-12-28'], ['status' => 'Rejected']);
        $this->createLeave($employee, ['2026-12-01']);
        foreach ([
            '2026-12-08' => 'Past Feast Day',
            '2026-12-25' => 'Christmas Day',
            '2026-12-30' => 'Rizal Day',
            '2026-12-31' => 'Last Day of the Year',
            '2027-01-01' => 'New Year Holiday',
        ] as $date => $name) {
            Holiday::create(['name' => $name, 'date' => $date, 'holiday_type' => 'Regular Holiday']);
        }

        $response = $this->actingAs($employee)->get(route('employee.page', ['page' => 'dashboard']));

        $response->assertOk()->assertSeeInOrder([
            'id="dash-upcoming-title"',
            'Vacation Leave', 'In 7 days', 'Dec 22–23, 2026', 'Approved',
            'Sick Leave', 'In 21 days', 'Jan 5, 2027', 'Pending',
            'Christmas Day', 'In 10 days',
            'Rizal Day',
            'Last Day of the Year',
        ], false);
        $upcomingSection = $this->dashboardSection($response, 'dash-upcoming-title');
        $this->assertStringNotContainsString('Rejected', $upcomingSection);
        $this->assertStringNotContainsString('Dec 1, 2026', $upcomingSection);
        $this->assertStringNotContainsString('Past Feast Day', $upcomingSection);
        $this->assertStringNotContainsString('New Year Holiday', $upcomingSection);
    }

    #[DataProvider('todayStatusCases')]
    public function test_today_status_reflects_approved_leave_holidays_weekends_and_working_days(
        string $now,
        ?string $leaveStatusToday,
        ?string $holidayToday,
        string $tone,
        string $label,
        ?string $detail,
    ): void {
        $this->travelTo($now);
        $employee = $this->createEmployee();
        if ($leaveStatusToday !== null) {
            $this->createLeave($employee, [today()->toDateString()], ['status' => $leaveStatusToday]);
        }
        if ($holidayToday !== null) {
            Holiday::create(['name' => $holidayToday, 'date' => today(), 'holiday_type' => 'Regular Holiday']);
        }

        $response = $this->actingAs($employee)->get(route('employee.page', ['page' => 'dashboard']));

        $response->assertOk()->assertSeeInOrder(array_filter([
            '<p class="dash-today is-'.$tone.'">',
            '<strong>'.$label.'</strong>',
            $detail,
        ]), false);
    }

    /**
     * @return array<string, array{string, ?string, ?string, string, string, ?string}>
     */
    public static function todayStatusCases(): array
    {
        return [
            'approved leave today' => ['2026-12-15 08:00:00', 'Approved', null, 'leave', 'On leave today', 'Vacation Leave'],
            'pending leave today is still a working day' => ['2026-12-15 08:00:00', 'Pending', null, 'work', 'Working day', null],
            'holiday' => ['2026-12-25 08:00:00', null, 'Christmas Day', 'holiday', 'Holiday today', 'Christmas Day'],
            'weekend' => ['2026-12-19 08:00:00', null, null, 'weekend', 'Weekend', null],
            'working day' => ['2026-12-16 08:00:00', null, null, 'work', 'Working day', null],
        ];
    }

    #[DataProvider('greetingCases')]
    public function test_greeting_uses_the_time_of_day_and_the_employees_first_name(string $now, string $greeting): void
    {
        $this->travelTo($now);
        $employee = $this->createEmployee(['name' => 'Juan Santos Dela Cruz']);

        $response = $this->actingAs($employee)->get(route('employee.page', ['page' => 'dashboard']));

        $response->assertOk()->assertSeeText($greeting.', Juan');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function greetingCases(): array
    {
        return [
            'before noon' => ['2026-12-15 11:59:00', 'Good morning'],
            'from noon' => ['2026-12-15 12:00:00', 'Good afternoon'],
            'from six in the evening' => ['2026-12-15 18:00:00', 'Good evening'],
        ];
    }

    public function test_out_of_office_lists_approved_leave_this_week_with_the_employee_first(): void
    {
        $this->travelTo('2026-12-15 09:00:00');
        $employee = $this->createEmployee(['name' => 'Zed Santos']);
        $this->createLeave($employee, ['2026-12-18']);
        $this->createLeave($this->createEmployee(['name' => 'Ana Reyes']), ['2026-12-15', '2026-12-16']);
        $this->createLeave($this->createEmployee(['name' => 'Ben Pending']), ['2026-12-16'], ['status' => 'Pending']);
        $this->createLeave($this->createEmployee(['name' => 'Carla Nextweek']), ['2026-12-22']);

        $response = $this->actingAs($employee)->get(route('employee.page', ['page' => 'dashboard']));

        $response->assertOk()->assertSeeText('Out of office this week');
        $teamSection = $this->dashboardSection($response, 'dash-team-title');
        $this->assertStringContainsString('1 out today', $teamSection);
        $this->assertStringContainsString('<span class="sr-only">Vacation Leave</span>', $teamSection);
        $this->assertLessThan(strpos($teamSection, 'Ana Reyes'), strpos($teamSection, 'Zed Santos'));
        $this->assertStringContainsString('<em class="dash-you">You</em>', $teamSection);
        $this->assertStringNotContainsString('Ben Pending', $teamSection);
        $this->assertStringNotContainsString('Carla Nextweek', $teamSection);
    }

    public function test_out_of_office_shows_next_week_on_weekends(): void
    {
        $this->travelTo('2026-12-19 10:00:00');
        $employee = $this->createEmployee();
        $this->createLeave($this->createEmployee(['name' => 'Ana Reyes']), ['2026-12-21']);
        $this->createLeave($this->createEmployee(['name' => 'Ben Lastweek']), ['2026-12-18']);

        $response = $this->actingAs($employee)->get(route('employee.page', ['page' => 'dashboard']));

        $response->assertOk()->assertSeeText('Out of office next week');
        $teamSection = $this->dashboardSection($response, 'dash-team-title');
        $this->assertStringContainsString('Dec 21 – Dec 25, 2026', $teamSection);
        $this->assertStringContainsString('Ana Reyes', $teamSection);
        $this->assertStringNotContainsString('Ben Lastweek', $teamSection);
        $this->assertStringNotContainsString('out today', $teamSection);
    }

    public function test_out_of_office_escapes_colleague_names(): void
    {
        $this->travelTo('2026-12-15 09:00:00');
        $employee = $this->createEmployee();
        $this->createLeave($this->createEmployee(['name' => '<script>alert(1)</script> Reyes']), ['2026-12-15']);

        $response = $this->actingAs($employee)->get(route('employee.page', ['page' => 'dashboard']));

        $response->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt; Reyes', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_activity_panel_counts_todays_entries_and_lists_only_the_employees_latest_three(): void
    {
        $this->travelTo('2026-12-15 15:00:00');
        $employee = $this->createEmployee();
        $this->createLocationRecord($employee, ['recorded_at' => '2026-12-15 09:00:00', 'activity_title' => 'Morning inspection']);
        $this->createLocationRecord($employee, ['recorded_at' => '2026-12-15 13:00:00', 'activity_title' => 'Afternoon meeting']);
        $this->createLocationRecord($employee, ['recorded_at' => '2026-12-14 10:00:00', 'activity_title' => 'Inventory count']);
        $this->createLocationRecord($employee, ['recorded_at' => '2026-12-10 10:00:00', 'activity_title' => 'Older task']);
        $this->createLocationRecord($this->createEmployee(), ['recorded_at' => '2026-12-15 10:00:00', 'activity_title' => 'Colleague task']);

        $response = $this->actingAs($employee)->get(route('employee.page', ['page' => 'dashboard']));

        $response->assertOk()->assertSeeInOrder([
            'id="dash-activity-title"',
            '2 activities logged today',
            'Afternoon meeting', '1:00 PM',
            'Morning inspection', '9:00 AM',
            'Inventory count', 'Dec 14',
        ], false);
        $activitySection = $this->dashboardSection($response, 'dash-activity-title');
        $this->assertStringNotContainsString('Older task', $activitySection);
        $this->assertStringNotContainsString('Colleague task', $activitySection);
    }

    public function test_new_employee_sees_empty_states_and_prompts_to_apply_and_log_activity(): void
    {
        $this->travelTo('2026-12-15 09:00:00');
        $employee = $this->createEmployee();

        $response = $this->actingAs($employee)->get(route('employee.page', ['page' => 'dashboard']));

        $response->assertOk()->assertSeeTextInOrder([
            '0 awaiting review',
            'Nothing is waiting for a decision',
            '0 days this year',
            '5 Mandatory Leave days still to take',
            'You have not filed any leave applications yet.',
            'No upcoming leave scheduled.',
            'No upcoming holidays have been added.',
            'No one has approved leave this week.',
            'No activity logged today',
            'You have not logged any activities yet.',
        ]);
    }

    /**
     * Read each allowance meter as "Label used of allowed days" from the yearly allowance panel text.
     *
     * @return list<string>
     */
    private function allowanceMeterTexts(string $allowanceSection): array
    {
        preg_match_all('/([A-Z][A-Za-z\/ ]+ Leave)\s+(\d+) of (\d+) days/', $allowanceSection, $matches, PREG_SET_ORDER);

        return array_map(fn (array $match): string => "{$match[1]} {$match[2]} of {$match[3]} days", $matches);
    }

    /**
     * Cut the dashboard section that starts at the given heading id, up to the end of that section.
     */
    private function dashboardSection(TestResponse $response, string $headingId): string
    {
        $content = (string) $response->getContent();
        $sectionStart = strpos($content, 'id="'.$headingId.'"');
        $this->assertNotFalse($sectionStart, "The dashboard has no section headed #{$headingId}.");

        return substr($content, $sectionStart, strpos($content, '</section>', $sectionStart) - $sectionStart);
    }

    private function createEmployee(array $attributes = []): User
    {
        return User::factory()->create([
            'role' => 'employee',
            'employee_id' => fake()->unique()->bothify('DTI-####'),
            'active' => true,
            ...$attributes,
        ]);
    }

    /**
     * Create an approved Vacation Leave on the given days. Pass 'leave_dates' => null to store
     * it the older way, as every day from the first to the last date.
     *
     * @param  list<string>  $leaveDates
     */
    private function createLeave(User $employee, array $leaveDates, array $attributes = []): LeaveRequest
    {
        return LeaveRequest::create([
            'user_id' => $employee->id,
            'leave_type' => 'Vacation Leave',
            'date_from' => min($leaveDates),
            'date_to' => max($leaveDates),
            'leave_dates' => $leaveDates,
            'working_days' => count($leaveDates),
            'status' => 'Approved',
            ...$attributes,
        ]);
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
}
