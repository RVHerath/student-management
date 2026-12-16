
StudentHub - Your Account Is Approved

Hello {{ $user->name }},

Your StudentHub student account has been approved and is ready to use.

@if ($mustChangePassword)
IMPORTANT:
Sign in using the temporary password shared with you separately by your administrator.
You will be asked to change your password after signing in.
@else
Sign in using the password you selected during registration.
@endif

Sign in to StudentHub:
{{ $loginUrl }}

If you did not register this account, please contact your administrator.

This is an automated message from StudentHub.
