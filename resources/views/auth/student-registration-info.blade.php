<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#071a2c">
    <title>Student account access | StudentHub</title>
    <link rel="stylesheet" href="{{ asset('assets/bootstrap-5.3.9-dist/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/shared/auth.css') }}?v=7">
    <link rel="stylesheet" href="{{ asset('assets/css/shared/sinhala.css') }}?v=3">
</head>
<body>
<main class="vs-wrap">
    <section class="vs-form-side">
        <div class="vs-fw">
            <a class="vs-brand" href="{{ route('admin.login') }}">
                <span class="vs-brand-icon">S</span>
                <span>StudentHub</span>
            </a>

            <div class="vs-heading">
                <h1 class="vs-h1">Get your student account</h1>
                <p class="vs-sub">
                    Submit a registration request first. Campus staff review it, assign your official Student ID, and activate your account.
                </p>
            </div>

            <div class="alert alert-info" role="note">
                After approval, verify your email address. A separate password setup link will be sent after verification.
            </div>

            <a href="{{ route('student.self-register.create') }}" class="vs-btn text-decoration-none text-center">
                Start student registration
            </a>

            <footer class="vs-foot">
                <p class="vs-footer-text">StudentHub &copy; {{ date('Y') }}</p>
                <p class="vs-footer-sub">University management portal</p>
            </footer>
        </div>
    </section>

    <aside class="vs-brand-side">
        <div class="vs-image-container">
            <img
                src="{{ asset('assets/images/studenthub-login-campus.jpg') }}"
                alt="Student studying with a laptop"
                class="vs-login-image"
            >
            <div class="vs-image-overlay"></div>
            <div class="vs-quote">
                <span class="vs-quote-label">STUDENTHUB · UNIVERSITY PORTAL</span>
                <h2>Your campus journey starts here.</h2>
                <p>Get your official Student ID first, then campus staff will provide your StudentHub account access.</p>
            </div>
        </div>
    </aside>
</main>
</body>
</html>
