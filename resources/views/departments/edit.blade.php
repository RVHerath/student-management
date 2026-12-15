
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
                <a href="{{ route('departments.index') }}" class="active">
                    <span>▣</span> Department Management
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
                <h1>Edit Department</h1>
                <p>Update department information.</p>
            </div>

            <div class="topbar-actions">

                <button type="button"
                        id="themeToggle"
                        class="theme-toggle"
                        aria-label="Toggle theme">

                    <span id="themeIcon">☀</span>
                    <span id="themeText">Light Mode</span>

                </button>

            </div>

        </header>

        <!-- Validation Errors -->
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

        <!-- Edit Form -->
        <section class="student-section">

            <div class="section-header">
                <div>
                    <h2>Department Information</h2>
                    <p>Update the details below.</p>
                </div>
            </div>

            <form action="{{ route('departments.update', $department->id) }}"
                  method="POST">

                @csrf
                @method('PUT')

                <!-- Faculty -->
                <div class="mb-4">

                    <label for="faculty_id" class="form-label">
                        Faculty <span class="text-danger">*</span>
                    </label>

                    <select name="faculty_id"
                            id="faculty_id"
                            class="form-select @error('faculty_id') is-invalid @enderror"
                            required>

                        <option value="">Select Faculty</option>

                        @foreach($faculties as $faculty)

                            <option value="{{ $faculty->id }}"
                                {{ old('faculty_id', $department->faculty_id) == $faculty->id ? 'selected' : '' }}>

                                {{ $faculty->name }} ({{ $faculty->code }})

                            </option>

                        @endforeach

                    </select>

                    @error('faculty_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                </div>

                <!-- Name -->
                <div class="mb-4">

                    <label for="name" class="form-label">
                        Department Name <span class="text-danger">*</span>
                    </label>

                    <input type="text"
                           name="name"
                           id="name"
                           value="{{ old('name', $department->name) }}"
                           class="form-control @error('name') is-invalid @enderror"
                           maxlength="255"
                           required>

                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                </div>

                <!-- Code -->
                <div class="mb-4">

                    <label for="code" class="form-label">
                        Department Code <span class="text-danger">*</span>
                    </label>

                    <input type="text"
                           name="code"
                           id="code"
                           value="{{ old('code', $department->code) }}"
                           class="form-control @error('code') is-invalid @enderror"
                           maxlength="20"
                           required>

                    @error('code')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                </div>

                <!-- Description -->
                <div class="mb-4">

                    <label for="description" class="form-label">
                        Description
                    </label>

                    <textarea name="description"
                              id="description"
                              rows="4"
                              class="form-control @error('description') is-invalid @enderror">{{ old('description', $department->description) }}</textarea>

                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                </div>

                <!-- Status -->
                <div class="mb-4">

                    <label for="status" class="form-label">
                        Department Status <span class="text-danger">*</span>
                    </label>

                    <select name="status"
                            id="status"
                            class="form-select @error('status') is-invalid @enderror"
                            required>

                        <option value="active"
                            {{ old('status', $department->status) === 'active' ? 'selected' : '' }}>
                            Active
                        </option>

                        <option value="inactive"
                            {{ old('status', $department->status) === 'inactive' ? 'selected' : '' }}>
                            Inactive
                        </option>

                    </select>

                    @error('status')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                </div>

                <!-- Buttons -->
                <div class="d-flex gap-2 flex-wrap">

                    <button type="submit" class="btn btn-primary">
                        Update Department
                    </button>

                    <a href="{{ route('departments.index') }}"
                       class="btn btn-outline-secondary">
                        Cancel
                    </a>

                </div>

            </form>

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
