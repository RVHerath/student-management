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
        </div>
        <div class="table-responsive">
            <table class="table student-table align-middle mb-0">
                <thead><tr><th>Name</th><th>Work email</th><th>Role</th><th>Account status</th><th>Password setup</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse($staff as $user)
                        <tr>
                            <td><strong>{{ $user->name }}</strong></td>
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
                            <td>{{ $user->must_change_password ? 'Change required' : 'Complete' }}</td>
                            <td class="text-end">
                                <form action="{{ route('staff-accounts.status', $user) }}" method="POST" class="d-inline">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="status" value="{{ $user->status === 'active' ? 'inactive' : 'active' }}">
                                    <button type="submit" class="btn btn-sm {{ $user->status === 'active' ? 'btn-outline-secondary' : 'btn-outline-primary' }}">
                                        {{ $user->status === 'active' ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                                <details class="d-inline-block ms-1">
                                    <summary class="btn btn-sm btn-outline-primary">Reset password</summary>
                                    <form action="{{ route('staff-accounts.reset-password', $user) }}" method="POST" class="module-panel mt-2 text-start" style="min-width: 280px;">
                                        @csrf
                                        <label class="form-label" for="reset_password_{{ $user->id }}">Temporary password</label>
                                        <input class="form-control mb-2" id="reset_password_{{ $user->id }}" name="password" type="password" minlength="12" required>
                                        <label class="form-label" for="reset_password_confirmation_{{ $user->id }}">Confirm password</label>
                                        <input class="form-control mb-3" id="reset_password_confirmation_{{ $user->id }}" name="password_confirmation" type="password" minlength="12" required>
                                        <button type="submit" class="btn btn-sm btn-primary w-100">Save temporary password</button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="module-empty"><strong>No staff members added</strong><span>Add a lecturer or HOD to give them access to StudentHub.</span></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="module-pagination">{{ $staff->links() }}</div>
    </section>
    <p class="form-hint mt-3">Staff sign in at <code>/login</code>. Their first sign-in prompts them to replace the temporary password.</p>
@endsection
