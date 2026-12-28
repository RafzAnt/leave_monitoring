<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use SensitiveParameter;

/**
 * Sends a new employee their username and temporary password. It is sent right away instead of
 * queued, so the password is never stored in the jobs table and no queue worker is needed.
 */
class EmployeeAccountCreated extends Mailable
{
    public function __construct(
        public User $employee,
        #[SensitiveParameter] public string $temporaryPassword,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your DTI Bohol Leave Monitoring account',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.employee-account-created',
            text: 'mail.employee-account-created-text',
            with: [
                'signInUrl' => route('login.redirect', [
                    'role' => $this->employee->role,
                    'username' => $this->employee->username,
                ]),
            ],
        );
    }
}
