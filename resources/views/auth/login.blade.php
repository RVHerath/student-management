
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#0b1413">

    <title>Sign In | StudentHub</title>

    <link rel="stylesheet" href="{{ asset('assets/bootstrap-5.3.9-dist/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/login/css/login.css') }}">
</head>
<body>

<main class="vs-wrap">

    <!-- LEFT SIDE: LOGIN FORM -->
    <section class="vs-form-side">

        <div class="vs-fw">

            <!-- BRAND -->
            <a class="vs-brand" href="{{ route('admin.login') }}">
                <span class="vs-brand-icon">S</span>
                <span>StudentHub</span>
            </a>

            <!-- HEADING -->
            <div class="vs-heading">
                <h1 class="vs-h1">Welcome back</h1>
                <p class="vs-sub">
                    Sign in to access your StudentHub account.
                </p>
            </div>

            <!-- ERROR MESSAGES -->
            @if($errors->any())
                <div class="alert alert-danger" role="alert">
                    <strong>Login failed.</strong>
                    <ul class="mb-0 mt-2">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            <!-- LOGIN FORM -->
            <form action="{{ route('admin.authenticate') }}"
                  method="POST"
                  autocomplete="on">

                @csrf

                <!-- EMAIL -->
                <div class="vs-field">

                    <label for="vs-email">Email address</label>

                    <input
                        id="vs-email"
                        name="email"
                        type="email"
                        autocomplete="username"
                        placeholder="Enter your email address"
                        required
                        autofocus
                    >

                </div>

                <!-- PASSWORD -->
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
                            aria-label="Show password">

                            Show

                        </button>

                    </div>

                </div>

                <!-- OPTIONS -->
                <div class="vs-row">

                    <label class="vs-check">

                        <input
                            type="checkbox"
                            name="remember"
                            value="1"
                        >

                        <span>Remember me</span>

                    </label>

                    <span class="vs-link">
                        <a href="{{ route('password.request') }}" class="text-decoration-none">
                            Forgot Password?
                        </a>
                    </span>

                </div>

                <!-- SUBMIT -->
                <button type="submit" class="vs-btn">
                    <span>Sign in</span>
                </button>

            </form>

            <!-- FOOTER -->
            <footer class="vs-foot">

                <p class="vs-footer-text">
                    StudentHub &copy; {{ date('Y') }}
                </p>

                <p class="vs-footer-sub">
                    Student Management System
                </p>

            </footer>

        </div>

    </section>

    <!-- RIGHT SIDE: BRANDING -->
    <aside class="vs-brand-side">

        <div class="vs-image-container">

            <img
                src="{{ asset('assets/login/img/abcd.jpg') }}"
                alt="Student studying with a laptop"
                class="vs-login-image"
            >

            <div class="vs-image-overlay"></div>

            <div class="vs-quote">

                <span class="vs-quote-label">
                    YOUR ACADEMIC JOURNEY
                </span>

                <h2>Welcome to StudentHub</h2>

                <p>
                    Manage students smarter.
                    Make education better.
                </p>

            </div>

        </div>

    </aside>

</main>

<script src="{{ asset('assets/login/js/login.js') }}"></script>ok

</body>
</html>
