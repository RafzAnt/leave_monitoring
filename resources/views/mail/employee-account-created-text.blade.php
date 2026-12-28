Hello {!! $employee->first_name ?? $employee->name !!},

Your DTI Bohol Leave Monitoring account is ready. Use these details to sign in:

Account type: Employee
Username: {!! $employee->username !!}
Password: {!! $temporaryPassword !!}

Sign in: {!! route('login') !!}

Keep this email private and do not share your password. If you did not expect this account, tell the system administrator.
