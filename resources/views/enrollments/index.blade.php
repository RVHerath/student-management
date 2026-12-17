@extends('layouts.app')

@section('title', 'Student Enrollments')
@section('page-title', 'Student enrollments')
@section('page-description', 'Register students for open course offerings and track enrollment status.')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/pages/enrollments/index/css/index.css') }}">
@endpush

@section('content')
    @if($canManage)
        <section class="module-form-card enrollment-create-card">
            <div class="module-form-heading"><span class="form-mark">03</span><div><h2>Enroll a student</h2><p>Select an active student and an open course offering.</p></div></div>
            <form action="{{ route('enrollments.store') }}" method="POST">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-lg-5">
                        <label class="form-label" for="student_id">Student</label>
                        <select class="form-select" id="student_id" name="student_id" required>
                            <option value="">Select a student</option>
                            @foreach($students as $student)
                                <option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>{{ $student->reg_no }} · {{ $student->user->name ?? $student->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-5">
                        <label class="form-label" for="course_offering_id">Open course offering</label>
                        <select class="form-select" id="course_offering_id" name="course_offering_id" required>
                            <option value="">Select an offering</option>
                            @foreach($offerings as $offering)
                                <option value="{{ $offering->id }}" @selected(old('course_offering_id') == $offering->id)>{{ $offering->course->code }} · {{ $offering->degreeProgram->code }} · {{ $offering->academic_year }} S{{ $offering->semester }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-2"><button class="btn btn-primary w-100" type="submit">Enroll student</button></div>
                </div>
            </form>
        </section>
    @endif

    <section class="student-section module-panel">
        <div class="section-header">
            <div><h2>{{ $canManage ? 'Enrollment register' : 'My course enrollments' }}</h2><p>{{ $canManage ? 'Review enrolled students and update their status.' : 'Your current and past course enrollment records.' }}</p></div>
            <form action="{{ route('enrollments.index') }}" method="GET" class="module-search">
                <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Search student, course, or status">
                <button class="btn btn-outline-primary" type="submit">Search</button>
                @if($search)<a class="btn btn-outline-secondary" href="{{ route('enrollments.index') }}">Clear</a>@endif
            </form>
        </div>
        <div class="table-responsive">
            <table class="table student-table align-middle mb-0">
                <thead><tr><th>Student</th><th>Course</th><th>Program</th><th>Academic term</th><th>Status</th>@if($canManage)<th class="text-end">Update status</th>@endif</tr></thead>
                <tbody>
                @forelse($enrollments as $enrollment)
                    <tr>
                        <td>
                            <span class="person-cell">
                                <x-profile-avatar :user="$enrollment->student->user" :name="$enrollment->student->user->name ?? $enrollment->student->name" size="sm" />
                                <span>
                                    <strong>{{ $enrollment->student->user->name ?? $enrollment->student->name }}</strong>
                                    <small class="d-block text-muted">{{ $enrollment->student->reg_no }}</small>
                                </span>
                            </span>
                        </td>
                        <td><span class="module-code">{{ $enrollment->courseOffering->course->code }}</span><span class="d-block mt-1">{{ $enrollment->courseOffering->course->name }}</span></td>
                        <td>{{ $enrollment->courseOffering->degreeProgram->code }}</td>
                        <td>{{ $enrollment->courseOffering->academic_year }}<span class="d-block text-muted small">Semester {{ $enrollment->courseOffering->semester }}</span></td>
                        <td><span class="status-pill {{ in_array($enrollment->status, ['enrolled', 'completed']) ? 'is-active' : 'is-inactive' }}">{{ ucfirst($enrollment->status) }}</span></td>
                        @if($canManage)
                            <td>
                                <form action="{{ route('enrollments.update', $enrollment) }}" method="POST" class="enrollment-status-form">
                                    @csrf @method('PUT')
                                    <select class="form-select form-select-sm" name="status" aria-label="Enrollment status for {{ $enrollment->student->reg_no }}">
                                        @foreach(['enrolled' => 'Enrolled', 'pending' => 'Pending', 'dropped' => 'Dropped', 'completed' => 'Completed'] as $value => $label)
                                            <option value="{{ $value }}" @selected($enrollment->status === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $canManage ? 6 : 5 }}"><div class="module-empty"><strong>No enrollment records yet</strong><span>Enrollments will appear here once students are registered for offerings.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="module-pagination">{{ $enrollments->links() }}</div>
    </section>
@endsection
