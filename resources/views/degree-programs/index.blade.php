
@include('component.head')

<div class="dashboard-wrapper module-dashboard-layout">

    <!-- Sidebar -->
    @include('components.sidebar')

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

                @include('components.dashboard-header-actions')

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
                <div class="stat-icon"><x-ui-icon name="graduation-cap" /></div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <p>Active Programs</p>
                    <h2>{{ $activePrograms }}</h2>
                </div>
                <div class="stat-icon"><x-ui-icon name="check" /></div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <p>Inactive Programs</p>
                    <h2>{{ $inactivePrograms }}</h2>
                </div>
                <div class="stat-icon"><x-ui-icon name="document" /></div>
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


</body>
</html>
