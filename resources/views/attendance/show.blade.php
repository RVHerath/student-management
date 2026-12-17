@extends('layouts.app')

@section('title', 'Mark Attendance')
@section('page-title', 'Mark attendance')
@section('page-description', $attendanceSession->courseOffering->course->code.' · '.$attendanceSession->held_on->format('M d, Y').' · '.$attendanceSession->courseOffering->academic_year)
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/pages/attendance/show/css/show.css') }}">
@endpush
@section('page-action')<a href="{{ route('attendance.index') }}" class="btn btn-outline-secondary">Back to sessions</a>@endsection

@section('content')
    <section class="student-section module-panel">
        <div class="section-header">
            <div><h2>{{ $attendanceSession->courseOffering->course->name }}</h2><p>{{ $attendanceSession->courseOffering->degreeProgram->name }} · {{ $attendanceSession->topic ?: 'Class attendance register' }}</p></div>
            <span class="status-pill is-active">{{ $students->count() }} enrolled students</span>
        </div>
        <form action="{{ route('attendance.sessions.show', $attendanceSession) }}" method="GET" class="module-search mb-3">
            <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Search student name, email, or ID">
            <button class="btn btn-outline-primary" type="submit">Search</button>
            @if($search)<a class="btn btn-outline-secondary" href="{{ route('attendance.sessions.show', $attendanceSession) }}">Clear</a>@endif
        </form>
        <form action="{{ route('attendance.sessions.update', $attendanceSession) }}" method="POST">
            @csrf @method('PUT')
            <div class="table-responsive">
                <table class="table student-table align-middle">
                    <thead><tr><th>Student ID</th><th>Student name</th><th>Email</th><th>Attendance status</th></tr></thead>
                    <tbody>
                    @forelse($students as $index => $student)
                        @php($record = $recordsByStudent->get($student->id))
                        <tr>
                            <td><span class="module-code">{{ $student->reg_no }}</span></td>
                            <td>
                                <span class="person-cell">
                                    <x-profile-avatar :user="$student->user" :name="$student->user->name ?? $student->name" size="sm" />
                                    <strong>{{ $student->user->name ?? $student->name }}</strong>
                                </span>
                            </td>
                            <td>{{ $student->user->email ?? $student->email ?? '—' }}</td>
                            <td>
                                <input type="hidden" name="attendance[{{ $index }}][student_id]" value="{{ $student->id }}">
                                <select class="form-select attendance-status-select" name="attendance[{{ $index }}][status]" required aria-label="Attendance status for {{ $student->reg_no }}">
                                    <option value="">Select status</option>
                                    @foreach(['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late', 'excused' => 'Excused'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old("attendance.$index.status", $record->status ?? '') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="module-empty"><strong>{{ $search ? 'No students matched your search' : 'No enrolled students' }}</strong><span>{{ $search ? 'Try another student name, email, or ID.' : 'Students with an enrolled status are listed here.' }}</span></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($students->isNotEmpty())
                <div class="module-form-actions">
                    <a href="{{ route('attendance.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button class="btn btn-primary px-4" type="submit">Save attendance</button>
                </div>
            @endif
        </form>
    </section>
@endsection
