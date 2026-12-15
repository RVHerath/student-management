
@include('component.head')

<div class="dashboard-wrapper">

    <!-- Sidebar -->
    <aside class="sidebar">

        <div class="sidebar-brand">
            <div class="brand-icon">S</div>
            <h2>Student<span>Hub</span></h2>
        </div>

        <p class="sidebar-label">MAIN MENU</p>

        <nav class="sidebar-nav">

            @if(auth()->user()->hasPermission('dashboard.view'))
                <a href="{{ route('dashboard') }}">
                    <span>▦</span> Dashboard
                </a>
            @endif

            @if(auth()->user()->hasPermission('students.view'))
                <a href="{{ route('dashboard') }}#students">
                    <span>♙</span> All Students
                </a>
            @endif

            @if(auth()->user()->hasPermission('students.create'))
                <a href="{{ route('student.register') }}">
                    <span>＋</span> Register Student
                </a>
            @endif

            @if(auth()->user()->hasPermission('faculties.view'))
                <a href="{{ route('faculties.index') }}">
                    <span>▤</span> Faculty Management
                </a>
            @endif

            @if(auth()->user()->hasPermission('departments.view'))
                <a href="{{ route('departments.index') }}">
                    <span>▣</span> Department Management
                </a>
            @endif

            @if(auth()->user()->hasPermission('programs.view'))
                <a href="{{ route('degree-programs.index') }}" class="active">
                    <span>🎓</span> Degree Programs
                </a>
            @endif

            @if(auth()->user()->student)
                <a href="{{ route('student.dashboard') }}">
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

        <!-- User Profile -->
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

    <!-- Main Content -->
    <main class="main-content">

        <!-- Topbar -->
        <header class="topbar">

            <div>
                <h1>Degree Program Management</h1>
                <p>Manage university degree programs.</p>
            </div>

            <div class="topbar-actions">

                <button type="button"
                        id="themeToggle"
                        class="theme-toggle"
                        aria-label="Toggle theme">

                    <span id="themeIcon">☀</span>
                    <span id="themeText">Light Mode</span>

                </button>

                @if(auth()->user()->hasPermission('programs.manage'))
                    <a href="{{ route('degree-programs.create') }}"
                       class="btn btn-primary">
                        + Add Degree Program
                    </a>
                @endif

            </div>

        </header>

        <!-- Success Message -->
        @if(session('success'))

            <div class="alert alert-success alert-dismissible fade show">

                {{ session('success') }}

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert">
                </button>

            </div>

        @endif

        <!-- Statistics -->
        <section class="stats-grid">

            <div class="stat-card">
                <div class="stat-info">
                    <p>Total Programs</p>
                    <h2>{{ $totalPrograms }}</h2>
                </div>
                <div class="stat-icon">🎓</div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <p>Active Programs</p>
                    <h2>{{ $activePrograms }}</h2>
                </div>
                <div class="stat-icon">✓</div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <p>Inactive Programs</p>
                    <h2>{{ $inactivePrograms }}</h2>
                </div>
                <div class="stat-icon">⊘</div>
            </div>

        </section>

        <!-- Program Table -->
        <section class="student-section">

            <div class="section-header">

                <div>
                    <h2>All Degree Programs</h2>
                    <p>View and manage registered degree programs.</p>
                </div>

            </div>

            <div class="table-responsive">

                <table class="table student-table align-middle">

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Program Name</th>
                            <th>Code</th>
                            <th>Department</th>
                            <th>Faculty</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($programs as $program)

                            <tr>

                                <td>{{ $loop->iteration }}</td>

                                <td>
                                    <strong>{{ $program->name }}</strong>
                                </td>

                                <td>
                                    <span class="badge bg-secondary">
                                        {{ $program->code }}
                                    </span>
                                </td>

                                <td>
                                    {{ $program->department->name ?? 'N/A' }}
                                </td>

                                <td>
                                    {{ $program->department->faculty->name ?? 'N/A' }}
                                </td>

                                <td>
                                    {{ $program->duration_years }}
                                    {{ $program->duration_years == 1 ? 'Year' : 'Years' }}
                                </td>

                                <td>

                                    @if($program->status === 'active')
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-danger">Inactive</span>
                                    @endif

                                </td>

                                <td>

                                    @if(auth()->user()->hasPermission('programs.manage'))

                                        <a href="{{ route('degree-programs.edit', $program->id) }}"
                                           class="btn btn-sm btn-outline-primary">
                                            Edit
                                        </a>

                                    @else
                                        <span class="text-muted">No actions</span>
                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    No degree programs found.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </section>

        <footer class="dashboard-footer">
            StudentHub Management System &copy; {{ date('Y') }}
        </footer>

    </main>

</div>

@include('component.script')

<script src="{{ asset('assets/js/theme.js') }}"></script>

</body>
</html>
