
@php
    $dashboardRoute = auth()->user()->hasAnyRole(['super-admin', 'admin'])
        ? 'dashboard'
        : (auth()->user()->hasAnyRole(['hod', 'lecturer']) ? 'staff.dashboard' : 'student.dashboard');
    $canViewProfile = auth()->user()->hasPermission('profile.view');
@endphp

<aside class="sidebar">

    <a class="sidebar-brand-link" href="{{ route($dashboardRoute) }}" aria-label="Go to dashboard">
        <div class="sidebar-brand sidebar-home-link">
        <div class="brand-icon">S</div>
        <h2>Student<span>Hub</span></h2>
        </div>
    </a>

    <p class="sidebar-label">Workspace</p>

    <nav class="sidebar-nav">

        {{-- Dashboard --}}
        @if(auth()->user()->hasPermission('dashboard.view'))
            <a href="{{ route($dashboardRoute) }}"
               class="{{ request()->routeIs('dashboard', 'staff.dashboard', 'student.dashboard') ? 'active' : '' }}">
                <x-ui-icon name="dashboard" /> Dashboard
            </a>
        @endif

        {{-- All Students --}}
        @if(auth()->user()->hasAnyRole(['super-admin', 'admin']) && auth()->user()->hasPermission('students.view'))
            <a href="{{ route('dashboard') }}#students">
                <x-ui-icon name="users" /> All Students
            </a>
        @endif

        {{-- Register Student --}}
        @if(auth()->user()->hasPermission('students.create'))
            <a href="{{ route('student.register') }}">
                <x-ui-icon name="user-plus" /> Register Student
            </a>
        @endif

        @if(auth()->user()->hasAnyRole(['super-admin', 'admin']) && auth()->user()->hasPermission('students.update'))
            <a href="{{ route('student-accounts.pending') }}"
               class="{{ request()->routeIs('student-accounts.*') ? 'active' : '' }}">
                <x-ui-icon name="check" /> Student Account Approvals
            </a>
        @endif

        @if(auth()->user()->hasAnyRole(['super-admin', 'admin']) && auth()->user()->hasPermission('lecturers.manage'))
            <a href="{{ route('staff-accounts.index') }}"
               class="{{ request()->routeIs('staff-accounts.*') ? 'active' : '' }}">
                <x-ui-icon name="users" /> Staff Accounts
            </a>
        @endif

        {{-- Faculty Management --}}
        @if(auth()->user()->hasPermission('faculties.view'))
            <a href="{{ route('faculties.index') }}"
               class="{{ request()->routeIs('faculties.*') ? 'active' : '' }}">
                <x-ui-icon name="building" /> Faculty Management
            </a>
        @endif

        {{-- Department Management --}}
        @if(auth()->user()->hasPermission('departments.view'))
            <a href="{{ route('departments.index') }}"
               class="{{ request()->routeIs('departments.*') ? 'active' : '' }}">
                <x-ui-icon name="sitemap" /> Department Management
            </a>
        @endif

        {{-- Degree Programs --}}
        @if(auth()->user()->hasPermission('programs.view'))
            <a href="{{ route('degree-programs.index') }}"
               class="{{ request()->routeIs('degree-programs.*') ? 'active' : '' }}">
                <x-ui-icon name="graduation-cap" /> Degree Programs
            </a>
        @endif

        @if(auth()->user()->hasPermission('courses.view'))
            <a href="{{ route('courses.index') }}"
               class="{{ request()->routeIs('courses.*') ? 'active' : '' }}">
                <x-ui-icon name="book" /> Courses
            </a>
        @endif

        @if(auth()->user()->hasPermission('course_offerings.view'))
            <a href="{{ route('course-offerings.index') }}"
               class="{{ request()->routeIs('course-offerings.*') ? 'active' : '' }}">
                <x-ui-icon name="calendar" /> Course Offerings
            </a>
        @endif

        @if(auth()->user()->hasPermission('enrollments.view'))
            <a href="{{ route('enrollments.index') }}"
               class="{{ request()->routeIs('enrollments.*') ? 'active' : '' }}">
                <x-ui-icon name="list-check" /> Enrollments
            </a>
        @endif

        @if(auth()->user()->hasPermission('attendance.view'))
            <a href="{{ route('attendance.index') }}"
               class="{{ request()->routeIs('attendance.*') ? 'active' : '' }}">
                <x-ui-icon name="clock" /> Attendance
            </a>
        @endif

        @if(auth()->user()->hasPermission('quizzes.view'))
            <a href="{{ route('quizzes.index') }}"
               class="{{ request()->routeIs('quizzes.*', 'quiz-attempts.*') ? 'active' : '' }}">
                <x-ui-icon name="clipboard" /> Quizzes
            </a>
        @endif

        @if(auth()->user()->hasPermission('resources.view'))
            <a href="{{ route('learning-resources.index') }}"
               class="{{ request()->routeIs('learning-resources.*') ? 'active' : '' }}">
                <x-ui-icon name="book" /> Learning Resources
            </a>
        @endif

        @if(auth()->user()->hasPermission('examinations.view'))
            <a href="{{ route('examinations.index') }}"
               class="{{ request()->routeIs('examinations.*') ? 'active' : '' }}">
                <x-ui-icon name="document" /> Examinations & Results
            </a>
        @endif

        @if(auth()->user()->hasPermission('timetable.view'))
            <a href="{{ route('timetable.index') }}"
               class="{{ request()->routeIs('timetable.*') ? 'active' : '' }}">
                <x-ui-icon name="calendar" /> Timetable
            </a>
        @endif

        @if(auth()->user()->hasPermission('finance.view'))
            <a href="{{ route('fees.index') }}"
               class="{{ request()->routeIs('fees.*') ? 'active' : '' }}">
                <x-ui-icon name="credit-card" /> Fees & Payments
            </a>
        @endif

        @if(auth()->user()->hasPermission('notifications.view'))
            <a href="{{ route('notifications.index') }}"
               class="{{ request()->routeIs('notifications.*') ? 'active' : '' }}">
                <x-ui-icon name="bell" /> Notifications
            </a>
        @endif

        @if(auth()->user()->hasPermission('reports.view'))
            <a href="{{ route('reports.index') }}"
               class="{{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <x-ui-icon name="chart" /> Reports & Analytics
            </a>
        @endif

        @if(auth()->user()->hasAnyRole(['super-admin']))
            <a href="{{ route('roles.index') }}"
               class="{{ request()->routeIs('roles.*') ? 'active' : '' }}">
                <x-ui-icon name="lock" /> Roles & Permissions
            </a>
        @endif

        {{-- Student Portal --}}
        @if(auth()->user()->student && $dashboardRoute !== 'student.dashboard')
            <a href="{{ route('student.dashboard') }}"
               class="{{ request()->routeIs('student.dashboard') ? 'active' : '' }}">
                <x-ui-icon name="user" /> My Student Portal
            </a>
        @endif

    </nav>

    <p class="sidebar-label">Information</p>

    <nav class="sidebar-nav">

        <a href="{{ route('admin.about') }}">
            <x-ui-icon name="info" /> About Us
        </a>

        <a href="{{ route('admin.contact') }}">
            <x-ui-icon name="mail" /> Contact Us
        </a>

    </nav>

    {{-- Admin Profile --}}
    <div class="sidebar-bottom">

        @if($canViewProfile)
            <a href="{{ route('profile.edit') }}"
               class="admin-profile admin-profile-link"
               aria-label="Open profile for {{ auth()->user()->name }}">
        @else
            <div class="admin-profile">
        @endif
            @if(auth()->user()->profile_photo_path)
                <img
                    src="{{ asset('storage/'.auth()->user()->profile_photo_path) }}"
                    alt=""
                    class="admin-avatar admin-avatar-photo"
                >
            @else
                <div class="admin-avatar">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
            @endif
                <div class="admin-info">
                    <strong>{{ auth()->user()->name }}</strong>
                    <small>{{ auth()->user()->email }}</small>
                </div>
        @if($canViewProfile)
            </a>
        @else
            </div>
        @endif

        @if($canViewProfile)
            <a href="{{ route('profile.edit') }}"
               class="sidebar-quick-link {{ request()->routeIs('profile.*') ? 'active' : '' }}"
               @if(request()->routeIs('profile.*')) aria-current="page" @endif>
                <x-ui-icon name="user" />
                My Profile
            </a>
        @endif

        <form action="{{ route('admin.logout') }}" method="POST">
            @csrf
            <button type="submit" class="logout-btn">Logout</button>
        </form>

    </div>

</aside>
