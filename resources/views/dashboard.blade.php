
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
                <a href="{{ route('dashboard') }}" class="active">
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

        <!-- Admin Profile -->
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
                <h1>Dashboard</h1>

                <p>
                    Welcome back, {{ auth()->user()->name }}!
                    Manage your students here.
                </p>
            </div>

            <div class="topbar-actions">

                <!-- Theme Toggle -->
                <button type="button"
                        id="themeToggle"
                        class="theme-toggle"
                        aria-label="Toggle theme">

                    <span id="themeIcon">☀</span>
                    <span id="themeText">Light Mode</span>

                </button>

                @if(auth()->user()->hasPermission('students.create'))
                    <a href="{{ route('student.register') }}"
                       class="btn btn-primary">
                        + Add New Student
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

        <!-- Validation / Error Messages -->
        @if($errors->any())

            <div class="alert alert-danger alert-dismissible fade show">

                @foreach($errors->all() as $error)
                    <p class="mb-1">{{ $error }}</p>
                @endforeach

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert">
                </button>

            </div>

        @endif

        <!-- Analytics Statistics -->
        <section class="stats-container">

            <div class="stat-card">
                <div class="stat-icon blue">♙</div>
                <div>
                    <p>Total Students</p>
                    <h2>{{ $totalStudents }}</h2>
                    <small>All student records</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon green">✓</div>
                <div>
                    <p>Active Students</p>
                    <h2>{{ $activeStudents }}</h2>
                    <small>Currently active students</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon purple">↗</div>
                <div>
                    <p>Withdrawn Students</p>
                    <h2>{{ $withdrawnStudents }}</h2>
                    <small>Students who withdrew</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon blue">◷</div>
                <div>
                    <p>Pending Accounts</p>
                    <h2>{{ $pendingStudentAccounts }}</h2>
                    <small>Awaiting account activation</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon purple">⊘</div>
                <div>
                    <p>Inactive Accounts</p>
                    <h2>{{ $inactiveStudentAccounts }}</h2>
                    <small>Login access disabled</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon green">♂</div>
                <div>
                    <p>Male Students</p>
                    <h2>{{ $maleStudents }}</h2>
                    <small>Active male students</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon purple">♀</div>
                <div>
                    <p>Female Students</p>
                    <h2>{{ $femaleStudents }}</h2>
                    <small>Active female students</small>
                </div>
            </div>

        </section>

        <!-- Analytics Charts -->
        <section class="analytics-section">

            <div class="section-header">
                <div>
                    <h2>Analytics Overview</h2>
                    <p>Understand student registrations and status distribution.</p>
                </div>
            </div>

            <!-- Monthly Registration Chart -->
            <div class="analytics-card monthly-chart-card">

                <h3>Monthly Student Registrations</h3>
                <p>Student registrations over the last six months.</p>

                <div class="chart-container">
                    <canvas id="monthlyRegistrationChart"></canvas>
                </div>

            </div>

            <!-- Other Analytics Charts -->
            <div class="analytics-chart-grid">

                <div class="analytics-card">

                    <h3>Gender Distribution</h3>
                    <p>Active students by gender.</p>

                    <div class="chart-container">
                        <canvas id="genderChart"></canvas>
                    </div>

                </div>

                <div class="analytics-card">

                    <h3>Student Academic Status</h3>
                    <p>Distribution of student profile statuses.</p>

                    <div class="chart-container">
                        <canvas id="studentStatusChart"></canvas>
                    </div>

                </div>

                <div class="analytics-card">

                    <h3>Student Account Status</h3>
                    <p>Distribution of linked student login accounts.</p>

                    <div class="chart-container">
                        <canvas id="accountStatusChart"></canvas>
                    </div>

                </div>

            </div>

        </section>

        <!-- Student Management -->
        @if(auth()->user()->hasPermission('students.view'))

            <section class="student-section" id="students">

                <div class="section-header">

                    <div>
                        <h2>Student Management</h2>
                        <p>View and manage active students.</p>
                    </div>

                </div>

                <!-- Database Search -->
                <form action="{{ route('dashboard') }}"
                      method="GET"
                      class="student-search-form d-flex align-items-center gap-2 flex-wrap">

                    <input type="text"
                           name="search"
                           class="form-control"
                           value="{{ $search }}"
                           placeholder="Search by ID, name, email or phone...">

                    <button type="submit" class="btn btn-primary">
                        Search
                    </button>

                    @if($search)
                        <a href="{{ route('dashboard') }}"
                           class="btn btn-outline-secondary">
                            Clear
                        </a>
                    @endif

                </form>

                <!-- Student Table -->
                <div class="table-responsive">

                    <table class="table student-table">

                        <thead>
                            <tr>
                                <th>Student ID</th>
                                <th>Student Name</th>
                                <th>Email Address</th>
                                <th>Phone Number</th>
                                <th>Details</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse($students as $student)

                                <tr>

                                    <!-- Student ID -->
                                    <td>
                                        <span class="student-id">
                                            {{ $student->reg_no }}
                                        </span>
                                    </td>

                                    <!-- Student Name -->
                                    <td>

                                        <div class="student-name">

                                            <div class="student-avatar">
                                                {{ strtoupper(substr($student->user->name ?? 'N', 0, 1)) }}
                                            </div>

                                            <strong>
                                                {{ $student->user->name ?? 'N/A' }}
                                            </strong>

                                        </div>

                                    </td>

                                    <!-- Email -->
                                    <td>
                                        {{ $student->user->email ?? 'N/A' }}
                                    </td>

                                    <!-- Phone -->
                                    <td>
                                        {{ $student->phone ?? 'N/A' }}
                                    </td>

                                    <!-- Details -->
                                    <td>

                                        <button type="button"
                                                class="btn btn-sm btn-outline-info"
                                                data-bs-toggle="modal"
                                                data-bs-target="#studentDetailsModal{{ $student->id }}">

                                            View Details

                                        </button>

                                    </td>

                                    <!-- Actions -->
                                    <td>

                                        <div class="action-buttons">

                                            @if(auth()->user()->hasPermission('students.update'))

                                                <a href="{{ route('student.edit', $student->id) }}"
                                                   class="btn btn-sm btn-outline-primary">

                                                    Edit

                                                </a>

                                            @endif

                                            @if(auth()->user()->hasPermission('students.withdraw'))

                                                <form action="{{ route('student.delete', $student->id) }}"
                                                      method="POST"
                                                      class="delete-student-form"
                                                      style="display:inline;">

                                                    @csrf
                                                    @method('DELETE')

                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-danger">

                                                        Withdraw

                                                    </button>

                                                </form>

                                            @endif

                                        </div>

                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="6" class="empty-message">
                                        No active students found.
                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

                <!-- Pagination -->
                <div class="student-pagination mt-4">

                    <div class="pagination-info mb-3">

                        Showing
                        <strong>{{ $students->firstItem() ?? 0 }}</strong>
                        to
                        <strong>{{ $students->lastItem() ?? 0 }}</strong>
                        of
                        <strong>{{ $students->total() }}</strong>
                        active students.

                    </div>

                    {{ $students->links() }}

                </div>

            </section>

        @endif

        <!-- Footer -->
        <footer class="dashboard-footer">

            Student Management System &copy; {{ date('Y') }}

        </footer>

    </main>

