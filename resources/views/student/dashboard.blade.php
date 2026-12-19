@extends('layouts.app')

@section('title', 'Student Portal')
@section('page-title', 'My student portal')
@section('page-description', 'Your academic profile, course enrollments, and student services.')

@section('content')
    <section class="portal-welcome-hero" style="background-image:url('{{ asset('assets/images/campus/student-life.jpg') }}')">
        <div class="portal-welcome-copy">
            <span class="campus-module-kicker">Your campus · Your journey</span>
            <h2>Welcome back, {{ auth()->user()->name }}.</h2>
            <p>Stay connected with your courses, academic progress, and university life.</p>
        </div>
    </section>

    <section class="stats-container module-stats">
        <article class="stat-card"><div class="stat-icon blue"><x-ui-icon name="user" /></div><div><p>Student ID</p><h2>{{ $student->reg_no }}</h2><small>Your registration number</small></div></article>
        <article class="stat-card"><div class="stat-icon green"><x-ui-icon name="check" /></div><div><p>Academic status</p><h2>{{ ucfirst($student->status) }}</h2><small>Your current student status</small></div></article>
        <article class="stat-card"><div class="stat-icon purple"><x-ui-icon name="book" /></div><div><p>Course enrollments</p><h2>{{ $student->enrollments->where('status', 'enrolled')->count() }}</h2><small>Currently enrolled courses</small></div></article>
        <article class="stat-card"><div class="stat-icon blue"><x-ui-icon name="chart" /></div><div><p>Current GPA</p><h2>{{ $academicSummary['gpa'] === null ? '—' : number_format($academicSummary['gpa'], 2) }}</h2><small>{{ $academicSummary['results'] }} published result(s)</small></div></article>
    </section>

    <section class="student-section module-panel">
        <div class="section-header">
            <div><h2>My courses</h2><p>Course offerings connected to your student record.</p></div>
            <a href="{{ route('enrollments.index') }}" class="btn btn-outline-primary">All enrollments</a>
        </div>
        <div class="table-responsive">
            <table class="table student-table align-middle mb-0">
                <thead><tr><th>Course</th><th>Program</th><th>Academic term</th><th>Lecturer</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($student->enrollments->sortByDesc('created_at')->take(6) as $enrollment)
                    <tr>
                        <td><span class="module-code">{{ $enrollment->courseOffering->course->code }}</span><strong class="d-block mt-1">{{ $enrollment->courseOffering->course->name }}</strong></td>
                        <td>{{ $enrollment->courseOffering->degreeProgram->code }}</td>
                        <td>{{ $enrollment->courseOffering->academic_year }}<span class="d-block text-muted small">Semester {{ $enrollment->courseOffering->semester }}</span></td>
                        <td>{{ $enrollment->courseOffering->lecturer->name ?? 'Not assigned' }}</td>
                        <td><span class="status-pill {{ in_array($enrollment->status, ['enrolled', 'completed']) ? 'is-active' : 'is-inactive' }}">{{ ucfirst($enrollment->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="module-empty"><strong>No courses enrolled yet</strong><span>Your registered courses will appear here once enrollment is completed.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if(auth()->user()->hasPermission('quizzes.view'))
        <section class="student-section module-panel mt-4">
            <div class="section-header">
                <div><h2>Quizzes from your teachers</h2><p>Attempt published quizzes for course offerings you are enrolled in.</p></div>
                <a href="{{ route('quizzes.index') }}" class="btn btn-outline-primary">View my quizzes</a>
            </div>
        </section>
    @endif

    <section class="student-section module-panel mt-4">
        <div class="section-header"><div><h2>My profile</h2><p>Your personal and academic information.</p></div></div>
        <div class="table-responsive">
            <table class="table student-table academic-profile-table mb-0">
                <tbody>
                    <tr><th>Full name</th><td>{{ auth()->user()->name }}</td></tr>
                    <tr><th>Email</th><td>{{ auth()->user()->email }}</td></tr>
                    <tr><th>Student ID</th><td>{{ $student->reg_no }}</td></tr>
                    <tr><th>Degree program</th><td>{{ $student->degreeProgram?->name ?? 'Not assigned' }}</td></tr>
                    <tr><th>Phone</th><td>{{ $student->phone ?? 'Not provided' }}</td></tr>
                    <tr><th>Date of birth</th><td>{{ $student->dob ?? 'Not provided' }}</td></tr>
                    <tr><th>Gender</th><td>{{ ucfirst($student->gender ?? 'Not provided') }}</td></tr>
                    <tr><th>Address</th><td>{{ $student->Address ?? 'Not provided' }}</td></tr>
                </tbody>
            </table>
        </div>
    </section>
@endsection
