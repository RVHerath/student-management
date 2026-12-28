@extends('layouts.app')

@section('title', 'Student Account Approvals')
@section('page-title', 'Student account access')
@section('page-description', 'Approve student registrations and email students account access details.')

@section('content')
    <section class="student-section module-panel">
        <div class="section-header">
            <div><h2>Student login accounts</h2><p>Assign a Student ID and approve the account. The student verifies their email before receiving a separate password setup link.</p></div>
        </div>
        @if($errors->has('reg_no'))
            <div class="alert alert-danger mx-3" role="alert">{{ $errors->first('reg_no') }}</div>
        @endif
        <div class="table-responsive">
            <table class="table student-table align-middle mb-0">
                <thead><tr><th>Student ID</th><th>Student</th><th>Degree program</th><th>Email</th><th>Account</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                    @forelse($students as $student)
                        <tr>
                            <td><strong>{{ $student->reg_no ?: 'Pending assignment' }}</strong></td>
                            <td>{{ $student->user->name }}</td>
                            <td>{{ $student->degreeProgram?->name ?? 'Not assigned' }}</td>
                            <td>{{ $student->user->email }}</td>
                            <td><span class="status-pill {{ $student->user->status === 'pending' ? 'is-inactive' : 'is-active' }}">{{ ucfirst($student->user->status) }}</span></td>
                            <td class="text-end">
                                @if($student->user->status === 'pending')
                                    <form action="{{ route('student-accounts.activate', $student) }}" method="POST" class="d-inline" data-confirm-message="Assign the Student ID and approve this account?">
                                        @csrf
                                        @if(blank($student->reg_no))
                                            <label class="visually-hidden" for="student-id-{{ $student->id }}">Student ID</label>
                                            <input class="form-control form-control-sm d-inline-block" style="max-width: 180px" id="student-id-{{ $student->id }}" name="reg_no" maxlength="255" placeholder="Assign Student ID" required>
                                        @else
                                            <input type="hidden" name="reg_no" value="{{ $student->reg_no }}">
                                        @endif
                                        <button type="submit" class="btn btn-sm btn-primary">Approve account</button>
                                    </form>
                                @else
                                    <form action="{{ route('student-accounts.approval-email', $student) }}" method="POST" class="mt-2">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-primary">
                                            {{ $student->user?->hasVerifiedEmail() ? 'Resend approval / setup email' : 'Resend verification email' }}
                                        </button>
                                    </form>
                                @endif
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
    <p class="form-hint mt-3">A verified email address is required. Students who need a password setup will receive a separate time-limited setup link after verification.</p>
@endsection

@push('scripts')
    <script src="{{ asset('assets/pages/student-accounts/pending/js/pending.js') }}"></script>
@endpush
