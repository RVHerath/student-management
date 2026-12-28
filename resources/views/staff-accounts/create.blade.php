@extends('layouts.app')

@section('title', 'Add Staff Member')
@section('page-title', 'Add a staff member')
@section('page-description', 'Create a StudentHub login for an Admin, lecturer or Head of Department. Only Super Admin can create Admin accounts.')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/pages/staff-accounts/create/css/create.css') }}">
@endpush

@section('content')
    <section class="student-section module-panel">
        <div class="section-header">
            <div><h2>Account details</h2><p>Staff verify their email first, then receive a separate secure password setup link.</p></div>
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
                    <legend class="form-label">Choose an account role</legend>
                    <p class="form-hint mb-2">Select the access level this account needs.</p>
                    <div class="staff-role-picker">
                        @foreach($roles as $role)
                            <label class="staff-role-option" for="role_{{ $role->slug }}">
                                <input id="role_{{ $role->slug }}" name="role" type="radio" value="{{ $role->slug }}"
                                       @checked(old('role') === $role->slug) required>
                                <span>
                                    <strong>{{ $role->name }}</strong>
                                    <small>
                                        @if($role->slug === 'lecturer')
                                            Access to assigned courses and teaching tools.
                                        @elseif($role->slug === 'hod')
                                            Access to department-level academic management tools.
                                        @else
                                            University-wide management. Role and permission settings remain Super Admin-only.
                                        @endif
                                    </small>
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

                <div class="col-12 d-flex gap-2 flex-wrap">
                    <button type="submit" class="btn btn-primary">Create account and send verification email</button>
                    <a href="{{ route('staff-accounts.index') }}" class="btn btn-outline-secondary">Back to staff list</a>
                </div>
            </form>
        @endif
    </section>
    <p class="form-hint mt-3">The setup link expires after the configured password-reset period. The staff member sets their own password.</p>
@endsection

@push('scripts')
    <script src="{{ asset('assets/pages/staff-accounts/create/js/create.js') }}"></script>
@endpush
