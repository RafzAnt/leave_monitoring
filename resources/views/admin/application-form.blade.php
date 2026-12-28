<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LV-{{ str_pad((string) $application->id, 5, '0', STR_PAD_LEFT) }} · {{ $application->employee->name }} · DTI Leave Monitoring System</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}" sizes="any">
    <link rel="stylesheet" href="{{ asset('css/base.css') }}?v={{ filemtime(public_path('css/base.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/leave-form.css') }}?v={{ filemtime(public_path('css/leave-form.css')) }}">
</head>
<body>
    <main class="leave-view-dialog-body application-form-page">
        @include('employee.application-print-form', ['application' => $application, 'user' => $application->employee])
    </main>
</body>
</html>
