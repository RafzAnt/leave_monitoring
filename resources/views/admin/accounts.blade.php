@extends('layouts.portal')

@section('content')
    @php($createAccountFailed = $errors->any() && old('account_form') === 'create')

    <div class="heading">
        <h1>Account Management</h1>
        <p>Review system accounts, roles, and sign-in status.</p>
    </div>

    <div
        id="create-employee-modal"
        class="modal-overlay"
        data-account-modal
        @unless ($createAccountFailed) hidden @endunless
    >
        <form
            id="create-employee-account"
            class="panel modal-panel"
            method="POST"
            action="{{ route('admin.employees.store') }}"
            role="dialog"
            aria-modal="true"
            aria-labelledby="create-employee-title"
        >
            @csrf
            <input type="hidden" name="account_form" value="create">

            <div class="panel-head">
                <h3 id="create-employee-title">Create Account</h3>
                <button class="btn light" type="button" data-account-form-close aria-label="Close create account form">Close</button>
            </div>

            <div class="form-grid">
                <div class="field full name-fields">
                    <div>
                        <label for="account-first-name">First Name</label>
                        <input id="account-first-name" name="first_name" value="{{ old('first_name') }}" maxlength="80" autocomplete="given-name" required>
                    </div>
                    <div>
                        <label for="account-middle-name">Middle Name <span class="field-optional">(optional)</span></label>
                        <input id="account-middle-name" name="middle_name" value="{{ old('middle_name') }}" maxlength="80" autocomplete="additional-name">
                    </div>
                    <div>
                        <label for="account-last-name">Last Name</label>
                        <input id="account-last-name" name="last_name" value="{{ old('last_name') }}" maxlength="80" autocomplete="family-name" required>
                    </div>
                </div>
                <div class="field">
                    <label for="account-employee-id">Employee ID</label>
                    <input id="account-employee-id" name="employee_id" value="{{ old('employee_id', $suggestedEmployeeId) }}" placeholder="{{ $suggestedEmployeeId }}" maxlength="50" aria-describedby="account-employee-id-help" required>
                    <p id="account-employee-id-help" class="field-help">Filled in automatically with the next free ID. You can change it, for example to the employee's official DTI ID.</p>
                </div>
                <div class="field">
                    <label for="account-username">Username</label>
                    <input id="account-username" name="username" value="{{ old('username') }}" autocomplete="username" required>
                </div>
                <div class="field">
                    <label for="account-email">Email Address <span class="field-optional">(optional)</span></label>
                    <input id="account-email" type="email" name="email" value="{{ old('email') }}" placeholder="e.g. juan.delacruz@gmail.com" maxlength="255" autocomplete="off" aria-describedby="account-email-help">
                    <p id="account-email-help" class="field-help">The username and temporary password are sent to this address when you create the account.</p>
                </div>
                <div class="field">
                    <label for="account-password">Temporary Password</label>
                    <div class="password-wrapper">
                        <input id="account-password" type="password" name="password" minlength="12" autocomplete="new-password" required>
                        <button type="button" class="toggle-password" data-password-toggle="account-password" aria-label="Show password">SHOW</button>
                    </div>
                </div>
                <div class="field">
                    <label for="account-office">Office</label>
                    <input id="account-office" name="office" value="{{ old('office', 'DTI Bohol Provincial Office') }}" required>
                </div>
                <div class="field">
                    <label for="account-position">Position</label>
                    <input id="account-position" name="position" value="{{ old('position') }}" required>
                </div>
            </div>

            <div class="form-actions">
                <button class="btn" type="submit">Create Account</button>
            </div>
        </form>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h3>Portal Accounts <span class="muted">({{ $accounts->count() }})</span></h3>
            <div class="employee-directory-actions">
                <input
                    class="table-search"
                    type="search"
                    data-table-search="accounts-table"
                    placeholder="Search accounts..."
                    aria-label="Search accounts by name, username, employee ID, or role"
                >
                <button
                    class="btn"
                    type="button"
                    data-account-form-toggle
                    aria-controls="create-employee-modal"
                    aria-expanded="{{ $createAccountFailed ? 'true' : 'false' }}"
                >
                    ＋ Create Account
                </button>
            </div>
        </div>

        <div class="table-wrap">
            <table id="accounts-table">
                <thead>
                    <tr>
                        <th>First Name</th>
                        <th>Middle Name</th>
                        <th>Last Name</th>
                        <th>Username</th>
                        <th>Employee ID</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Added</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($accounts as $account)
                        @php($accountNameParts = $account->leaveFormNameParts())
                        <tr>
                            <td>{{ $accountNameParts['first'] ?: '—' }}</td>
                            <td>{{ $accountNameParts['middle'] ?: '—' }}</td>
                            <td>{{ $accountNameParts['last'] ?: '—' }}</td>
                            <td>{{ $account->username ?? $account->email }}</td>
                            <td>{{ $account->employee_id ?? '—' }}</td>
                            <td>{{ ucfirst($account->role) }}</td>
                            <td>
                                <span class="status {{ $account->active ? 'Approved' : 'Rejected' }}">
                                    {{ $account->active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>{{ $account->created_at->format('M j, Y') }}</td>
                            <td>
                                <select class="account-action-select" aria-label="Actions for {{ $account->name }}" autocomplete="off" data-account-action>
                                    <option value="" selected>Actions</option>
                                    <option value="show-password-dialog-{{ $account->id }}">Show password</option>
                                    <option value="reset-password-dialog-{{ $account->id }}">Reset password</option>
                                </select>
                                <dialog
                                    class="employee-edit-dialog"
                                    id="show-password-dialog-{{ $account->id }}"
                                    aria-labelledby="show-password-dialog-{{ $account->id }}-title"
                                    data-row-dialog
                                    data-show-password-dialog
                                    data-password-url="{{ route('admin.accounts.password.show', $account) }}"
                                >
                                    <div class="employee-edit-form">
                                        <div class="employee-edit-dialog-head">
                                            <h3 id="show-password-dialog-{{ $account->id }}-title">Password for {{ $account->name }}</h3>
                                            <button class="employee-edit-dialog-close" type="button" aria-label="Close" data-dialog-close>&times;</button>
                                        </div>
                                        <p class="muted">Username: <strong>{{ $account->username ?? $account->email }}</strong></p>
                                        <p class="show-password-status" aria-live="polite" data-show-password-status></p>
                                        <div class="show-password-field" hidden data-show-password-field>
                                            <div class="password-wrapper">
                                                <input id="show-password-{{ $account->id }}" type="password" readonly autocomplete="off" aria-label="Password for {{ $account->name }}" data-show-password-value>
                                                <button type="button" class="toggle-password" data-password-toggle="show-password-{{ $account->id }}" aria-label="Show password">SHOW</button>
                                            </div>
                                            <button class="btn light" type="button" data-copy-target="show-password-{{ $account->id }}">Copy</button>
                                        </div>
                                        <div class="employee-edit-dialog-actions">
                                            <button class="btn light" type="button" data-dialog-close>Close</button>
                                        </div>
                                    </div>
                                </dialog>
                                <dialog
                                    class="employee-edit-dialog"
                                    id="reset-password-dialog-{{ $account->id }}"
                                    aria-labelledby="reset-password-dialog-{{ $account->id }}-title"
                                    data-row-dialog
                                >
                                    <form class="employee-edit-form" method="POST" action="{{ route('admin.accounts.password', $account) }}">
                                        @csrf
                                        @method('PUT')
                                        <div class="employee-edit-dialog-head">
                                            <h3 id="reset-password-dialog-{{ $account->id }}-title">Reset password for {{ $account->name }}</h3>
                                            <button class="employee-edit-dialog-close" type="button" aria-label="Close" data-dialog-close>&times;</button>
                                        </div>
                                        <label>New temporary password
                                            <div class="password-wrapper">
                                                <input id="reset-password-{{ $account->id }}" type="password" name="password" minlength="12" autocomplete="new-password" required>
                                                <button type="button" class="toggle-password" data-password-toggle="reset-password-{{ $account->id }}" aria-label="Show new temporary password">SHOW</button>
                                            </div>
                                        </label>
                                        <label>Confirm password
                                            <div class="password-wrapper">
                                                <input id="reset-password-confirmation-{{ $account->id }}" type="password" name="password_confirmation" minlength="12" autocomplete="new-password" required>
                                                <button type="button" class="toggle-password" data-password-toggle="reset-password-confirmation-{{ $account->id }}" aria-label="Show password confirmation">SHOW</button>
                                            </div>
                                        </label>
                                        <div class="employee-edit-dialog-actions">
                                            <button class="btn light" type="button" data-dialog-close>Cancel</button>
                                            <button class="btn" type="submit">Save new password</button>
                                        </div>
                                    </form>
                                </dialog>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="empty">No accounts found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="note">Passwords must be at least 12 characters and include uppercase, lowercase, number, and symbol characters. Share new credentials privately. Show password works for passwords an admin set from December 16, 2026 onward; for older accounts, reset the password once first.</div>
@endsection
