@extends('layouts.app')

@section('title', 'Student Account Approvals')
@section('page-title', 'Student account access')
@section('page-description', 'Approve student registrations and email students account access details.')

@section('content')
    <section class="student-section module-panel">
        <div class="section-header">
            <div><h2>Student login accounts</h2><p>Approving an account sends an email. Self-registered students use their chosen password; administrator-created accounts receive a secure link to set one.</p></div>
        </div>
        <div class="table-responsive">
            <table class="table student-table align-middle mb-0">
                <thead><tr><th>Registration number</th><th>Student</th><th>Email</th><th>Account</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                    @forelse($students as $student)
                        <tr>
                            <td><strong>{{ $student->reg_no }}</strong></td>
                            <td>
                                <span class="person-cell">
                                    <x-profile-avatar :user="$student->user" :name="$student->user->name" size="sm" />
                                    <span>{{ $student->user->name }}</span>
                                </span>
                            </td>
                            <td>{{ $student->user->email }}</td>
                            <td><span class="status-pill {{ $student->user->status === 'pending' ? 'is-inactive' : 'is-active' }}">{{ ucfirst($student->user->status) }}</span></td>
                            <td class="text-end">
                                @if($student->user->status === 'pending')
                                    <form action="{{ route('student-accounts.activate', $student) }}" method="POST" class="d-inline" data-confirm-message="Approve this student account and email the student?">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-primary">Approve account</button>
                                    </form>
                                @else
                                    <form action="{{ route('student-accounts.approval-email', $student) }}" method="POST" class="mt-2">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Resend email</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="module-empty"><strong>No student login accounts</strong><span>Student accounts will appear here when registered.</span></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="module-pagination">{{ $students->links() }}</div>
    </section>
    <p class="form-hint mt-3">Approval email delivery requires a working mail provider. Administrator-created accounts receive a time-limited password setup link; self-registered students keep the password they chose.</p>
@endsection

@push('scripts')
    <script src="{{ asset('assets/pages/student-accounts/pending/js/pending.js') }}"></script>
@endpush
