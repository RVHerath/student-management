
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
                <a href="{{ route('faculties.index') }}" class="active">
                    <span>▤</span> Faculty Management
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

        <header class="topbar">

            <div>
                <h1>Add New Faculty</h1>
                <p>Register a new faculty in StudentHub.</p>
            </div>

            <div class="topbar-actions">

                <button type="button"
                        id="themeToggle"
                        class="theme-toggle"
                        aria-label="Toggle theme">

                    <span id="themeIcon">☀</span>
                    <span id="themeText">Light Mode</span>

                </button>

                <a href="{{ route('faculties.index') }}"
                   class="btn btn-outline-secondary">
                    Back to Faculties
                </a>

            </div>

        </header>

        @if($errors->any())
            <div class="alert alert-danger">
                <strong>Please correct the following errors:</strong>

                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Create Faculty Form -->
        <section class="student-section">

            <div class="section-header">
                <div>
                    <h2>Faculty Information</h2>
                    <p>Enter the details of the new faculty.</p>
                </div>
            </div>

            <form action="{{ route('faculties.store') }}"
                  method="POST">

                @csrf

                <div class="row g-3">

                    <!-- Faculty Name -->
                    <div class="col-md-6">

                        <label for="name" class="form-label">
                            Faculty Name <span class="text-danger">*</span>
                        </label>

                        <input type="text"
                               name="name"
                               id="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name') }}"
                               placeholder="e.g. Faculty of Computing"
                               maxlength="255"
                               required>

                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                    </div>

                    <!-- Faculty Code -->
                    <div class="col-md-6">

                        <label for="code" class="form-label">
                            Faculty Code <span class="text-danger">*</span>
                        </label>

                        <input type="text"
                               name="code"
                               id="code"
                               class="form-control @error('code') is-invalid @enderror"
                               value="{{ old('code') }}"
                               placeholder="e.g. FOC"
                               maxlength="20"
                               required>

                        @error('code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                    </div>

                    <!-- Description -->
                    <div class="col-12">

                        <label for="description" class="form-label">
                            Description
                        </label>

                        <textarea name="description"
                                  id="description"
                                  rows="4"
                                  class="form-control @error('description') is-invalid @enderror"
                                  placeholder="Enter faculty description...">{{ old('description') }}</textarea>

                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                    </div>

                    <!-- Status -->
                    <div class="col-md-6">

                        <label for="status" class="form-label">
                            Status <span class="text-danger">*</span>
                        </label>

                        <select name="status"
                                id="status"
                                class="form-select @error('status') is-invalid @enderror"
                                required>

                            <option value="active"
                                {{ old('status', 'active') === 'active' ? 'selected' : '' }}>
                                Active
                            </option>

                            <option value="inactive"
                                {{ old('status') === 'inactive' ? 'selected' : '' }}>
                                Inactive
                            </option>

                        </select>

                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                    </div>

                </div>

                <hr class="my-4">

                <div class="d-flex gap-2 flex-wrap">

                    <button type="submit" class="btn btn-primary">
                        Save Faculty
                    </button>

                    <a href="{{ route('faculties.index') }}"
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