</div>

<!-- Student Details Modals -->
@if(auth()->user()->hasPermission('students.view'))

    @foreach($students as $student)

        <div class="modal fade"
             id="studentDetailsModal{{ $student->id }}"
             tabindex="-1"
             aria-hidden="true">

            <div class="modal-dialog modal-dialog-centered">

                <div class="modal-content student-modal-content">

                    <div class="modal-header">

                        <h5 class="modal-title">
                            Student Details
                        </h5>

                        <button type="button"
                                class="btn-close btn-close-white"
                                data-bs-dismiss="modal"
                                aria-label="Close">
                        </button>

                    </div>

                    <div class="modal-body">

                        <p>
                            <strong>Student ID:</strong>
                            {{ $student->reg_no }}
                        </p>

                        <p>
                            <strong>Name:</strong>
                            {{ $student->user->name ?? 'N/A' }}
                        </p>

                        <p>
                            <strong>Email:</strong>
                            {{ $student->user->email ?? 'N/A' }}
                        </p>

                        <p>
                            <strong>Phone:</strong>
                            {{ $student->phone ?? 'N/A' }}
                        </p>

                        <p>
                            <strong>Address:</strong>
                            {{ $student->Address ?? 'N/A' }}
                        </p>

                        <p>
                            <strong>Date of Birth:</strong>
                            {{ $student->dob ?? 'N/A' }}
                        </p>

                        <p>
                            <strong>Age:</strong>
                            {{ $student->Age ?? 'N/A' }}
                        </p>

                        <p>
                            <strong>Gender:</strong>
                            {{ ucfirst($student->gender ?? 'N/A') }}
                        </p>

                        <p>
                            <strong>Status:</strong>
                            {{ ucfirst($student->status) }}
                        </p>

                    </div>

                    <div class="modal-footer">

                        <button type="button"
                                class="btn btn-outline-info"
                                data-bs-dismiss="modal">

                            Close

                        </button>

                    </div>

                </div>

            </div>

        </div>

    @endforeach

