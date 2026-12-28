@extends('layouts.app')

@section('title', 'Roles & Permissions')
@section('page-title', 'Roles & Permissions')
@section('page-description', 'Review role access and manage permissions for each role.')

@section('content')
    <div class="alert alert-info" role="note">
        Only Super Admin accounts can view and manage role permissions.
    </div>

    <div class="row g-3">
        @foreach($roles as $role)
            <div class="col-12 col-md-6 col-xl-4">
                <section class="student-section module-panel h-100 d-flex flex-column">
                    <div class="section-header mb-3">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <div>
                                <h2>{{ $role->name }}</h2>
                                <p class="mb-1">{{ $role->description }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-3 small text-secondary mb-3">
                        <span>{{ $role->permissions_count }} permissions</span>
                        <span>{{ $role->users_count }} accounts</span>
                    </div>

                    <div class="mt-auto">
                        <a href="{{ route('roles.permissions.edit', $role) }}" class="btn btn-primary">
                            Manage permissions
                        </a>
                    </div>
                </section>
            </div>
        @endforeach
    </div>
@endsection
