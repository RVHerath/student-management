@extends('layouts.app')

@section('title', 'Attendance Management')
@section('page-title', $studentView ? 'My attendance' : 'Attendance management')
@section('page-description', $studentView ? 'Review your attendance records and course attendance rate.' : 'Record attendance for enrolled students and review class sessions.')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/pages/attendance/index/css/index.css') }}">
@endpush

@section('content')
    @if($studentView)
        <section class="stats-container module-stats">
            <article class="stat-card"><div class="stat-icon blue"><x-ui-icon name="clock" /></div><div><p>Attendance rate</p><h2>{{ $attendanceRate }}%</h2><small>Present and late records</small></div></article>
            <article class="stat-card"><div class="stat-icon green"><x-ui-icon name="check" /></div><div><p>Marked sessions</p><h2>{{ $markedCount }}</h2><small>Excused sessions excluded</small></div></article>
            <article class="stat-card"><div class="stat-icon purple"><x-ui-icon name="document" /></div><div><p>Attendance records</p><h2>{{ $records->total() }}</h2><small>Across your courses</small></div></article>
        </section>

        <section class="student-section module-panel">
            <div class="section-header">
                <div><h2>Attendance history</h2><p>Only your own attendance records are visible in this portal.</p></div>
                <form action="{{ route('attendance.index') }}" method="GET" class="module-search">
                    <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Search course, date, topic, or status">
                    <button class="btn btn-outline-primary" type="submit">Search</button>
                    @if($search)<a class="btn btn-outline-secondary" href="{{ route('attendance.index') }}">Clear</a>@endif
                </form>
            </div>
            <div class="table-responsive">
                <table class="table student-table align-middle mb-0">
                    <thead><tr><th>Course</th><th>Program</th><th>Class date</th><th>Topic</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse($records as $record)
                        <tr>
                            <td><span class="module-code">{{ $record->attendanceSession->courseOffering->course->code }}</span><strong class="d-block mt-1">{{ $record->attendanceSession->courseOffering->course->name }}</strong></td>
                            <td>{{ $record->attendanceSession->courseOffering->degreeProgram->code }}</td>
                            <td>{{ $record->attendanceSession->held_on->format('M d, Y') }}</td>
                            <td>{{ $record->attendanceSession->topic ?: '—' }}</td>
                            <td><span class="status-pill {{ in_array($record->status, ['present', 'late']) ? 'is-active' : 'is-inactive' }}">{{ ucfirst($record->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="module-empty"><strong>No attendance records yet</strong><span>Your attendance will appear here after it is marked by a lecturer.</span></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="module-pagination">{{ $records->links() }}</div>
        </section>
    @else
        <section class="stats-container module-stats">
            <article class="stat-card"><div class="stat-icon blue"><x-ui-icon name="clock" /></div><div><p>Class sessions</p><h2>{{ $sessions->total() }}</h2><small>Sessions in your academic scope</small></div></article>
            <article class="stat-card"><div class="stat-icon green"><x-ui-icon name="check" /></div><div><p>Attendance rate</p><h2>{{ $attendanceRate }}%</h2><small>Across marked records</small></div></article>
            <article class="stat-card"><div class="stat-icon purple"><x-ui-icon name="users" /></div><div><p>Marked records</p><h2>{{ $markedCount }}</h2><small>Present, absent, or late</small></div></article>
        </section>

        @if($canMark)
            <section class="module-form-card attendance-create-card">
                <div class="module-form-heading"><span class="form-mark">04</span><div><h2>Create a class session</h2><p>Only students currently enrolled in the selected offering can be marked.</p></div></div>
                <form action="{{ route('attendance.sessions.store') }}" method="POST">
                    @csrf
                    <div class="row g-3 align-items-end">
                        <div class="col-lg-5">
                            <label class="form-label" for="course_offering_id">Course offering</label>
                            <select class="form-select" name="course_offering_id" id="course_offering_id" required>
                                <option value="">Select a course</option>
                                @foreach($offerings as $offering)
                                    <option value="{{ $offering->id }}" @selected(old('course_offering_id') == $offering->id)>{{ $offering->course->code }} · {{ $offering->degreeProgram->code }} · {{ $offering->academic_year }} S{{ $offering->semester }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-3"><label class="form-label" for="held_on">Class date</label><input class="form-control" type="date" name="held_on" id="held_on" max="{{ now()->toDateString() }}" value="{{ old('held_on', now()->toDateString()) }}" required></div>
                        <div class="col-lg-3"><label class="form-label" for="topic">Topic <span class="text-muted">(optional)</span></label><input class="form-control" name="topic" id="topic" value="{{ old('topic') }}" maxlength="255"></div>
                        <div class="col-lg-1"><button class="btn btn-primary w-100" type="submit" aria-label="Create class session"><x-ui-icon name="plus" /></button></div>
                    </div>
                </form>
            </section>
        @endif

        <section class="student-section module-panel mt-4">
            <div class="section-header">
                <div><h2>Class sessions</h2><p>Open a session to record or review attendance.</p></div>
                <form action="{{ route('attendance.index') }}" method="GET" class="module-search">
                    <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Search course, date, or topic">
                    <button class="btn btn-outline-primary" type="submit">Search</button>
                    @if($search)<a class="btn btn-outline-secondary" href="{{ route('attendance.index') }}">Clear</a>@endif
                </form>
            </div>
            <div class="table-responsive">
                <table class="table student-table align-middle mb-0">
                    <thead><tr><th>Course</th><th>Program</th><th>Date</th><th>Topic</th><th>Students marked</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    @forelse($sessions as $session)
                        <tr>
                            <td><span class="module-code">{{ $session->courseOffering->course->code }}</span><strong class="d-block mt-1">{{ $session->courseOffering->course->name }}</strong></td>
                            <td>{{ $session->courseOffering->degreeProgram->code }}</td>
                            <td>{{ $session->held_on->format('M d, Y') }}</td>
                            <td>{{ $session->topic ?: '—' }}</td>
                            <td>{{ $session->records_count }}</td>
                            <td class="text-end">@if($canMark)<a href="{{ route('attendance.sessions.show', $session) }}" class="btn btn-sm btn-outline-primary">Mark attendance</a>@else<span class="text-muted">View only</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="module-empty"><strong>No class sessions yet</strong><span>Create a session to begin recording attendance.</span></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="module-pagination">{{ $sessions->links() }}</div>
        </section>
    @endif
@endsection
