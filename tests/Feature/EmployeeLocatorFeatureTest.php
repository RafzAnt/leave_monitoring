<?php

namespace Tests\Feature;

use App\Models\EmployeeLocationRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmployeeLocatorFeatureTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_calendar_leave_tab_shows_leave_table_and_locator_tab_shows_location_calendar(): void
    {
        $admin = $this->createUser('admin');
        $this->actingAs($admin);

        $this->get(route('admin.page', ['page' => 'calendar', 'section' => 'leave']))
            ->assertOk()
            ->assertSee('Leave Calendar')
            ->assertSee('locator-table', false)
            ->assertSee('data-locator-search', false)
            ->assertDontSee('data-locator-dialog', false)
            ->assertDontSee('Holidays ·');

        $this->get(route('admin.page', ['page' => 'calendar', 'section' => 'locator']))
            ->assertOk()
            ->assertSee('<h1>Staff Locator</h1>', false)
            ->assertSee('calendar-grid', false)
            ->assertSee('data-locator-search', false)
            ->assertSee('data-locator-dialog', false)
            ->assertDontSee('holiday-name');
    }

    public function test_admin_opens_locator_inside_calendar_with_actual_employee_columns_and_leap_day(): void
    {
        $admin = $this->createUser('admin');
        $employee = $this->createUser('employee', [
            'name' => 'Rafael Cruz',
            'employee_id' => 'DTI-014',
            'office' => 'Provincial Office',
            'position' => 'Analyst',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.page', ['page' => 'calendar', 'section' => 'leave', 'locator_year' => 2024]))
            ->assertOk()
            ->assertSee('Leave Calendar')
            ->assertSee('Rafael Cruz')
            ->assertSee('DTI-014')
            ->assertSee('February 2024')
            ->assertSee('Feb 29')
            ->assertSee(route('admin.page', ['page' => 'calendar', 'section' => 'leave']), false);

        $this->assertDatabaseHas('users', ['id' => $employee->id, 'role' => 'employee']);
        $this->actingAs($admin)->get('/admin/locator')->assertNotFound();
    }

    public function test_admin_can_add_multiple_daily_location_records_and_review_them_in_the_matrix(): void
    {
        $admin = $this->createUser('admin');
        $employee = $this->createUser('employee', ['name' => 'Rafael Cruz', 'employee_id' => 'DTI-015']);
        $this->actingAs($admin);

        $this->post(route('admin.location-records.store'), $this->validRecord($employee, [
            'recorded_at' => '2026-02-10 08:00:00',
            'location_name' => 'Main Office',
            'activity_title' => 'System development',
            'latitude' => 9.8,
            'longitude' => 124.2,
        ]))->assertRedirect()->assertSessionHas('success');

        $this->post(route('admin.location-records.store'), $this->validRecord($employee, [
            'recorded_at' => '2026-02-10 10:30:00',
            'location_type' => 'Client Site',
            'location_name' => 'Client Office',
            'activity_type' => 'Price and Supply Monitoring',
            'activity_title' => 'Software installation',
        ]))->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseCount('employee_location_records', 2);
        $records = EmployeeLocationRecord::orderBy('recorded_at')->get();
        $this->put(route('admin.location-records.update', $records[0]), $this->validRecord($employee, [
            'recorded_at' => '2026-02-10 08:00:00',
            'location_name' => 'Main Office',
            'activity_title' => 'Updated development task',
        ]))->assertRedirect()->assertSessionHas('success');

        $this->get(route('admin.page', [
            'page' => 'calendar',
            'section' => 'locator',
            'month' => '2026-02',
        ]))->assertOk()
            ->assertSee('Main Office')
            ->assertSee('+1 more');

        $this->delete(route('admin.location-records.destroy', $records[1]))
            ->assertRedirect()->assertSessionHas('success');
        $this->assertSoftDeleted('employee_location_records', ['id' => $records[1]->id, 'deleted_by' => $admin->id]);
        $this->assertDatabaseCount('employee_location_records', 2);
    }

    public function test_locator_records_are_admin_only_and_invalid_coordinates_are_rejected(): void
    {
        $employee = $this->createUser('employee');
        $payload = $this->validRecord($employee, ['latitude' => 110]);

        $this->post(route('admin.location-records.store'), $payload)->assertRedirect(route('login'));

        $this->actingAs($employee)
            ->from(route('employee.page', ['page' => 'calendar']))
            ->post(route('admin.location-records.store'), $payload)
            ->assertForbidden();

        $admin = $this->createUser('admin');
        $this->actingAs($admin)
            ->from(route('admin.page', ['page' => 'calendar', 'section' => 'locator']))
            ->post(route('admin.location-records.store'), $payload)
            ->assertRedirect(route('admin.page', ['page' => 'calendar', 'section' => 'locator']))
            ->assertSessionHasErrors('latitude');

        $this->assertDatabaseCount('employee_location_records', 0);
    }

    public function test_admin_employee_forms_ignore_uploaded_profile_photos(): void
    {
        Storage::fake('public');
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->post(route('admin.employees.store'), [
                'name' => 'Photo Employee',
                'username' => 'photo.employee',
                'employee_id' => 'DTI-PHOTO',
                'office' => 'Provincial Office',
                'position' => 'Analyst',
                'password' => 'TemporaryPassword123!',
                'profile_photo' => UploadedFile::fake()->create('employee.png', 100, 'image/png'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $employee = User::where('username', 'photo.employee')->firstOrFail();

        $this->put(route('admin.employees.update', $employee), [
            'name' => 'Photo Employee',
            'employee_id' => 'DTI-PHOTO',
            'office' => 'Provincial Office',
            'position' => 'Senior Analyst',
            'profile_photo' => UploadedFile::fake()->create('employee.png', 100, 'image/png'),
        ])->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('Senior Analyst', $employee->fresh()->position);
        $this->assertNull($employee->fresh()->profile_photo_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /** @return array<string, mixed> */
    private function validRecord(User $employee, array $overrides = []): array
    {
        return array_merge([
            'user_id' => $employee->id,
            'recorded_at' => '2026-02-10 09:00:00',
            'location_type' => 'Office',
            'location_name' => 'Main Office',
            'address' => 'Tagbilaran City',
            'activity_type' => 'Business Counseling',
            'activity_title' => 'Daily work',
            'activity_description' => 'Update the company system.',
            'started_at' => '2026-02-10 08:00:00',
            'ended_at' => '2026-02-10 09:00:00',
        ], $overrides);
    }

    private function createUser(string $role, array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'name' => ucfirst($role).' User',
            'username' => Str::lower($role.'-'.Str::random(8)),
            'role' => $role,
            'employee_id' => $role === 'employee' ? 'DTI-'.Str::upper(Str::random(6)) : null,
            'office' => 'Provincial Office',
            'position' => 'Analyst',
        ], $attributes));
    }
}
