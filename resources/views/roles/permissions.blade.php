@extends('layouts.app')

@section('title', 'Manage Role Permissions')
@section('page-title', 'Manage '.$role->name)
@section('page-description', 'Choose the permissions granted to this role.')

@section('page-action')
    <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">Back to roles</a>
@endsection

@section('content')
    <section class="student-section module-panel">
        <form action="{{ route('roles.permissions.update', $role) }}" method="POST">
            @csrf
            @method('PUT')

            @error('permissions')
                <div class="alert alert-danger" role="alert">{{ $message }}</div>
            @enderror
            @error('permissions.*')
                <div class="alert alert-danger" role="alert">{{ $message }}</div>
            @enderror

            <div class="row g-3">
                @foreach($permissionGroups as $group => $permissions)
                    <div class="col-12 col-md-6 col-xl-4">
                        <fieldset class="module-panel h-100 p-3">
                            <legend class="section-header h6 mb-3">{{ $group }}</legend>
                            <div class="d-grid gap-2">
                                @foreach($permissions as $permission)
                                    <label class="form-check d-flex align-items-start gap-2 mb-0">
                                        <input
                                            class="form-check-input mt-1"
                                            type="checkbox"
                                            name="permissions[]"
                                            value="{{ $permission->id }}"
                                            @checked($role->permissions->contains('id', $permission->id))
                                        >
                                        <span class="form-check-label">
                                            <strong class="d-block">{{ $permission->name }}</strong>
                                            <small class="text-secondary">{{ $permission->description ?: $permission->slug }}</small>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    </div>
                @endforeach
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary">Save permissions</button>
                <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </section>
@endsection
