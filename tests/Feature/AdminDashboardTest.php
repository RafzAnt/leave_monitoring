<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_dashboard_shows_application_counts_pending_reviews_and_employee_balances(): void
    {
        $admin = $this->createUser('admin');
        $employee = $this->createUser('employee', [
            'name' => 'Ana Reyes',
            'employee_id' => 'DTI-0001',
            'office' => 'Business Development Division',
            'vacation_balance' => 12.5,
            'sick_balance' => 15,
        ]);
        $this->createLeave($employee, ['leave_type' => 'Vacation Leave', 'status' => 'Pending']);
        $this->createLeave($employee, ['leave_type' => 'Sick Leave', 'status' => 'Approved']);
        $this->createLeave($employee, ['leave_type' => 'Sick Leave', 'status' => 'Approved']);
        $this->createLeave($employee, ['leave_type' => 'Special Privilege Leave', 'status' => 'Rejected']);

        $response = $this->actingAs($admin)->get(route('admin.page', ['page' => 'dashboard']));

        $response->assertOk()
            ->assertSeeTextInOrder([
                'Pending applications', '1', 'Need your review',
                'Approved applications', '2', 'All time',
                'Rejected applications', '1', 'All time',
                'Applications awaiting review', 'Ana Reyes', 'Vacation Leave', 'Dec 8–9, 2026 · 2 days', 'Pending',
                'Employee leave balances', 'Ana Reyes', 'DTI-0001 · Business Development Division', 'VL', '12.5', 'SL', '15',
            ]);
        $reviewSection = Str::between((string) $response->getContent(), 'id="dash-review-title"', '</section>');
        $this->assertStringNotContainsString('Sick Leave', $reviewSection);
        $this->assertStringNotContainsString('Special Privilege Leave', $reviewSection);
    }

    public function test_dashboard_shows_empty_states_when_nothing_is_waiting_and_no_employees_exist(): void
    {
        $admin = $this->createUser('admin');

        $response = $this->actingAs($admin)->get(route('admin.page', ['page' => 'dashboard']));

        $response->assertOk()->assertSeeTextInOrder([
            'No applications are waiting for review.',
            'No employee accounts yet.',
        ]);
    }

    private function createUser(string $role, array $attributes = []): User
    {
        return User::factory()->create([
            'role' => $role,
            'employee_id' => fake()->unique()->bothify('DTI-####'),
            'active' => true,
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
            'leave_dates' => ['2026-12-08', '2026-12-09'],
            'working_days' => 2,
            'status' => 'Pending',
            ...$attributes,
        ]);
    }
}
