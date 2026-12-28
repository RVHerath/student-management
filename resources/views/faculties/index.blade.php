
@include('component.head')

<div class="dashboard-wrapper module-dashboard-layout">

    <!-- Sidebar -->
    @include('components.sidebar')

    <!-- Main Content -->
    <main class="main-content">

        <!-- Topbar -->
        <header class="topbar">

            <div>
                <h1>Faculty Management</h1>
                <p>View and manage university faculties.</p>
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

                @if(auth()->user()->hasPermission('faculties.manage'))
                    <a href="{{ route('faculties.create') }}"
                       class="btn btn-primary">
                        + Add Faculty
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

        <section class="campus-module-hero" style="background-image:url('{{ asset('assets/images/campus/faculty-campus.jpg') }}')">
            <div>
                <span class="campus-module-kicker">Academic excellence starts here</span>
                <h2>Discover the faculties shaping tomorrow.</h2>
                <p>Manage your university's academic communities from one connected workspace.</p>
            </div>
        </section>

        <!-- Faculty Statistics -->
        <section class="stats-container">

            <div class="stat-card">
                <div class="stat-icon blue"><x-ui-icon name="building" /></div>
                <div>
                    <p>Total Faculties</p>
                    <h2>{{ $faculties->count() }}</h2>
                    <small>All registered faculties</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon green"><x-ui-icon name="check" /></div>
                <div>
                    <p>Active Faculties</p>
                    <h2>{{ $faculties->where('status', 'active')->count() }}</h2>
                    <small>Currently active faculties</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon purple"><x-ui-icon name="document" /></div>
                <div>
                    <p>Inactive Faculties</p>
                    <h2>{{ $faculties->where('status', 'inactive')->count() }}</h2>
                    <small>Currently inactive faculties</small>
                </div>
            </div>

        </section>

        <!-- Faculty Table -->
        <section class="student-section">

            <div class="section-header">
                <div>
                    <h2>All Faculties</h2>
                    <p>University faculty directory.</p>
                </div>
            </div>

            <div class="table-responsive">

                <table class="table student-table">

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Faculty Name</th>
                            <th>Faculty Code</th>
                            <th>Description</th>
                            <th>Status</th>
                            @if(auth()->user()->hasPermission('faculties.manage'))
                                <th>Actions</th>
                            @endif
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($faculties as $faculty)

                            <tr>

                                <td>{{ $loop->iteration }}</td>

                                <td>
                                    <strong>{{ $faculty->name }}</strong>
                                </td>

                                <td>
                                    <span class="student-id">
                                        {{ $faculty->code }}
                                    </span>
                                </td>

                                <td>
                                    {{ $faculty->description ?: 'No description' }}
                                </td>

                                <td>
                                    @if($faculty->status === 'active')
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>

                                @if(auth()->user()->hasPermission('faculties.manage'))
                                    <td>
                                        <a href="{{ route('faculties.edit', $faculty->id) }}"
                                           class="btn btn-sm btn-outline-primary">
                                            Edit
                                        </a>
                                    </td>
                                @endif

                            </tr>

                        @empty

                            <tr>
                                <td colspan="{{ auth()->user()->hasPermission('faculties.manage') ? 6 : 5 }}"
                                    class="text-center py-4">
                                    No faculties have been registered yet.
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
