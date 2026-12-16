@extends('layouts.app')

@section('title', 'Course Management')
@section('page-title', 'Course management')
@section('page-description', 'Maintain your course catalogue, credit values, and degree program links.')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/pages/courses/index/css/index.css') }}">
@endpush
@section('page-action')
    @if(auth()->user()->hasPermission('courses.manage'))
        <a href="{{ route('courses.create') }}" class="btn btn-primary px-3"><x-ui-icon name="plus" /> Add course</a>
    @endif
@endsection

@section('content')
    <section class="stats-container module-stats">
        <article class="stat-card"><div class="stat-icon blue"><x-ui-icon name="book" /></div><div><p>Total courses</p><h2>{{ $totalCourses }}</h2><small>In the catalogue</small></div></article>
        <article class="stat-card"><div class="stat-icon green"><x-ui-icon name="check" /></div><div><p>Active courses</p><h2>{{ $activeCourses }}</h2><small>Available for offerings</small></div></article>
        <article class="stat-card"><div class="stat-icon purple"><x-ui-icon name="document" /></div><div><p>Active course credits</p><h2>{{ $totalCredits }}</h2><small>Combined credit value</small></div></article>
    </section>

    <section class="student-section module-panel">
        <div class="section-header">
            <div><h2>Course catalogue</h2><p>Search courses and review linked degree programs.</p></div>
            <form action="{{ route('courses.index') }}" method="GET" class="module-search">
                <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Search course name or code">
                <button class="btn btn-outline-primary" type="submit">Search</button>
                @if($search)<a class="btn btn-outline-secondary" href="{{ route('courses.index') }}">Clear</a>@endif
            </form>
        </div>
        <div class="table-responsive">
            <table class="table student-table align-middle mb-0">
                <thead><tr><th>Course</th><th>Credits</th><th>Degree programs</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @forelse($courses as $course)
                    <tr>
                        <td><span class="module-code">{{ $course->code }}</span><strong class="d-block mt-1">{{ $course->name }}</strong></td>
                        <td>{{ $course->credits }} {{ $course->credits === 1 ? 'credit' : 'credits' }}</td>
                        <td><div class="program-tags">@forelse($course->degreePrograms as $program)<span>{{ $program->code }}</span>@empty<span class="text-muted">No linked programs</span>@endforelse</div></td>
                        <td><span class="status-pill {{ $course->status === 'active' ? 'is-active' : 'is-inactive' }}">{{ ucfirst($course->status) }}</span></td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('courses.manage'))
                                <a href="{{ route('courses.edit', $course) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="module-empty"><strong>No courses found</strong><span>Try a different search or add your first course.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="module-pagination">{{ $courses->links() }}</div>
    </section>
@endsection
