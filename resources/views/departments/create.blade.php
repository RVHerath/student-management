
@include('component.head')

<div class="dashboard-wrapper module-dashboard-layout">

    <!-- Sidebar -->
    @include('components.sidebar')

    <!-- Main Content -->
    <main class="main-content">

        <!-- Topbar -->
        <header class="topbar">

            <div>
                <h1>Add New Department</h1>

                <p>
                    Create a department and assign it to a faculty.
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

        <!-- Department Form -->
        <section class="student-section">

            <div class="section-header">

                <div>
                    <h2>Department Information</h2>

                    <p>
                        Enter the department details below.
                    </p>
                </div>

            </div>

            <form action="{{ route('departments.store') }}"
                  method="POST">

                @csrf

                <!-- Faculty Selection -->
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
                                {{ old('faculty_id') == $faculty->id ? 'selected' : '' }}>

                                {{ $faculty->name }} ({{ $faculty->code }})

                            </option>

                        @endforeach

                    </select>

                    @error('faculty_id')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                    <small class="text-muted">
                        Select the faculty to which this department belongs.
                    </small>

                </div>

                <!-- Department Name -->
                <div class="mb-4">

                    <label for="name" class="form-label">
                        Department Name <span class="text-danger">*</span>
                    </label>

                    <input type="text"
                           name="name"
                           id="name"
                           value="{{ old('name') }}"
                           class="form-control @error('name') is-invalid @enderror"
                           placeholder="Example: Information Technology"
                           maxlength="255"
                           required>

                    @error('name')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                <!-- Department Code -->
                <div class="mb-4">

                    <label for="code" class="form-label">
                        Department Code <span class="text-danger">*</span>
                    </label>

                    <input type="text"
                           name="code"
                           id="code"
                           value="{{ old('code') }}"
                           class="form-control @error('code') is-invalid @enderror"
                           placeholder="Example: IT"
                           maxlength="20"
                           required>

                    @error('code')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                    <small class="text-muted">
                        Each department must have a unique code.
                    </small>

                </div>

                <!-- Description -->
                <div class="mb-4">

                    <label for="description" class="form-label">
                        Description
                    </label>

                    <textarea name="description"
                              id="description"
                              rows="4"
                              class="form-control @error('description') is-invalid @enderror"
                              placeholder="Enter department description...">{{ old('description') }}</textarea>

                    @error('description')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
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
                            {{ old('status', 'active') === 'active' ? 'selected' : '' }}>
                            Active
                        </option>

                        <option value="inactive"
                            {{ old('status') === 'inactive' ? 'selected' : '' }}>
                            Inactive
                        </option>

                    </select>

                    @error('status')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                <!-- Buttons -->
                <div class="d-flex gap-2 flex-wrap">

                    <button type="submit" class="btn btn-primary">
                        Create Department
                    </button>

                    <a href="{{ route('departments.index') }}"
                       class="btn btn-outline-secondary">
                        Cancel
                    </a>

                </div>

            </form>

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
