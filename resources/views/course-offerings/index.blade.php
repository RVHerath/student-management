@extends('layouts.app')

@section('title', 'Course Offerings')
@section('page-title', 'Course offerings')
@section('page-description', 'Schedule courses for academic terms and assign lecturers.')
@section('page-action')
    @if(auth()->user()->hasPermission('course_offerings.manage'))
        <a href="{{ route('course-offerings.create') }}" class="btn btn-primary px-3"><x-ui-icon name="plus" /> Add offering</a>
    @endif
@endsection

@section('content')
    <section class="stats-container module-stats">
        <article class="stat-card"><div class="stat-icon blue"><x-ui-icon name="calendar" /></div><div><p>Total offerings</p><h2>{{ $totalOfferings }}</h2><small>Across all terms</small></div></article>
        <article class="stat-card"><div class="stat-icon green"><x-ui-icon name="check" /></div><div><p>Open offerings</p><h2>{{ $openOfferings }}</h2><small>Available for enrollment</small></div></article>
        <article class="stat-card"><div class="stat-icon purple"><x-ui-icon name="user" /></div><div><p>Lecturer assigned</p><h2>{{ $assignedOfferings }}</h2><small>Ready to deliver</small></div></article>
    </section>

    <section class="student-section module-panel">
        <div class="section-header">
            <div><h2>Academic term schedule</h2><p>Browse offerings by academic year and semester.</p></div>
            <form action="{{ route('course-offerings.index') }}" method="GET" class="module-search">
            <input class="form-control" type="search" name="search" placeholder="Search courses, programs, lecturer" value="{{ $search }}">
                <input class="form-control" name="academic_year" placeholder="Academic year (e.g. 2026/2027)" value="{{ $filters['academic_year'] ?? '' }}">
                <select class="form-select" name="semester"><option value="">All semesters</option><option value="1" @selected(($filters['semester'] ?? '') == 1)>Semester 1</option><option value="2" @selected(($filters['semester'] ?? '') == 2)>Semester 2</option></select>
                <button class="btn btn-outline-primary" type="submit">Filter</button>
            @if($search || ($filters['academic_year'] ?? '') || ($filters['semester'] ?? ''))<a class="btn btn-outline-secondary" href="{{ route('course-offerings.index') }}">Clear</a>@endif
            </form>
        </div>
        <div class="table-responsive">
            <table class="table student-table align-middle mb-0">
                <thead><tr><th>Course</th><th>Program</th><th>Academic term</th><th>Lecturer</th><th>Enrollment</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @forelse($offerings as $offering)
                    <tr>
                        <td><span class="module-code">{{ $offering->course->code }}</span><strong class="d-block mt-1">{{ $offering->course->name }}</strong></td>
                        <td>{{ $offering->degreeProgram->code }}</td>
                        <td><strong>{{ $offering->academic_year }}</strong><span class="d-block text-muted small">Semester {{ $offering->semester }}</span></td>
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
                        <td class="text-end">@if(auth()->user()->hasPermission('course_offerings.manage'))<a href="{{ route('course-offerings.edit', $offering) }}" class="btn btn-sm btn-outline-primary">Edit</a>@else<span class="text-muted">—</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="module-empty"><strong>No course offerings found</strong><span>Change your filters or add an offering for an academic term.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="module-pagination">{{ $offerings->links() }}</div>
    </section>
@endsection
