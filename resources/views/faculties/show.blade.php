@include('component.head')

<div class="dashboard-wrapper module-dashboard-layout">
    @include('components.sidebar')

    <main class="main-content">
        <header class="topbar">
            <div>
                <h1>{{ $faculty->name }}</h1>
                <p>Faculty details and activity history.</p>
            </div>
            <div class="topbar-actions">
                @include('components.dashboard-header-actions')
                <a href="{{ route('faculties.index') }}" class="btn btn-outline-secondary">Back to Faculties</a>
            </div>
        </header>

        <section class="student-section">
            <div class="section-header">
                <div>
                    <h2>Faculty Overview</h2>
                    <p>Code: {{ $faculty->code }}</p>
                </div>
                @if(auth()->user()->hasPermission('faculties.manage'))
                    <a href="{{ route('faculties.edit', $faculty->id) }}" class="btn btn-primary">Edit Faculty</a>
                @endif
            </div>

            <div class="row g-3">
                <div class="col-md-3">
                    @if($faculty->logo)
                        <img src="{{ asset('storage/' . $faculty->logo) }}" alt="{{ $faculty->name }}"
                             class="img-fluid rounded border">
                    @else
                        <div class="stat-card"><div><p>Faculty Logo</p><h2>—</h2></div></div>
                    @endif
                </div>
                <div class="col-md-9">
                    <div class="row g-3">
                        <div class="col-md-4"><div class="stat-card"><div><p>Departments</p><h2>{{ $faculty->departments_count }}</h2></div></div></div>
                        <div class="col-md-4"><div class="stat-card"><div><p>Students</p><h2>{{ $faculty->student_count }}</h2></div></div></div>
                        <div class="col-md-4"><div class="stat-card"><div><p>Teachers</p><h2>{{ $faculty->teacher_count }}</h2></div></div></div>
                        <div class="col-md-6"><strong>Status</strong><p><span class="badge {{ $faculty->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($faculty->status) }}</span></p></div>
                        <div class="col-md-6"><strong>Dean / Head</strong><p>{{ $faculty->dean_name ?: 'Not assigned' }}</p></div>
                        <div class="col-md-6"><strong>Email</strong><p>{{ $faculty->email ?: 'Not provided' }}</p></div>
                        <div class="col-md-6"><strong>Phone</strong><p>{{ $faculty->phone ?: 'Not provided' }}</p></div>
                        <div class="col-12"><strong>Description</strong><p>{{ $faculty->description ?: 'No description' }}</p></div>
                        <div class="col-md-6"><strong>Created</strong><p>{{ $faculty->created_at?->format('Y-m-d H:i') ?: '—' }}</p></div>
                        <div class="col-md-6"><strong>Last Updated</strong><p>{{ $faculty->updated_at?->format('Y-m-d H:i') ?: '—' }}</p></div>
                    </div>
                </div>
            </div>
        </section>

        <section class="student-section">
            <div class="section-header">
                <div><h2>Activity History</h2><p>Recent changes to this faculty.</p></div>
            </div>
            <div class="table-responsive">
                <table class="table student-table">
                    <thead><tr><th>Date</th><th>User</th><th>Action</th></tr></thead>
                    <tbody>
                        @forelse($faculty->audits as $audit)
                            <tr>
                                <td>{{ $audit->created_at->format('Y-m-d H:i') }}</td>
                                <td>{{ $audit->user?->name ?: 'System' }}</td>
                                <td>{{ ucfirst(str_replace('_', ' ', $audit->action)) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center py-3">No activity recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <footer class="dashboard-footer">StudentHub Management System &copy; {{ date('Y') }}</footer>
    </main>
</div>

@include('component.script')
