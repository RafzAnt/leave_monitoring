<?php

namespace Tests\Feature;

use App\Mail\EmployeeAccountCreated;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class EmployeeAccountEmailTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_creating_an_account_emails_the_username_and_password_to_the_employee(): void
    {
        Mail::fake();

        $response = $this->actingAs($this->createAdmin())
            ->post(route('admin.employees.store'), $this->newAccountPayload(['email' => ' Maria.Santos@Example.test ']));

        $response->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Employee account created. The username and password were emailed to maria.santos@example.test.')
            ->assertSessionMissing('warning');
        $this->assertDatabaseHas('users', ['username' => 'maria.santos', 'email' => 'maria.santos@example.test']);
        Mail::assertSentCount(1);
        Mail::assertSent(EmployeeAccountCreated::class, fn (EmployeeAccountCreated $mail): bool => $mail->hasTo('maria.santos@example.test')
            && $mail->employee->username === 'maria.santos'
            && $mail->temporaryPassword === 'Initial-Password-2026!');
    }

    public function test_the_email_shows_the_password_exactly_as_the_admin_typed_it(): void
    {
        $employee = User::factory()->make(['first_name' => 'Maria', 'username' => 'maria.santos', 'role' => 'employee']);

        $mail = new EmployeeAccountCreated($employee, 'A*b_c*<d>&"9`[x](y)');

        $mail->assertSeeInHtml('maria.santos')
            ->assertSeeInHtml('A*b_c*<d>&"9`[x](y)')
            ->assertSeeInText('Username: maria.santos')
            ->assertSeeInText('Password: A*b_c*<d>&"9`[x](y)');
    }

    public function test_the_email_link_waits_and_then_opens_the_login_form_filled_in_for_the_employee(): void
    {
        $employee = User::factory()->create(['username' => 'maria.santos', 'role' => 'employee']);
        $signInUrl = route('login.redirect', ['role' => 'employee', 'username' => 'maria.santos']);
        $loginUrl = route('login', ['role' => 'employee', 'username' => 'maria.santos']);

        $mail = new EmployeeAccountCreated($employee, 'Initial-Password-2026!');
        $mail->assertSeeInHtml($signInUrl)->assertSeeInText($signInUrl);

        $this->get($signInUrl)
            ->assertOk()
            ->assertSeeText('Please wait, redirecting to login form...')
            ->assertSee('<meta http-equiv="refresh" content="2;url='.e($loginUrl).'">', false);

        $this->get($loginUrl)
            ->assertOk()
            ->assertSee('<input type="radio" name="role" value="employee" checked>', false)
            ->assertSee('value="maria.santos"', false);
    }

    public function test_the_sign_in_link_ignores_an_unknown_account_type_and_an_invalid_username(): void
    {
        $this->get(route('login', ['role' => 'owner', 'username' => ['x']]))
            ->assertOk()
            ->assertSee('<input type="radio" name="role" value="admin" checked>', false)
            ->assertDontSee('value="x"', false);
    }

    public function test_an_account_without_an_email_address_is_created_and_sends_nothing(): void
    {
        Mail::fake();

        $this->actingAs($this->createAdmin())
            ->post(route('admin.employees.store'), $this->newAccountPayload(['email' => '']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Employee account created.')
            ->assertSessionMissing('warning');

        $this->assertDatabaseHas('users', ['username' => 'maria.santos', 'email' => null]);
        Mail::assertNothingSent();
    }

    public function test_an_email_address_that_another_account_uses_is_rejected_in_any_letter_case(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'maria.santos@example.test']);

        $this->actingAs($this->createAdmin())
            ->post(route('admin.employees.store'), $this->newAccountPayload(['email' => 'MARIA.SANTOS@example.test']))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['username' => 'maria.santos']);
        Mail::assertNothingSent();
    }

    public function test_the_account_is_kept_and_the_admin_is_warned_when_the_email_cannot_be_sent(): void
    {
        Exceptions::fake();
        Mail::shouldReceive('to->send')->once()->andThrow(new TransportException('Connection refused'));

        $response = $this->actingAs($this->createAdmin())
            ->from(route('admin.page', ['page' => 'accounts']))
            ->followingRedirects()
            ->post(route('admin.employees.store'), $this->newAccountPayload(['email' => 'maria.santos@example.test']));

        $response->assertOk()
            ->assertSeeText('Employee account created.')
            ->assertSeeText('The sign-in details could not be emailed to maria.santos@example.test.');
        $this->assertDatabaseHas('users', ['username' => 'maria.santos']);
        Exceptions::assertReported(TransportException::class);
    }

    public function test_the_password_is_not_written_to_the_log_when_email_is_not_set_up(): void
    {
        config(['mail.default' => 'log']);
        Mail::fake();

        $this->actingAs($this->createAdmin())
            ->post(route('admin.employees.store'), $this->newAccountPayload(['email' => 'maria.santos@example.test']))
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('users', ['username' => 'maria.santos']);
        Mail::assertNothingSent();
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

    private function createAdmin(): User
    {
        return User::factory()->create(['role' => 'admin', 'active' => true]);
    }
}
