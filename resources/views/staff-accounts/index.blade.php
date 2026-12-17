@extends('layouts.app')

@section('title', 'Staff Accounts')
@section('page-title', 'Staff accounts')
@section('page-description', 'Access for lecturers and Heads of Department.')
@section('page-action')
    <a href="{{ route('staff-accounts.create') }}" class="btn btn-primary px-3"><x-ui-icon name="plus" /> Add staff member</a>
@endsection

@section('content')
    <section class="student-section module-panel">
        <div class="section-header">
            <div><h2>Teaching staff</h2><p>Manage staff access to StudentHub.</p></div>
            <form action="{{ route('staff-accounts.index') }}" method="GET" class="module-search">
                <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Search name, email, role, or department">
                <button class="btn btn-outline-primary" type="submit">Search</button>
                @if($search)<a class="btn btn-outline-secondary" href="{{ route('staff-accounts.index') }}">Clear</a>@endif
            </form>
        </div>
        <div class="table-responsive">
            <table class="table student-table align-middle mb-0">
                <thead><tr><th>Name</th><th>Work email</th><th>Role</th><th>Account status</th><th>Password setup</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse($staff as $user)
                        <tr>
                            <td>
                                <span class="person-cell">
                                    <x-profile-avatar :user="$user" size="sm" />
                                    <strong>{{ $user->name }}</strong>
                                </span>
                            </td>
                            <td>{{ $user->email }}</td>
                            <td>
                                @foreach($user->roles->whereIn('slug', ['hod', 'lecturer']) as $role)
                                    <span class="status-pill is-active">{{ $role->name }}</span>
                                @endforeach
                                @if($user->department)
                                    <span class="d-block text-muted small mt-1">{{ $user->department->name }}</span>
                                @endif
                            </td>
                            <td><span class="status-pill {{ $user->status === 'active' ? 'is-active' : 'is-inactive' }}">{{ ucfirst($user->status) }}</span></td>
                            <td>{{ $user->must_change_password ? 'Setup pending' : 'Complete' }}</td>
                            <td class="text-end">
                                <form action="{{ route('staff-accounts.status', $user) }}" method="POST" class="d-inline">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="status" value="{{ $user->status === 'active' ? 'inactive' : 'active' }}">
                                    <button type="submit" class="btn btn-sm {{ $user->status === 'active' ? 'btn-outline-secondary' : 'btn-outline-primary' }}">
                                        {{ $user->status === 'active' ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                                @if($user->status === 'active' && $user->must_change_password)
                                    <form action="{{ route('staff-accounts.resend-setup-email', $user) }}" method="POST" class="d-inline-block ms-1">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-primary">
                                            Resend setup email
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="module-empty"><strong>{{ $search ? 'No staff matched your search' : 'No staff members added' }}</strong><span>{{ $search ? 'Try another name, email, role, or department.' : 'Add a lecturer or HOD to give them access to StudentHub.' }}</span></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="module-pagination">{{ $staff->links() }}</div>
    </section>
    <p class="form-hint mt-3">Staff sign in at <code>/login</code>. If they forget their password after setup, use <strong>Forgot Password?</strong> on the login page to receive a reset link by email.</p>
@endsection
