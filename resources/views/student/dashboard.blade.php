@include('component.head')

<div class="dashboard-wrapper">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon">S</div>
            <h2>Student<span>Hub</span></h2>
        </div>

        <p class="sidebar-label">STUDENT PORTAL</p>
        <nav class="sidebar-nav">
            <a href="{{ route('student.dashboard') }}" class="active">
                <span>▦</span> My Dashboard
            </a>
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
                <h1>My Student Portal</h1>
                <p>Welcome back, {{ auth()->user()->name }}.</p>
            </div>
            <div class="topbar-actions">
                <button type="button" id="themeToggle" class="theme-toggle" aria-label="Toggle theme">
                    <span id="themeIcon">☀</span>
                    <span id="themeText">Light Mode</span>
                </button>
            </div>
        </header>

        <section class="stats-container">
            <div class="stat-card">
                <div class="stat-icon blue">♙</div>
                <div>
                    <p>Student ID</p>
                    <h2>{{ $student->reg_no }}</h2>
                    <small>Your registration number</small>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">✓</div>
                <div>
                    <p>Academic Status</p>
                    <h2>{{ ucfirst($student->status) }}</h2>
                    <small>Your current student status</small>
                </div>
            </div>
        </section>

        <section class="student-section">
            <div class="section-header">
                <div>
                    <h2>My Profile</h2>
                    <p>Your personal student information.</p>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table student-table">
                    <tbody>
                        <tr><th>Full Name</th><td>{{ auth()->user()->name }}</td></tr>
                        <tr><th>Email</th><td>{{ auth()->user()->email }}</td></tr>
                        <tr><th>Student ID</th><td>{{ $student->reg_no }}</td></tr>
                        <tr><th>Phone</th><td>{{ $student->phone ?? 'Not provided' }}</td></tr>
                        <tr><th>Date of Birth</th><td>{{ $student->dob ?? 'Not provided' }}</td></tr>
                        <tr><th>Gender</th><td>{{ ucfirst($student->gender ?? 'Not provided') }}</td></tr>
                        <tr><th>Address</th><td>{{ $student->Address ?? 'Not provided' }}</td></tr>
                    </tbody>
                </table>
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
