@extends('layouts.app')

@section('title', 'Add Staff Member')
@section('page-title', 'Add a staff member')
@section('page-description', 'Create a StudentHub login for a lecturer or Head of Department.')

@section('content')
    <section class="student-section module-panel">
        <div class="section-header">
            <div><h2>Account details</h2><p>New accounts are ready to use as soon as they are created.</p></div>
        </div>

        @if($roles->isEmpty())
            <div class="alert alert-warning" role="alert">
                Staff roles are missing. Run the database seeders, then try again.
            </div>
        @else
            <form action="{{ route('staff-accounts.store') }}" method="POST" class="row g-4">
                @csrf

                <div class="col-md-6">
                    <label for="name" class="form-label">Full name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}"
                           class="form-control @error('name') is-invalid @enderror" maxlength="255" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label for="email" class="form-label">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}"
                           class="form-control @error('email') is-invalid @enderror" maxlength="255" autocomplete="email" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <fieldset class="col-12">
                    <legend class="form-label">Role</legend>
                    <div class="program-picker">
                        @foreach($roles as $role)
                            <label class="program-option" for="role_{{ $role->slug }}">
                                <input id="role_{{ $role->slug }}" name="role" type="radio" value="{{ $role->slug }}"
                                       @checked(old('role') === $role->slug) required>
                                <span>
                                    <strong>{{ $role->name }}</strong>
                                    <small>{{ $role->slug === 'lecturer' ? 'Access to assigned courses and teaching tools.' : 'Access to academic management tools.' }}</small>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('role')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                </fieldset>

                <div class="col-md-6 department-field" @if(old('role') !== 'hod') hidden @endif>
                    <label for="department_id" class="form-label">Department</label>
                    <select id="department_id" name="department_id" class="form-select @error('department_id') is-invalid @enderror">
                        <option value="">Select department</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) old('department_id') === (string) $department->id)>{{ $department->name }} ({{ $department->code }})</option>
                        @endforeach
                    </select>
                    @error('department_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-12">
                    <div class="section-header mb-0">
                        <div><h2>Sign-in details</h2><p>Set a temporary password to pass to the staff member.</p></div>
                    </div>
                </div>

                <div class="col-md-6">
                    <label for="password" class="form-label">Temporary password</label>
                    <input id="password" name="password" type="password"
                           class="form-control @error('password') is-invalid @enderror"
                           minlength="12" autocomplete="new-password" required>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">At least 12 characters. The staff member will replace it after signing in.</div>
                </div>

                <div class="col-md-6">
                    <label for="password_confirmation" class="form-label">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password"
                           class="form-control" minlength="12" autocomplete="new-password" required>
                </div>

                <div class="col-12 d-flex gap-2 flex-wrap">
                    <button type="submit" class="btn btn-primary">Save staff account</button>
                    <a href="{{ route('staff-accounts.index') }}" class="btn btn-outline-secondary">Back to staff list</a>
                </div>
            </form>
        @endif
    </section>
    <p class="form-hint mt-3">The password is not emailed. Pass it to the staff member directly.</p>
@endsection

@push('scripts')
<script>
document.querySelectorAll('input[name="role"]').forEach(function (roleInput) {
    roleInput.addEventListener('change', function () {
        const departmentField = document.querySelector('.department-field');
        if (!departmentField) return;
        const selected = document.querySelector('input[name="role"]:checked');
        const isHod = selected && selected.value === 'hod';
        departmentField.hidden = !isHod;
        document.getElementById('department_id').required = isHod;
    });
});
</script>
@endpush
