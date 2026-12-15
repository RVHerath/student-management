@include('component.head')

<div class="dashboard-wrapper">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon">S</div>
            <h2>Student<span>Hub</span></h2>
        </div>

        <p class="sidebar-label">STAFF PORTAL</p>
        <nav class="sidebar-nav">
            <a href="{{ route('staff.dashboard') }}" class="active">
                <span>▦</span> My Workspace
            </a>
            @if(auth()->user()->student)
                <a href="{{ route('student.dashboard') }}">
                    <span>♙</span> My Student Portal
                </a>
            @endif
        </nav>

        <div class="sidebar-bottom">
            <div class="admin-profile">
                <div class="admin-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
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

    <main class="main-content">
        <header class="topbar">
            <div>
                <h1>Staff Workspace</h1>
                <p>Welcome back, {{ auth()->user()->name }}.</p>
            </div>
            <div class="topbar-actions">
                <button type="button" id="themeToggle" class="theme-toggle" aria-label="Toggle theme">
                    <span id="themeIcon">☀</span>
                    <span id="themeText">Light Mode</span>
                </button>
            </div>
        </header>

        <section class="student-section">
            <div class="section-header">
                <div>
                    <h2>Your academic workspace is being prepared</h2>
                    <p>StudentHub has not yet configured department-level or assigned-course access for this staff account.</p>
                </div>
            </div>
            <div class="alert alert-info">
                To protect student information, the global student directory and unscoped student management are not available to HOD and Lecturer accounts yet. These features will be enabled after department and course-offering assignments are implemented.
            </div>
        </section>

        <footer class="dashboard-footer">
            StudentHub &copy; {{ date('Y') }}
        </footer>
    </main>
</div>

@include('component.script')
<script src="{{ asset('assets/js/theme.js') }}"></script>

</body>
</html>
