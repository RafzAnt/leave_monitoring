<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your DTI Bohol Leave Monitoring account</title>
</head>
<body style="margin:0;padding:24px 12px;background:#f3f7fc;color:#263747;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.6">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;margin:0 auto;border:1px solid #e1e8ef;border-radius:12px;background:#ffffff">
        <tr>
            <td style="padding:28px">
                <h1 style="margin:0 0 16px;color:#063f70;font-size:20px">Leave Monitoring</h1>
                <p style="margin:0 0 12px">Hello {{ $employee->first_name ?? $employee->name }},</p>
                <p style="margin:0 0 16px">Your DTI Bohol Leave Monitoring account is ready. Use these details to sign in:</p>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;border-radius:8px;background:#e8f3fc">
                    <tr>
                        <td style="padding:14px 16px 4px;color:#5d6c7a">Account type</td>
                        <td style="padding:14px 16px 4px"><strong>Employee</strong></td>
                    </tr>
                    <tr>
                        <td style="padding:4px 16px;color:#5d6c7a">Username</td>
                        <td style="padding:4px 16px"><strong>{{ $employee->username }}</strong></td>
                    </tr>
                    <tr>
                        <td style="padding:4px 16px 14px;color:#5d6c7a">Password</td>
                        <td style="padding:4px 16px 14px;font-family:Consolas,Menlo,monospace"><strong>{{ $temporaryPassword }}</strong></td>
                    </tr>
                </table>
                <p style="margin:0 0 20px"><a href="{{ route('login') }}" style="display:inline-block;padding:11px 22px;border-radius:8px;background:#07569b;color:#ffffff;font-weight:bold;text-decoration:none">Sign in</a></p>
                <p style="margin:0;color:#6f8193;font-size:12px">Keep this email private and do not share your password. If you did not expect this account, tell the system administrator.</p>
            </td>
        </tr>
    </table>
</body>
</html>
