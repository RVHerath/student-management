<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'StudentHub') | StudentHub</title>
    <link rel="stylesheet" href="{{ asset('assets/bootstrap-5.3.9-dist/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/shared/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/shared/premium-ui.css') }}">
    @include('components.sweetalert-styles')
    @stack('styles')
    <link id="appearanceThemeStyles" rel="stylesheet" href="{{ asset('assets/css/shared/night-glass.css') }}?v=2">
    <link id="motionThemeStyles" rel="stylesheet" href="{{ asset('assets/css/shared/emerald-motion.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('assets/css/shared/campus-dashboard.css') }}?v=21">
    <link rel="stylesheet" href="{{ asset('assets/css/shared/sinhala.css') }}?v=3">
</head>
<body>
<div class="dashboard-wrapper module-dashboard-layout">
    <div class="sidebar-scrim" data-sidebar-close></div>
    @include('components.sidebar')

    <main class="main-content">
        @php
            $pageCover = 'faculty-campus.jpg';
            if (request()->routeIs('student.*', 'enrollments.*', 'quizzes.*', 'attendance.*', 'examinations.*', 'learning-resources.*')) {
                $pageCover = 'student-life.jpg';
            } elseif (request()->routeIs('fees.*', 'reports.*', 'profile.*', 'announcements.*')) {
                $pageCover = 'student-profile.jpg';
            }
        @endphp
        <header class="topbar page-cover" style="--page-cover: url('{{ asset('assets/images/campus/'.$pageCover) }}')">
            <button type="button" class="mobile-nav-toggle" aria-label="Open navigation" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
            <div>
                <p class="page-eyebrow">STUDENTHUB · ACADEMIC SERVICES</p>
                <h1>@yield('page-title')</h1>
                <p>@yield('page-description')</p>
            </div>
            <div class="topbar-actions">
                <button type="button" id="themeToggle" class="theme-toggle" aria-label="Toggle theme">
                    <span id="themeIcon">☀</span>
                    <span id="themeText">Light Mode</span>
                </button>
                @include('components.dashboard-header-actions')
                @yield('page-action')
            </div>
        </header>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="status">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if(session('warning'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                {{ session('warning') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>Please review the following:</strong>
                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')

        <footer class="dashboard-footer">StudentHub University Management · {{ date('Y') }}</footer>
    </main>
</div>
<script src="{{ asset('assets/bootstrap-5.3.9-dist/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/js/shared/theme.js') }}?v=3"></script>
<script src="{{ asset('assets/js/shared/navigation.js') }}"></script>
@include('components.sweetalert-messages')
@include('components.sweetalert-scripts')
@stack('scripts')
</body>
</html>
