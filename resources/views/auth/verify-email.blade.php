<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify Email | StudentHub</title>
    <link rel="stylesheet" href="{{ asset('assets/bootstrap-5.3.9-dist/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/shared/auth.css') }}?v=7">
    <link rel="stylesheet" href="{{ asset('assets/css/shared/sinhala.css') }}?v=3">
</head>
<body>
<main class="container min-vh-100 d-flex justify-content-center align-items-center">
    <section class="card border-0 shadow-lg rounded-4 p-4 p-md-5 col-12 col-md-7 col-lg-5">
        <h1 class="h3">Verify your email address</h1>
        <p class="text-secondary">Verify your address before continuing. If you need a password setup link, it will arrive in a separate email after verification.</p>

        @if(session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn btn-primary w-100">Resend verification email</button>
        </form>

        <button type="submit" form="logout-form" class="btn btn-link mt-3">Sign out</button>
        <form id="logout-form" method="POST" action="{{ route('admin.logout') }}" class="d-none">
            @csrf
        </form>
    </section>
</main>
</body>
</html>