@endif

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Analytics Charts -->
<script>
document.addEventListener('DOMContentLoaded', function () {

    const monthlyCanvas = document.getElementById('monthlyRegistrationChart');
    const genderCanvas = document.getElementById('genderChart');
    const studentStatusCanvas = document.getElementById('studentStatusChart');
    const accountStatusCanvas = document.getElementById('accountStatusChart');

    // Monthly Registration Chart
    if (monthlyCanvas) {

        new Chart(monthlyCanvas, {

            type: 'line',

            data: {

                labels: @json($registrationMonths),

                datasets: [{

                    label: 'Registrations',

                    data: @json($registrationTotals),

                    borderColor: '#06b6d4',
                    backgroundColor: 'rgba(6, 182, 212, 0.15)',

                    fill: true,
                    tension: 0.4,
                    borderWidth: 3,
                    pointRadius: 5,
                    pointBackgroundColor: '#06b6d4'

                }]

            },

            options: {

                responsive: true,
                maintainAspectRatio: false,

                scales: {

                    y: {

                        beginAtZero: true,

                        ticks: {
                            precision: 0
                        }

                    }

                }

            }

        });

    }

    // Gender Distribution Chart
    if (genderCanvas) {

        new Chart(genderCanvas, {

            type: 'doughnut',

            data: {

                labels: ['Male', 'Female'],

                datasets: [{

                    data: [
                        {{ $maleStudents }},
                        {{ $femaleStudents }}
                    ],

                    backgroundColor: ['#06b6d4', '#a78bfa'],
                    borderWidth: 0

                }]

            },

            options: {
                responsive: true,
                maintainAspectRatio: false
            }

        });

    }

    // Student Academic Status Chart
    if (studentStatusCanvas) {

        new Chart(studentStatusCanvas, {

            type: 'doughnut',

            data: {

                labels: @json($studentStatusCounts->pluck('status')->values()),

                datasets: [{

                    data: @json($studentStatusCounts->pluck('total')->values()),

                    backgroundColor: [
                        '#10b981',
                        '#f59e0b',
                        '#ef4444',
                        '#8b5cf6'
                    ],

                    borderWidth: 0

                }]

            },

            options: {
                responsive: true,
                maintainAspectRatio: false
            }

        });

    }

    // Student Account Status Chart
    if (accountStatusCanvas) {

        new Chart(accountStatusCanvas, {

            type: 'doughnut',

            data: {

                labels: @json($accountStatusCounts->pluck('status')->values()),

                datasets: [{

                    data: @json($accountStatusCounts->pluck('total')->values()),

                    backgroundColor: [
                        '#f59e0b',
                        '#10b981',
                        '#ef4444'
                    ],

                    borderWidth: 0

                }]

            },

            options: {
                responsive: true,
                maintainAspectRatio: false
            }

        });

    }

});
</script>

<!-- Dark / Light Theme Toggle -->
<script>
document.addEventListener('DOMContentLoaded', function () {

    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const themeText = document.getElementById('themeText');

    if (!themeToggle || !themeIcon || !themeText) {
        return;
    }

    // Apply selected theme
    function applyTheme(theme) {

        document.body.setAttribute('data-theme', theme);

        if (theme === 'light') {

            themeIcon.textContent = '☾';
            themeText.textContent = 'Dark Mode';

        } else {

            themeIcon.textContent = '☀';
            themeText.textContent = 'Light Mode';

        }

    }

    // Load saved theme
    const savedTheme = localStorage.getItem('studenthub-theme') || 'dark';

    applyTheme(savedTheme);

    // Toggle theme
    themeToggle.addEventListener('click', function () {

        const currentTheme = document.body.getAttribute('data-theme');

        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

        localStorage.setItem('studenthub-theme', newTheme);

        applyTheme(newTheme);

    });

});
</script>

@include('component.script')
