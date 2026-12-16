@extends('layouts.app')

@section('title', 'Student Account Approvals')
@section('page-title', 'Student account access')
@section('page-description', 'Approve new student accounts or issue a temporary password without email setup links.')

@section('content')
    <section class="student-section module-panel">
        <div class="section-header">
            <div><h2>Student login accounts</h2><p>Approve self-registered students without changing their password, or set a temporary password for an account created by an administrator.</p></div>
        </div>
        <div class="table-responsive">
            <table class="table student-table align-middle mb-0">
                <thead><tr><th>Registration number</th><th>Student</th><th>Email</th><th>Account</th><th>Temporary password</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                    @forelse($students as $student)
                        <tr>
                            <td><strong>{{ $student->reg_no }}</strong></td>
                            <td>{{ $student->user->name }}</td>
                            <td>{{ $student->user->email }}</td>
                            <td><span class="status-pill {{ $student->user->status === 'pending' ? 'is-inactive' : 'is-active' }}">{{ ucfirst($student->user->status) }}</span></td>
                            <td colspan="2">
                                <form action="{{ route('student-accounts.activate', $student) }}" method="POST" class="d-flex align-items-end gap-2 flex-wrap" data-confirm-message="{{ $student->user->status === 'pending' && !$student->user->must_change_password ? 'Approve this student account?' : 'Save this temporary password? The student will be required to change it at first login.' }}">
                                    @csrf
                                    @if($student->user->status === 'pending' && !$student->user->must_change_password)
                                        <button type="submit" class="btn btn-sm btn-primary">Approve account</button>
                                    @else
                                        <div class="flex-grow-1" style="min-width: 190px; max-width: 260px;">
                                            <label class="form-label small" for="temporary_password_{{ $student->id }}">Temporary password</label>
                                            <input class="form-control form-control-sm" id="temporary_password_{{ $student->id }}" name="temporary_password" type="password" minlength="12" autocomplete="new-password" required>
                                        </div>
                                        <div class="flex-grow-1" style="min-width: 190px; max-width: 260px;">
                                            <label class="form-label small" for="temporary_password_confirmation_{{ $student->id }}">Confirm password</label>
                                            <input class="form-control form-control-sm" id="temporary_password_confirmation_{{ $student->id }}" name="temporary_password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-primary">{{ $student->user->status === 'pending' ? 'Activate and set password' : 'Set temporary password' }}</button>
                                    @endif
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="module-empty"><strong>No student login accounts</strong><span>Student accounts will appear here when registered.</span></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="module-pagination">{{ $students->links() }}</div>
    </section>
    <p class="form-hint mt-3">Share the temporary password with the student through a secure channel. They must change it at first sign-in. The application does not send or store the temporary password in plain text.</p>
@endsection

@push('scripts')
    <script src="{{ asset('assets/pages/student-accounts/pending/js/pending.js') }}"></script>
@endpush
