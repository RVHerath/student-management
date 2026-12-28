
@include('component.head')

<div class="dashboard-wrapper module-dashboard-layout">

    <!-- Sidebar -->
    @include('components.sidebar')

    <!-- Main Content -->
    <main class="main-content">

        <!-- Topbar -->
        <header class="topbar">

            <div>
                <h1>Add Degree Program</h1>
                <p>Create a new university degree program.</p>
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

        <!-- Create Form -->
        <section class="student-section">

            <div class="section-header">

                <div>
                    <h2>Degree Program Information</h2>
                    <p>Enter the degree program details below.</p>
                </div>

            </div>

            <form action="{{ route('degree-programs.store') }}"
                  method="POST">

                @csrf

                <!-- Department -->
                <div class="mb-4">

                    <label for="department_id" class="form-label">
                        Department <span class="text-danger">*</span>
                    </label>

                    <select name="department_id"
                            id="department_id"
                            class="form-select @error('department_id') is-invalid @enderror"
                            required>

                        <option value="">Select Department</option>

                        @foreach($departments as $department)

                            <option value="{{ $department->id }}"
                                {{ old('department_id') == $department->id ? 'selected' : '' }}>

                                {{ $department->name }} ({{ $department->code }})

                            </option>

                        @endforeach

                    </select>

                    @error('department_id')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                    <small class="text-muted">
                        Select the department responsible for this degree program.
                    </small>

                </div>

                <!-- Program Name -->
                <div class="mb-4">

                    <label for="name" class="form-label">
                        Degree Program Name <span class="text-danger">*</span>
                    </label>

                    <input type="text"
                           name="name"
                           id="name"
                           value="{{ old('name') }}"
                           class="form-control @error('name') is-invalid @enderror"
                           placeholder="Example: BSc (Hons) in Software Engineering"
                           maxlength="255"
                           required>

                    @error('name')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                <!-- Program Code -->
                <div class="mb-4">

                    <label for="code" class="form-label">
                        Program Code <span class="text-danger">*</span>
                    </label>

                    <input type="text"
                           name="code"
                           id="code"
                           value="{{ old('code') }}"
                           class="form-control @error('code') is-invalid @enderror"
                           placeholder="Example: BSCSE"
                           maxlength="20"
                           required>

                    @error('code')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                    <small class="text-muted">
                        Every degree program must have a unique code.
                    </small>

                </div>

                <!-- Duration -->
                <div class="mb-4">

                    <label for="duration_years" class="form-label">
                        Duration (Years) <span class="text-danger">*</span>
                    </label>

                    <input type="number"
                           name="duration_years"
                           id="duration_years"
                           value="{{ old('duration_years', 4) }}"
                           class="form-control @error('duration_years') is-invalid @enderror"
                           min="1"
                           max="10"
                           required>

                    @error('duration_years')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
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
                              class="form-control @error('description') is-invalid @enderror"
                              placeholder="Enter degree program description...">{{ old('description') }}</textarea>

                    @error('description')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                <!-- Status -->
                <div class="mb-4">

                    <label for="status" class="form-label">
                        Program Status <span class="text-danger">*</span>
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
                        Create Degree Program
                    </button>

                    <a href="{{ route('degree-programs.index') }}"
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


</body>
</html>
