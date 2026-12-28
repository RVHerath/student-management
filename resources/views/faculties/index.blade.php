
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

        <!-- Faculty Statistics -->
        <section class="stats-container">

            <div class="stat-card">
                <div class="stat-icon blue"><x-ui-icon name="building" /></div>
                <div>
                    <p>Total Faculties</p>
                    <h2>{{ $stats['total'] }}</h2>
                    <small>All registered faculties</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon green"><x-ui-icon name="check" /></div>
                <div>
                    <p>Active Faculties</p>
                    <h2>{{ $stats['active'] }}</h2>
                    <small>Currently active faculties</small>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon purple"><x-ui-icon name="document" /></div>
                <div>
                    <p>Inactive Faculties</p>
                    <h2>{{ $stats['inactive'] }}</h2>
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
                @if(auth()->user()->hasPermission('faculties.manage'))
                    <a href="{{ route('faculties.export', request()->only(['search', 'status'])) }}"
                       class="btn btn-outline-secondary">
                        Export CSV
                    </a>
                @endif
            </div>

            <form method="GET" action="{{ route('faculties.index') }}" class="row g-2 mb-3">
                <div class="col-md-5">
                    <input type="search" name="search" class="form-control"
                           value="{{ request('search') }}"
                           placeholder="Search name, code, dean, email or phone">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">All statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="sort" class="form-select">
                        <option value="latest" @selected(request('sort', 'latest') === 'latest')>Newest first</option>
                        <option value="oldest" @selected(request('sort') === 'oldest')>Oldest first</option>
                        <option value="name" @selected(request('sort') === 'name')>Name A-Z</option>
                        <option value="code" @selected(request('sort') === 'code')>Faculty code</option>
                        <option value="status" @selected(request('sort') === 'status')>Status</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100">Go</button>
                </div>
            </form>

            <div class="table-responsive">

                <table class="table student-table">

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Faculty Name</th>
                            <th>Faculty Code</th>
                            <th>Dean</th>
                            <th>Departments</th>
                            <th>Students</th>
                            <th>Teachers</th>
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
                                    <strong>
                                        @if($faculty->logo)
                                            <img src="{{ asset('storage/' . $faculty->logo) }}" alt=""
                                                 style="height:32px;width:32px;object-fit:cover;border-radius:6px;margin-right:6px;">
                                        @endif
                                        <a href="{{ route('faculties.show', $faculty->id) }}">{{ $faculty->name }}</a>
                                    </strong>
                                </td>

                                <td>
                                    <span class="student-id">
                                        {{ $faculty->code }}
                                    </span>
                                </td>

                                <td>
                                    {{ $faculty->dean_name ?: 'Not assigned' }}
                                </td>
                                <td>{{ $faculty->departments_count }}</td>
                                <td>{{ $faculty->student_count }}</td>
                                <td>{{ $faculty->teacher_count }}</td>

                                <td>
                                    @if($faculty->status === 'active')
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>

                                @if(auth()->user()->hasPermission('faculties.manage'))
                                    <td>
                                        <a href="{{ route('faculties.show', $faculty->id) }}"
                                           class="btn btn-sm btn-outline-secondary">View</a>
                                        <a href="{{ route('faculties.edit', $faculty->id) }}"
                                           class="btn btn-sm btn-outline-primary">
                                            Edit
                                        </a>
                                        <form action="{{ route('faculties.toggle-status', $faculty->id) }}"
                                              method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="btn btn-sm {{ $faculty->status === 'active' ? 'btn-outline-warning' : 'btn-outline-success' }}">
                                                {{ $faculty->status === 'active' ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                        <form action="{{ route('faculties.destroy', $faculty->id) }}"
                                              method="POST" class="d-inline"
                                              onsubmit="return confirm('Delete this faculty?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    </td>
                                @endif

                            </tr>

                        @empty

                            <tr>
                                <td colspan="{{ auth()->user()->hasPermission('faculties.manage') ? 10 : 9 }}"
                                    class="text-center py-4">
                                    No faculties have been registered yet.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            <div class="module-pagination mt-3">
                {{ $faculties->links() }}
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
