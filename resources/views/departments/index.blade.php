
@include('component.head')

<div class="dashboard-wrapper module-dashboard-layout">

    <!-- Sidebar -->

    @include('components.sidebar')

    <!-- Main Content -->
    <main class="main-content">

        <!-- Topbar -->
        <header class="topbar">

            <div>
                <h1>Department Management</h1>

                <p>
                    Manage university departments and their faculties.
                </p>
            </div>

            <div class="topbar-actions">

                <button type="button"
                        id="themeToggle"
                        class="theme-toggle"
                        aria-label="Toggle theme">

                    <span id="themeIcon">☀</span>
                    <span id="themeText">Light Mode</span>

                </button>

                @include('components.dashboard-header-actions')

                @if(auth()->user()->hasPermission('departments.manage'))
                    <a href="{{ route('departments.create') }}"
                       class="btn btn-primary">

                        + Add Department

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

        <!-- Error Messages -->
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

        <!-- Statistics -->
        <section class="stats-container">

            <div class="stat-card">

                <div class="stat-icon blue"><x-ui-icon name="sitemap" /></div>

                <div>
                    <p>Total Departments</p>
                    <h2>{{ $totalDepartments }}</h2>
                    <small>All university departments</small>
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon green"><x-ui-icon name="check" /></div>

                <div>
                    <p>Active Departments</p>
                    <h2>{{ $activeDepartments }}</h2>
                    <small>Currently active departments</small>
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon purple"><x-ui-icon name="document" /></div>

                <div>
                    <p>Inactive Departments</p>
                    <h2>{{ $inactiveDepartments }}</h2>
                    <small>Currently inactive departments</small>
                </div>

            </div>

        </section>

        <!-- Department Management -->
        <section class="student-section">

            <div class="section-header">

                <div>
                    <h2>All Departments</h2>

                    <p>
                        View and manage departments under university faculties.
                    </p>
                </div>

            </div>

            <!-- Department Table -->
            <div class="table-responsive">

                <table class="table student-table">

                    <thead>

                        <tr>
                            <th>#</th>
                            <th>Department Name</th>
                            <th>Department Code</th>
                            <th>Faculty</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                        @forelse($departments as $department)

                            <tr>

                                <td>
                                    {{ $loop->iteration }}
                                </td>

                                <td>
                                    <strong>
                                        {{ $department->name }}
                                    </strong>
                                </td>

                                <td>
                                    <span class="student-id">
                                        {{ $department->code }}
                                    </span>
                                </td>

                                <td>
                                    {{ $department->faculty->name ?? 'N/A' }}
                                </td>

                                <td>

                                    @if($department->status === 'active')

                                        <span class="badge bg-success">
                                            Active
                                        </span>

                                    @else

                                        <span class="badge bg-secondary">
                                            Inactive
                                        </span>

                                    @endif

                                </td>

                                <td>

                                    @if(auth()->user()->hasPermission('departments.manage'))

                                        <a href="{{ route('departments.edit', $department->id) }}"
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

                                <td colspan="6" class="empty-message">
                                    No departments found. Create your first department.
                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </section>

        <!-- Footer -->
        <footer class="dashboard-footer">
            StudentHub Management System &copy; {{ date('Y') }}
        </footer>

    </main>

</div>

<!-- JavaScript -->
@include('component.script')


</body>
</html>
