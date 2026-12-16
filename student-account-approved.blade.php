
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudentHub Account Approved</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f6fb; font-family:Arial, Helvetica, sans-serif; color:#1f2937;">

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f6fb; padding:35px 12px;">
        <tr>
            <td align="center">

                <table role="presentation" width="100%" cellspacing="0" cellpadding="0"
                    style="max-width:600px; background-color:#ffffff; border-radius:12px; overflow:hidden;">

                    <tr>
                        <td style="background-color:#2563eb; padding:28px 35px; text-align:center;">
                            <h1 style="margin:0; color:#ffffff; font-size:28px;">StudentHub</h1>
                            <p style="margin:8px 0 0; color:#dbeafe; font-size:14px;">Your Student Portal</p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:35px;">

                            <h2 style="margin:0 0 18px; color:#111827; font-size:23px;">
                                Your account is approved!
                            </h2>

                            <p style="font-size:15px; line-height:1.7;">
                                Hello {{ $user->name }},
                            </p>

                            <p style="font-size:15px; line-height:1.7; color:#4b5563;">
                                Good news! Your StudentHub student account has been approved
                                and is now ready to use.
                            </p>

                            @if ($mustChangePassword)
                                <div style="background-color:#eff6ff; border-left:4px solid #2563eb; padding:16px; margin:22px 0;">
                                    <p style="margin:0; font-size:14px; line-height:1.7; color:#1e40af;">
                                        <strong>Important:</strong>
                                        Sign in using the temporary password shared with you
                                        separately by your administrator. You will be asked
                                        to change your password after signing in.
                                    </p>
                                </div>
                            @else
                                <p style="font-size:15px; line-height:1.7; color:#4b5563;">
                                    You can sign in using the password you selected during registration.
                                </p>
                            @endif

                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin:28px auto;">
                                <tr>
                                    <td align="center" style="background-color:#2563eb; border-radius:7px;">
                                        <a href="{{ $loginUrl }}"
                                           style="display:inline-block; padding:14px 30px; color:#ffffff; text-decoration:none; font-size:15px; font-weight:bold;">
                                            Sign in to StudentHub
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="font-size:13px; line-height:1.7; color:#6b7280;">
                                If you did not register this account, please contact your administrator.
                            </p>

                        </td>
                    </tr>

                    <tr>
                        <td style="background-color:#f9fafb; padding:20px 30px; text-align:center; border-top:1px solid #e5e7eb;">
                            <p style="margin:0; color:#6b7280; font-size:12px;">
                                This is an automated message from StudentHub.
                            </p>
                            <p style="margin:8px 0 0; color:#9ca3af; font-size:12px;">
                                &copy; {{ date('Y') }} StudentHub. All rights reserved.
                            </p>
                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>
</html>
