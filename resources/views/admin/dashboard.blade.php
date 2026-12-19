
@include('component.head')

<div class="dashboard-wrapper module-dashboard-layout admin-dashboard-layout">

    @include('components.sidebar')

    <!-- Main Content -->
    <main class="main-content">

        <!-- Topbar -->
        <header class="topbar">
            <button type="button" class="mobile-nav-toggle" aria-label="Open navigation" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>

            <div>
                <h1>Dashboard</h1>
                <p>Welcome back, {{ auth()->user()->name }}!</p>
            </div>

            <form action="{{ route('dashboard') }}" method="GET" class="dashboard-search" id="dashboardPageSearch" role="search">
                <x-ui-icon name="search" />
                <input type="search" id="dashboardPageSearchInput"
                       placeholder="Search pages (e.g. Student Account Approvals)"
                       aria-label="Search pages"
                       aria-controls="dashboardPageSearchResults"
                       aria-expanded="false"
                       autocomplete="off">
                <button type="submit" class="dashboard-page-search-button">Search</button>
                <div id="dashboardPageSearchResults" class="dashboard-page-search-results" hidden></div>
            </form>

            <div class="topbar-actions">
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
                        + Add Student
                    </a>
                @endif
            </div>

        </header>

        <!-- Visual welcome banner -->
        <section class="dashboard-hero" aria-label="StudentHub welcome">
            <div class="dashboard-hero-copy">
                <span class="hero-kicker">YOUR UNIVERSITY, CONNECTED</span>
                <h2>Everything your campus needs,<br>in one place.</h2>
                <p>Stay on top of student records, academic activity and university services.</p>
                <a href="#students" class="hero-link">Explore student records <span aria-hidden="true">→</span></a>
            </div>
            <div class="hero-decoration" aria-hidden="true">
                <span class="hero-orbit hero-orbit-one"></span>
                <span class="hero-orbit hero-orbit-two"></span>
                <span class="hero-mark">SH</span>
            </div>
        </section>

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

        <!-- University overview -->
        <section class="stats-container">
            <div class="stat-card">
                <div class="stat-icon blue"><x-ui-icon name="users" /></div>
                <div>
                    <p>Total Students</p>
                    <h2>{{ number_format($totalStudents) }}</h2>
                    <small>All registered students</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon green"><x-ui-icon name="check" /></div>
                <div>
                    <p>Active Students</p>
                    <h2>{{ number_format($activeStudents) }}</h2>
                    <small>Currently enrolled</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon purple"><x-ui-icon name="building" /></div>
                <div>
                    <p>Departments</p>
                    <h2>{{ number_format($departmentCount) }}</h2>
                    <small>Academic departments</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon orange"><x-ui-icon name="graduation-cap" /></div>
                <div>
                    <p>Degree Programs</p>
                    <h2>{{ number_format($degreeProgramCount) }}</h2>
                    <small>Available programs</small>
                </div>
            </div>
        </section>

        <!-- Registration analytics and recent students -->
        <section class="analytics-section">
            <div class="dashboard-panels-grid">
                <div class="analytics-card monthly-chart-card">
                    <div class="dashboard-panel-heading">
                        <div>
                            <h3><x-ui-icon name="chart" /> Student Enrollment Trend</h3>
                            <p>New student registrations over the last six months.</p>
                        </div>
                        <span class="dashboard-period">Last 6 months</span>
                    </div>
                    <div class="chart-container">
                        <canvas id="monthlyRegistrationChart"></canvas>
                    </div>
                </div>

                <div class="analytics-card recent-registrations-card">
                    <div class="dashboard-panel-heading">
                        <div>
                            <h3><x-ui-icon name="users" /> Recent Student Registrations</h3>
                            <p>The latest student profiles added to StudentHub.</p>
                        </div>
                        @if(auth()->user()->hasPermission('students.view'))
                            <a class="dashboard-view-all" href="#students">View all <span aria-hidden="true">→</span></a>
                        @endif
                    </div>
                    <div class="table-responsive">
                        <table class="table dashboard-recent-table">
                            <thead>
                                <tr>
                                    <th>Reg. No</th>
                                    <th>Name</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentStudents as $student)
                                    <tr>
                                        <td>{{ $student->reg_no }}</td>
                                        <td>{{ $student->user->name ?? $student->name ?? 'N/A' }}</td>
                                        <td><span class="dashboard-status {{ $student->status === 'active' ? 'is-active' : ($student->status === 'withdrawn' ? 'is-inactive' : 'is-pending') }}">{{ ucfirst($student->status) }}</span></td>
                                        <td>{{ $student->created_at?->format('M d, Y') ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center">No student registrations yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Student insights -->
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

        <!-- Quick actions and account overview -->
        <section class="dashboard-tools-grid" aria-label="Dashboard tools">
            <div class="analytics-card quick-actions-card">
                <div class="dashboard-panel-heading">
                    <div>
                        <h3><x-ui-icon name="bolt" /> Quick Actions</h3>
                        <p>Shortcuts to common university tasks.</p>
                    </div>
                </div>
                <div class="quick-actions-list">
                    @if(auth()->user()->hasPermission('students.create'))
                        <a class="quick-action action-teal" href="{{ route('student.register') }}">
                            <x-ui-icon name="user-plus" /><strong>Add Student</strong><small>Create a new student record</small>
                        </a>
                    @endif
                    @if(auth()->user()->hasPermission('courses.view'))
                        <a class="quick-action action-blue" href="{{ route('courses.index') }}">
                            <x-ui-icon name="book" /><strong>Manage Courses</strong><small>View and manage courses</small>
                        </a>
                    @endif
                    @if(auth()->user()->hasPermission('timetable.view'))
                        <a class="quick-action action-purple" href="{{ route('timetable.index') }}">
                            <x-ui-icon name="calendar" /><strong>View Timetable</strong><small>Check the class timetable</small>
                        </a>
                    @endif
                    @if(auth()->user()->hasPermission('reports.view'))
                        <a class="quick-action action-green" href="{{ route('reports.index') }}">
                            <x-ui-icon name="chart" /><strong>View Reports</strong><small>Explore academic reports</small>
                        </a>
                    @endif
                </div>
            </div>

            <div class="analytics-card account-overview-card">
                <div class="dashboard-panel-heading">
                    <div>
                        <h3><x-ui-icon name="clock" /> Student Account Overview</h3>
                        <p>Account access across linked student profiles.</p>
                    </div>
                    @if(auth()->user()->hasPermission('students.update'))
                        <a class="dashboard-view-all" href="{{ route('student-accounts.pending') }}">Review <span aria-hidden="true">→</span></a>
                    @endif
                </div>
                <div class="account-overview-list">
                    <div><span class="account-status-dot is-active"></span><span>Active accounts</span><strong>{{ number_format($activeStudentAccounts) }}</strong></div>
                    <div><span class="account-status-dot is-pending"></span><span>Pending approval</span><strong>{{ number_format($pendingStudentAccounts) }}</strong></div>
                    <div><span class="account-status-dot is-inactive"></span><span>Inactive accounts</span><strong>{{ number_format($inactiveStudentAccounts) }}</strong></div>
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
                <form action="{{ route('dashboard') }}#students"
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
                                                {{ strtoupper(substr($student->user->name ?? $student->name ?? 'N', 0, 1)) }}
                                            </div>

                                            <strong>
                                                {{ $student->user->name ?? $student->name ?? 'N/A' }}
                                            </strong>

                                        </div>

                                    </td>

                                    <!-- Email -->
                                    <td>
                                        {{ $student->user->email ?? $student->email ?? 'N/A' }}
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
                                                      class="delete-student-form d-inline">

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
                            {{ $student->user->name ?? $student->name ?? 'N/A' }}
                        </p>

                        <p>
                            <strong>Email:</strong>
                            {{ $student->user->email ?? $student->email ?? 'N/A' }}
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


<!-- ========================================
     ANALYTICS DATA BRIDGE
======================================== -->

@php
    $studentHubAnalytics = [
        'registrationMonths' => $registrationMonths,
        'registrationTotals' => $registrationTotals,
        'maleStudents' => $maleStudents,
        'femaleStudents' => $femaleStudents,
        'studentStatusLabels' => $studentStatusCounts->pluck('status')->values(),
        'studentStatusTotals' => $studentStatusCounts->pluck('total')->values(),
        'accountStatusLabels' => $accountStatusCounts->pluck('status')->values(),
        'accountStatusTotals' => $accountStatusCounts->pluck('total')->values(),
    ];
@endphp
<script type="application/json" id="studentHubAnalytics">{!! json_encode($studentHubAnalytics, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>


<!-- ========================================
     JAVASCRIPT FILES
======================================== -->

@include('component.script')

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- StudentHub Analytics JavaScript -->
<script src="{{ asset('assets/pages/admin/dashboard/js/analytics.js') }}"></script>

<script src="{{ asset('assets/js/shared/page-search.js') }}"></script>
</body>
</html>
