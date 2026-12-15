
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Management System - Login</title>

    <link rel="stylesheet" href="{{ asset('assets/bootstrap-5.3.9-dist/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/login/css/login.css') }}">
</head>
<body>

<main class="vs-wrap">

    <section class="vs-form-side">
        <div class="vs-fw">

            <a class="vs-brand" href="{{ route('admin.login') }}">▦ StudentHub</a>

            <h1 class="vs-h1">Sign in</h1>
            <p class="vs-sub">Student Management System</p>

            {{-- Login Error Messages --}}
            @if($errors->any())
                <div class="alert alert-danger">
                    @foreach($errors->all() as $error)
                        <p class="mb-0">{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Login Form --}}
            <form action="{{ route('admin.authenticate') }}" method="POST" autocomplete="off">
                @csrf

                <div class="vs-field">
                    <label for="vs-email">Email</label>
                    <input
                        id="vs-email"
                        name="email"
                        type="email"
                        autocomplete="email"
                        placeholder="Enter your email"
                        value="{{ old('email') }}"
                        required
                    >
                </div>

                <div class="vs-field">
                    <label for="vs-pw">Password</label>

                    <div class="vs-pw">
                        <input
                            id="vs-pw"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            placeholder="Enter your password"
                            required
                        >

                        <button
                            type="button"
                            class="vs-toggle"
                            data-pw-toggle="vs-pw"
                            aria-pressed="false"
                            aria-label="Toggle password">
                            Show
                        </button>
                    </div>
                </div>

                <div class="vs-row">
                    <label class="vs-check">
                        <input type="checkbox" name="remember">
                        Remember me
                    </label>

                    <span class="vs-link" aria-disabled="true">Contact administrator for password reset</span>
                </div>

                <button type="submit" class="vs-btn">
                    Sign in
                </button>

            </form>

            <footer class="vs-foot">
                <span class="x-by"></span>
            </footer>

        </div>
    </section>

<aside class="vs-brand-side">
    <div class="vs-image-container">

        <img
            src="{{ asset('assets/login/img/abcd.jpg') }}"
            alt="Student studying with laptop"
            class="vs-login-image"
        >

        <div class="vs-image-overlay"></div>

        <div class="vs-quote">
            <h2>Welcome to StudentHub</h2>
            <p>Manage students smarter. Make education better.</p>
        </div>

    </div>
</aside>

</main>

<script src="{{ asset('assets/login/js/login.js') }}"></script>

</body>
</html>
