
<aside class="sidebar">

    <div class="sidebar-brand">
        <div class="brand-icon">S</div>
        <h2>Student<span>Hub</span></h2>
    </div>

    <p class="sidebar-label">MAIN MENU</p>

    <nav class="sidebar-nav">

        {{-- Dashboard --}}
        @if(auth()->user()->hasPermission('dashboard.view'))
            <a href="{{ route('dashboard') }}"
               class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <span>▦</span> Dashboard
            </a>
        @endif

        {{-- All Students --}}
        @if(auth()->user()->hasPermission('students.view'))
            <a href="{{ route('dashboard') }}#students">
                <span>♙</span> All Students
            </a>
        @endif

        {{-- Register Student --}}
        @if(auth()->user()->hasPermission('students.create'))
            <a href="{{ route('student.register') }}">
                <span>＋</span> Register Student
            </a>
        @endif

        {{-- Faculty Management --}}
        @if(auth()->user()->hasPermission('faculties.view'))
            <a href="{{ route('faculties.index') }}"
               class="{{ request()->routeIs('faculties.*') ? 'active' : '' }}">
                <span>▤</span> Faculty Management
            </a>
        @endif

        {{-- Department Management --}}
        @if(auth()->user()->hasPermission('departments.view'))
            <a href="{{ route('departments.index') }}"
               class="{{ request()->routeIs('departments.*') ? 'active' : '' }}">
                <span>▣</span> Department Management
            </a>
        @endif

        {{-- Degree Programs --}}
        @if(auth()->user()->hasPermission('programs.view'))
            <a href="{{ route('degree-programs.index') }}"
               class="{{ request()->routeIs('degree-programs.*') ? 'active' : '' }}">
                <span>🎓</span> Degree Programs
            </a>
        @endif

        {{-- Student Portal --}}
        @if(auth()->user()->student)
            <a href="{{ route('student.dashboard') }}"
               class="{{ request()->routeIs('student.dashboard') ? 'active' : '' }}">
                <span>♙</span> My Student Portal
            </a>
        @endif

    </nav>

    <p class="sidebar-label">GENERAL</p>

    <nav class="sidebar-nav">

        <a href="{{ route('admin.about') }}">
            <span>ⓘ</span> About Us
        </a>

        <a href="{{ route('admin.contact') }}">
            <span>✉</span> Contact Us
        </a>

    </nav>

    {{-- Admin Profile --}}
    <div class="sidebar-bottom">

        <div class="admin-profile">

            <div class="admin-avatar">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>

            <div class="admin-info">
                <strong>{{ auth()->user()->name }}</strong>
                <small>{{ auth()->user()->email }}</small>
            </div>

        </div>

        <form action="{{ route('admin.logout') }}" method="POST">
            @csrf
            <button type="submit" class="logout-btn">Logout</button>
        </form>

    </div>

</aside>
