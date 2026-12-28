<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LeaveApplicationPrintFormTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_printed_form_copies_the_cs_form_no_6_layout_with_the_application_filled_in(): void
    {
        config()->set('leave_form.signatories', [
            'leave_credits_certifier' => 'CERTIFYING OFFICER NAME',
            'recommending_officer' => '',
            'approving_official' => 'APPROVING OFFICIAL NAME',
        ]);
        $this->travelTo('2026-11-16 09:00:00');
        $employee = $this->createEmployee([
            'name' => 'Jerome John Jumawan Gabin',
            'office' => 'DTI Bohol Provincial Office',
            'position' => 'Chief Trade-Industry Development Specialist',
        ]);
        $application = LeaveRequest::create([
            'user_id' => $employee->id,
            'leave_type' => 'Sick Leave',
            'leave_detail' => 'In hospital (specify illness)',
            'leave_detail_specification' => 'Dengue fever',
            'date_from' => '2026-12-11',
            'date_to' => '2026-12-14',
            'working_days' => 2,
            'reason' => 'Hospital confinement',
            'status' => 'Pending',
        ]);

        $this->actingAs($employee)
            ->get(route('employee.page', ['page' => 'applications']))
            ->assertOk()
            ->assertSee('css/leave-form.css', false)
            ->assertSee('images/leave-form/dti-bagong-pilipinas-logo.png', false)
            ->assertSee('images/leave-form/cs-form-6-instructions.svg', false)
            ->assertSeeInOrder([
                'id="leave-form-'.$application->id.'"',
                'Civil Service Form No. 6',
                'Revised 2020',
                'DEPARTMENT OF TRADE AND INDUSTRY',
                'Stamp of Date of Receipt',
                'APPLICATION FOR LEAVE',
                '6.  DETAILS OF APPLICATION',
                '7.  DETAILS OF ACTION ON APPLICATION',
                '(Authorized Official)',
            ], false)
            ->assertSee('csf6-checkbox is-checked" data-form-option="Sick Leave"', false)
            ->assertSee('csf6-checkbox is-checked" data-form-option="In hospital (specify illness)"', false)
            ->assertSee('csf6-checkbox" data-form-option="Vacation Leave"', false)
            ->assertSee('>DTI Bohol Provincial Office</div>', false)
            ->assertSeeInOrder(['>GABIN</div>', '>JEROME JOHN</div>', '>JUMAWAN</div>'], false)
            ->assertSee('>November 16, 2026</div>', false)
            ->assertSee('>Chief Trade-Industry Development Specialist</div>', false)
            ->assertSee('>Dengue fever</div>', false)
            ->assertSee('>Two (2) Days</div>', false)
            ->assertSee('>December 11-14, 2026</div>', false)
            ->assertSee('>CERTIFYING OFFICER NAME</div>', false)
            ->assertSee('>APPROVING OFFICIAL NAME</div>', false);
    }

    public function test_leave_types_missing_from_the_cs_form_are_written_under_others(): void
    {
        $this->fakeLeaveFormPdfBrowser();
        $employee = $this->createEmployee();
        $application = LeaveRequest::create([
            'user_id' => $employee->id,
            'leave_type' => 'Wellness Leave',
            'date_from' => '2026-12-11',
            'date_to' => '2026-12-11',
            'working_days' => 1,
            'reason' => 'Rest day',
            'status' => 'Approved',
        ]);

        $this->actingAs($employee)
            ->get(route('employee.applications.download', $application))
            ->assertOk();

        $form = $this->latestLeaveFormPdfHtml()
            ->assertSee('>Wellness Leave</div>', false)
            ->assertSee('>One (1) Day</div>', false)
            ->assertSee('>December 11, 2026</div>', false);
        $this->assertStringNotContainsString('csf6-checkbox is-checked', $form->getContent());
    }

    public function test_pending_form_certifies_the_employees_current_leave_credits_as_of_today(): void
    {
        $this->travelTo('2026-12-14 08:00:00');
        $employee = $this->createEmployee(['vacation_balance' => 10.5, 'sick_balance' => 7]);
        LeaveRequest::create([
            'user_id' => $employee->id,
            'leave_type' => 'Vacation Leave',
            'leave_detail' => 'Within the Philippines',
            'date_from' => '2026-12-21',
            'date_to' => '2026-12-22',
            'working_days' => 2,
            'status' => 'Pending',
        ]);
        $this->travelTo('2026-12-15 10:00:00');

        $this->actingAs($employee)
            ->get(route('employee.page', ['page' => 'applications']))
            ->assertOk()
            ->assertSee('>December 15, 2026</div>', false)
            ->assertSeeInOrder([
                'data-leave-credit="vacation-earned">10.50</td>',
                'data-leave-credit="sick-earned">7.00</td>',
                'data-leave-credit="vacation-less">2.00</td>',
                'data-leave-credit="sick-less">0.00</td>',
                'data-leave-credit="vacation-balance">8.50</td>',
                'data-leave-credit="sick-balance">7.00</td>',
            ], false);
    }

    public function test_reviewed_form_keeps_the_leave_credits_recorded_when_the_application_was_decided(): void
    {
        $this->travelTo('2026-12-07 08:00:00');
        $employee = $this->createEmployee(['vacation_balance' => 12, 'sick_balance' => 9.25]);
        $admin = User::factory()->create(['role' => 'admin', 'active' => true]);
        $application = LeaveRequest::create([
            'user_id' => $employee->id,
            'leave_type' => 'Sick Leave',
            'leave_detail' => 'Out patient (specify illness)',
            'leave_detail_specification' => 'Flu',
            'date_from' => '2026-12-08',
            'date_to' => '2026-12-09',
            'working_days' => 2,
            'status' => 'Pending',
        ]);
        $this->travelTo('2026-12-10 14:00:00');

        $this->actingAs($admin)
            ->patch(route('admin.applications.decide', $application), ['decision' => 'Approved'])
            ->assertSessionHas('success');

        $this->travelTo('2026-12-15 10:00:00');
        $employee->refresh()->update(['vacation_balance' => 13.25, 'sick_balance' => 8.5]);

        $this->assertDatabaseHas('leave_requests', [
            'id' => $application->id,
            'vacation_credits_earned' => 12,
            'sick_credits_earned' => 9.25,
        ]);
        $this->fakeLeaveFormPdfBrowser();
        $this->actingAs($employee)
            ->get(route('employee.applications.download', $application))
            ->assertOk();
        $this->latestLeaveFormPdfHtml()
            ->assertSee('>December 10, 2026</div>', false)
            ->assertSeeInOrder([
                'data-leave-credit="vacation-earned">12.00</td>',
                'data-leave-credit="sick-earned">9.25</td>',
                'data-leave-credit="vacation-less">0.00</td>',
                'data-leave-credit="sick-less">2.00</td>',
                'data-leave-credit="vacation-balance">12.00</td>',
                'data-leave-credit="sick-balance">7.25</td>',
            ], false);
    }

    /**
     * @param  array{last: string, first: string, middle: string}  $expectedNameParts
     */
    #[DataProvider('employeeNames')]
    public function test_employee_names_are_split_into_the_last_first_and_middle_name_columns(string $name, array $expectedNameParts): void
    {
        $this->assertSame($expectedNameParts, (new User(['name' => $name]))->leaveFormNameParts());
    }

    /**
     * @return array<string, array{string, array{last: string, first: string, middle: string}}>
     */
    public static function employeeNames(): array
    {
        return [
            'two given names' => ['Jerome John Jumawan Gabin', ['last' => 'Gabin', 'first' => 'Jerome John', 'middle' => 'Jumawan']],
            'one given name' => ['Miguel Cuba Abuyabor', ['last' => 'Abuyabor', 'first' => 'Miguel', 'middle' => 'Cuba']],
            'middle name with particle' => ['Mary Lou Dela Peña Torreon', ['last' => 'Torreon', 'first' => 'Mary Lou', 'middle' => 'Dela Peña']],
            'surname with particle' => ['Juan Dela Cruz', ['last' => 'Dela Cruz', 'first' => 'Juan', 'middle' => '']],
            'suffix stays with first name' => ['Juan Santos Cruz Jr.', ['last' => 'Cruz', 'first' => 'Juan Jr.', 'middle' => 'Santos']],
            'surname first with comma' => ['Gabin, Jerome John Jumawan', ['last' => 'Gabin', 'first' => 'Jerome John', 'middle' => 'Jumawan']],
            'single name' => ['Rafael', ['last' => '', 'first' => 'Rafael', 'middle' => '']],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    #[DataProvider('leaveDates')]
    public function test_working_days_and_inclusive_dates_are_written_like_the_excel_form(array $attributes, string $expectedDays, string $expectedDates): void
    {
        $application = new LeaveRequest($attributes);

        $this->assertSame($expectedDays, $application->workingDaysInWords());
        $this->assertSame($expectedDates, $application->inclusiveDatesLabel());
    }

    public function test_admin_applications_list_links_each_employee_name_to_their_application_form(): void
    {
        $admin = $this->createEmployee(['role' => 'admin']);
        $employee = $this->createEmployee(['name' => 'Jerome John Jumawan Gabin']);
        $application = $this->createPendingSickLeave($employee);

        $response = $this->actingAs($admin)->get(route('admin.page', ['page' => 'applications']));

        $response->assertOk()
            ->assertSee('css/leave-form.css', false)
            ->assertSee('href="'.route('admin.applications.show', $application).'"', false)
            ->assertSee('data-application-form-title="LV-'.str_pad((string) $application->id, 5, '0', STR_PAD_LEFT).' · Jerome John Jumawan Gabin · Sick Leave"', false)
            ->assertSee('data-application-form-dialog', false);
    }

    public function test_admin_can_view_a_pending_application_form_filled_with_the_employees_details_without_deciding_it(): void
    {
        $admin = $this->createEmployee(['role' => 'admin', 'position' => 'HR Administrator Position']);
        $employee = $this->createEmployee([
            'name' => 'Jerome John Jumawan Gabin',
            'position' => 'Chief Trade-Industry Development Specialist',
        ]);
        $application = $this->createPendingSickLeave($employee);

        $response = $this->actingAs($admin)->get(route('admin.applications.show', $application));

        $response->assertOk()
            ->assertSee('class="leave-print-form"', false)
            ->assertSeeInOrder(['>GABIN</div>', '>JEROME JOHN</div>', '>JUMAWAN</div>'], false)
            ->assertSee('>Chief Trade-Industry Development Specialist</div>', false)
            ->assertSee('csf6-checkbox is-checked" data-form-option="Sick Leave"', false)
            ->assertSee('>Dengue fever</div>', false)
            ->assertDontSee('HR Administrator Position')
            ->assertDontSee('name="decision"', false);

        $this->assertSame('Pending', $application->fresh()->status);
    }

    public function test_employee_cannot_open_the_admin_application_form_view(): void
    {
        $employee = $this->createEmployee();
        $application = $this->createPendingSickLeave($employee);

        $this->actingAs($employee)
            ->get(route('admin.applications.show', $application))
            ->assertForbidden();
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function leaveDates(): array
    {
        return [
            'single day' => [['date_from' => '2026-12-11', 'date_to' => '2026-12-11', 'working_days' => 1], 'One (1) Day', 'December 11, 2026'],
            'same month' => [['date_from' => '2026-12-08', 'date_to' => '2026-12-09', 'working_days' => 2], 'Two (2) Days', 'December 8-9, 2026'],
            'across months' => [['date_from' => '2026-11-30', 'date_to' => '2026-12-21', 'working_days' => 16], 'Sixteen (16) Days', 'November 30 - December 21, 2026'],
            'across years' => [['date_from' => '2026-12-28', 'date_to' => '2027-01-22', 'working_days' => 21], 'Twenty-one (21) Days', 'December 28, 2026 - January 22, 2027'],
            'picked days in one month' => [['date_from' => '2026-12-08', 'date_to' => '2026-12-14', 'leave_dates' => ['2026-12-08', '2026-12-09', '2026-12-11', '2026-12-14'], 'working_days' => 4], 'Four (4) Days', 'December 8-9, 11, 14, 2026'],
            'picked days across months' => [['date_from' => '2026-11-30', 'date_to' => '2026-12-03', 'leave_dates' => ['2026-11-30', '2026-12-01', '2026-12-03'], 'working_days' => 3], 'Three (3) Days', 'November 30 - December 1, 3, 2026'],
            'picked days across years' => [['date_from' => '2026-12-30', 'date_to' => '2027-01-04', 'leave_dates' => ['2026-12-30', '2026-12-31', '2027-01-04'], 'working_days' => 3], 'Three (3) Days', 'December 30-31, 2026; January 4, 2027'],
        ];
    }

    private function createPendingSickLeave(User $employee): LeaveRequest
    {
        return LeaveRequest::create([
            'user_id' => $employee->id,
            'leave_type' => 'Sick Leave',
            'leave_detail' => 'In hospital (specify illness)',
            'leave_detail_specification' => 'Dengue fever',
            'date_from' => '2026-12-11',
            'date_to' => '2026-12-14',
            'working_days' => 2,
            'reason' => 'Hospital confinement',
            'status' => 'Pending',
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createEmployee(array $attributes = []): User
    {
        return User::factory()->create([
            'role' => 'employee',
            'employee_id' => fake()->unique()->bothify('DTI-####'),
            'active' => true,
            ...$attributes,
        ]);
    }
}
