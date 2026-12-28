@extends('layouts.app')

@section('title', 'My Profile')
@section('page-title', 'My profile')
@section('page-description', 'Manage your personal account details and profile picture.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/pages/profile/css/profile.css') }}">
@endpush

@section('content')
    <div class="profile-page-grid">
        <aside class="profile-summary-card">
            <div class="profile-photo-wrap">
                @if($user->profile_photo_path)
                    <img
                        src="{{ asset('storage/'.$user->profile_photo_path) }}"
                        alt="{{ $user->name }} profile picture"
                        class="profile-photo-large"
                    >
                @else
                    <div class="profile-photo-fallback" aria-hidden="true">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                @endif
            </div>

            <span class="profile-card-kicker">StudentHub account</span>
            <h2>{{ $user->name }}</h2>
            <p class="profile-card-email">{{ $user->email }}</p>

            <div class="profile-account-details">
                <div>
                    <span>Role</span>
                    <strong>{{ $user->roles->pluck('name')->join(', ') ?: 'No role assigned' }}</strong>
                </div>
                @if($user->department)
                    <div>
                        <span>Department</span>
                        <strong>{{ $user->department->name }}</strong>
                    </div>
                @endif
                @if($user->student)
                    <div>
                        <span>Degree program</span>
                        <strong>{{ $user->student->degreeProgram?->name ?? 'Not assigned' }}</strong>
                    </div>
                    <div>
                        <span>Student ID</span>
                        <strong>{{ $user->student->reg_no }}</strong>
                    </div>
                @endif
            </div>
        </aside>

        <section class="student-section module-panel profile-edit-panel">
            <div class="section-header mb-4">
                <div>
                    <h2>Personal details</h2>
                    <p>Update your display name and choose a profile photo for your account.</p>
                </div>
            </div>

            @if($canUpdate)
                <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="name" class="form-label">Full name</label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name', $user->name) }}"
                            class="form-control @error('name') is-invalid @enderror"
                            maxlength="255"
                            autocomplete="name"
                            required
                        >
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input id="email" type="email" value="{{ $user->email }}" class="form-control" readonly>
                        <div class="form-text">Email changes are not available from this page.</div>
                    </div>

                    <div class="mb-3">
                        <label for="profile_photo" class="form-label">Profile picture</label>
                        <input
                            id="profile_photo"
                            name="profile_photo"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            class="form-control @error('profile_photo') is-invalid @enderror"
                        >
                        <div class="form-text">Use a JPG, PNG or WebP image up to 2 MB.</div>
                        @error('profile_photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    @if($user->profile_photo_path)
                        <div class="form-check profile-remove-photo">
                            <input class="form-check-input" type="checkbox" name="remove_photo" value="1" id="remove_photo">
                            <label class="form-check-label" for="remove_photo">Remove my current profile picture</label>
                        </div>
                    @endif

                    <div class="profile-form-actions">
                        <button type="submit" class="btn btn-primary">Save profile</button>
                        <a href="{{ route('password.change') }}" class="btn btn-outline-secondary">Change password</a>
                    </div>
                </form>
            @else
                <div class="alert alert-info mb-0" role="status">
                    Your account can view profile details but cannot edit them.
                </div>
            @endif
        </section>
    </div>
@endsection
