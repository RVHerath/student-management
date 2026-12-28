
@include('component.head')

<div class="dashboard-wrapper module-dashboard-layout">

    <!-- Sidebar -->
    @include('components.sidebar')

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

                @include('components.dashboard-header-actions')

                <a href="{{ route('faculties.index') }}"
                   class="btn btn-outline-secondary">
                    Back to Faculties
                </a>

            </div>

        </header>

        <section class="campus-module-hero" style="background-image:url('{{ asset('assets/images/campus/faculty-campus.jpg') }}')">
            <div>
                <span class="campus-module-kicker">StudentHub · Faculty services</span>
                <h2>Build your academic community.</h2>
                <p>Add a faculty and connect it to your university's academic structure.</p>
            </div>
        </section>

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
                  method="POST"
                  enctype="multipart/form-data">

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
                               placeholder="Enter a unique faculty code"
                               maxlength="20"
                               required>

                        <div class="form-text">Each faculty must have a different code. If this faculty already exists, edit it from the Faculties list.</div>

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

                    <div class="col-md-6">
                        <label for="dean_name" class="form-label">Dean / Head</label>
                        <input type="text" name="dean_name" id="dean_name"
                               class="form-control @error('dean_name') is-invalid @enderror"
                               value="{{ old('dean_name') }}" maxlength="255"
                               placeholder="Faculty Dean or Head">
                        @error('dean_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label">Faculty Email</label>
                        <input type="email" name="email" id="email"
                               class="form-control @error('email') is-invalid @enderror"
                               value="{{ old('email') }}" maxlength="255"
                               placeholder="faculty@example.com">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="phone" class="form-label">Phone</label>
                        <input type="text" name="phone" id="phone"
                               class="form-control @error('phone') is-invalid @enderror"
                               value="{{ old('phone') }}" maxlength="30"
                               placeholder="+94 ...">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="logo" class="form-label">Faculty Logo</label>
                        <input type="file" name="logo" id="logo"
                               class="form-control @error('logo') is-invalid @enderror"
                               accept=".jpg,.jpeg,.png,.webp">
                        @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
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


</body>
</html>
