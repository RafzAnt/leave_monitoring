<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>LV-{{ str_pad((string) $application->id, 5, '0', STR_PAD_LEFT) }} · Application for Leave</title>
    {{-- The styles are inlined so headless Chrome draws the PDF from local files only. --}}
    <style>{!! file_get_contents(public_path('css/base.css')) !!}</style>
    <style>{!! file_get_contents(public_path('css/leave-form.css')) !!}</style>
    <style>
        body{background:#fff}
        .leave-print-form{display:block}
    </style>
</head>
<body class="printing-application">
    @include('employee.application-print-form', ['application' => $application, 'user' => $user])
</body>
</html>
