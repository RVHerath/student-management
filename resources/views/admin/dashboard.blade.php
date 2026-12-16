
@include('component.head')

<div class="dashboard-wrapper">

    @include('components.sidebar')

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
                <div class="stat-icon blue"><x-ui-icon name="users" /></div>
                <div>
                    <p>Total Students</p>
                    <h2>{{ $totalStudents }}</h2>
                    <small>All student records</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon green"><x-ui-icon name="check" /></div>
                <div>
                    <p>Active Students</p>
                    <h2>{{ $activeStudents }}</h2>
                    <small>Currently active students</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon purple"><x-ui-icon name="chart" /></div>
                <div>
                    <p>Withdrawn Students</p>
                    <h2>{{ $withdrawnStudents }}</h2>
                    <small>Students who withdrew</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon blue"><x-ui-icon name="clock" /></div>
                <div>
                    <p>Pending Accounts</p>
                    <h2>{{ $pendingStudentAccounts }}</h2>
                    <small>Awaiting account activation</small>
                    @if(auth()->user()->hasPermission('students.update'))
                        <a href="{{ route('student-accounts.pending') }}" class="btn btn-sm btn-outline-primary mt-2">Review pending accounts</a>
                    @endif
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon purple"><x-ui-icon name="document" /></div>
                <div>
                    <p>Inactive Accounts</p>
                    <h2>{{ $inactiveStudentAccounts }}</h2>
                    <small>Login access disabled</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon green"><x-ui-icon name="user" /></div>
                <div>
                    <p>Male Students</p>
                    <h2>{{ $maleStudents }}</h2>
                    <small>Active male students</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon purple"><x-ui-icon name="user" /></div>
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

</body>
</html>
