@extends('layouts.app')

@section('title', 'Staff Workspace')
@section('page-title', auth()->user()->hasAnyRole(['hod']) ? 'Department workspace' : 'Lecturer workspace')
@section('page-description', 'Your academic work, assigned courses, and student enrollment overview.')

@section('content')
    <section class="stats-container module-stats">
        <article class="stat-card"><div class="stat-icon blue"><x-ui-icon name="calendar" /></div><div><p>{{ auth()->user()->hasAnyRole(['hod']) ? 'Course offerings' : 'Assigned courses' }}</p><h2>{{ $offeringCount }}</h2><small>Visible academic offerings</small></div></article>
        <article class="stat-card"><div class="stat-icon green"><x-ui-icon name="users" /></div><div><p>Student enrollments</p><h2>{{ $enrollmentCount }}</h2><small>Across your academic scope</small></div></article>
        <article class="stat-card"><div class="stat-icon purple"><x-ui-icon name="user" /></div><div><p>Account role</p><h2>{{ auth()->user()->hasAnyRole(['hod']) ? 'HOD' : 'Lecturer' }}</h2><small>Academic access</small></div></article>
    </section>

    <section class="student-section module-panel">
        <div class="section-header">
            <div><h2>{{ auth()->user()->hasAnyRole(['hod']) ? 'Academic offerings' : 'My assigned courses' }}</h2><p>Recent course schedules available to your account.</p></div>
            <a href="{{ route('course-offerings.index') }}" class="btn btn-outline-primary">View offerings</a>
        </div>
        <div class="table-responsive">
            <table class="table student-table align-middle mb-0">
                <thead><tr><th>Course</th><th>Program</th><th>Academic term</th><th>Lecturer</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($offerings as $offering)
                    <tr>
                        <td><span class="module-code">{{ $offering->course->code }}</span><strong class="d-block mt-1">{{ $offering->course->name }}</strong></td>
                        <td>{{ $offering->degreeProgram->code }}</td>
                        <td>{{ $offering->academic_year }} <span class="d-block text-muted small">Semester {{ $offering->semester }}</span></td>
                        <td>
                            @if($offering->lecturer)
                                <span class="person-cell">
                                    <x-profile-avatar :user="$offering->lecturer" size="sm" />
                                    <span>{{ $offering->lecturer->name }}</span>
                                </span>
                            @else
                                Not assigned
                            @endif
                        </td>
                        <td><span class="status-pill {{ $offering->status === 'open' ? 'is-active' : 'is-inactive' }}">{{ ucfirst($offering->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="module-empty"><strong>No offerings assigned yet</strong><span>Course offerings will appear here when available to your role.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="portal-shortcuts">
            @if(auth()->user()->hasPermission('enrollments.view'))
                <a href="{{ route('enrollments.index') }}" class="portal-shortcut"><x-ui-icon name="list-check" /><strong>Student enrollments</strong><small>View course enrollment records</small></a>
            @endif
            @if(auth()->user()->hasPermission('courses.view'))
                <a href="{{ route('courses.index') }}" class="portal-shortcut"><x-ui-icon name="book" /><strong>Course catalogue</strong><small>Explore academic courses</small></a>
            @endif
        </div>
    </section>
@endsection
