<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | StudentHub</title>

    <link rel="stylesheet" href="{{ asset('assets/bootstrap-5.3.9-dist/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/shared/auth.css') }}?v=7">
    <link rel="stylesheet" href="{{ asset('assets/css/shared/sinhala.css') }}?v=3">
    @include('components.sweetalert-styles')
</head>
<body>

<div class="container min-vh-100 d-flex justify-content-center align-items-center">
    <div class="col-12 col-md-6 col-lg-5">

        <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5">

            <div class="text-center mb-4">
                <h2 class="fw-bold">StudentHub</h2>
                <h4 class="mt-3">Reset Password</h4>
                <p class="text-secondary">
                    Create a new password for your account.
                </p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}">
                @csrf

                <input type="hidden" name="token" value="{{ $token }}">

                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <input
                        type="email"
                        name="email"
                        id="email"
                        class="form-control"
                        value="{{ old('email', $email) }}"
                        required
                        autocomplete="username"
                    >
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">New Password</label>
                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control"
                        required
                        minlength="12"
                        autocomplete="new-password"
                    >
                    <small class="text-secondary">
                        Minimum 12 characters.
                    </small>
                </div>

                <div class="mb-4">
                    <label for="password_confirmation" class="form-label">
                        Confirm New Password
                    </label>
                    <input
                        type="password"
                        name="password_confirmation"
                        id="password_confirmation"
                        class="form-control"
                        required
                        minlength="12"
                        autocomplete="new-password"
                    >
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    Reset Password
                </button>
            </form>

            <div class="text-center mt-4">
                <a href="{{ route('password.request') }}" class="text-decoration-none">
                    Request a new reset link
                </a>
            </div>

            <div class="text-center mt-3">
                <a href="{{ route('admin.login') }}" class="text-decoration-none">
                    Back to Login
                </a>
            </div>

        </div>
    </div>
</div>

@include('components.sweetalert-messages')
@include('components.sweetalert-scripts')
</body>
</html>
