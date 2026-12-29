@extends('layouts.app')

@section('title', 'Student Portal')
@section('page-title', 'My student portal')
@section('page-description', 'Your academic profile, course enrollments, and student services.')

@section('content')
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
            @if($publishedQuizzes->isNotEmpty())
                <div class="table-responsive">
                    <table class="table student-table align-middle mb-0">
                        <thead><tr><th>Quiz</th><th>Course</th><th>Questions</th><th>Availability</th></tr></thead>
                        <tbody>
                        @foreach($publishedQuizzes as $quiz)
                            <tr>
                                <td><strong>{{ $quiz->title }}</strong></td>
                                <td>{{ $quiz->courseOffering->course->code }} - {{ $quiz->courseOffering->course->name }}</td>
                                <td>{{ $quiz->questions_count }}</td>
                                <td>{{ optional($quiz->opens_at)->format('Y-m-d H:i') }} to {{ optional($quiz->closes_at)->format('Y-m-d H:i') }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="module-empty"><strong>No published quizzes yet</strong><span>Your lecturer has not published a quiz for your enrolled courses.</span></div>
            @endif
        </section>
    @endif

    @if(auth()->user()->hasPermission('resources.view'))
        <section class="student-section module-panel mt-4">
            <div class="section-header">
                <div><h2>Learning materials from your teachers</h2><p>Files, links, and resources for your enrolled courses.</p></div>
                <a href="{{ route('learning-resources.index') }}" class="btn btn-outline-primary">View all resources</a>
            </div>
            @if($learningResources->isNotEmpty())
                <div class="table-responsive">
                    <table class="table student-table align-middle mb-0">
                        <thead><tr><th>Material</th><th>Course</th><th>Type</th><th>Shared by</th></tr></thead>
                        <tbody>
                        @foreach($learningResources as $resource)
                            <tr>
                                <td>
                                    @if($resource->resource_type === 'link')
                                        <a href="{{ $resource->external_url }}" target="_blank" rel="noopener noreferrer"><strong>{{ $resource->title }}</strong></a>
                                    @else
                                        @if(str_starts_with((string) $resource->mime_type, 'image/'))
                                            @php
                                                $imageUrl = asset('storage/'.$resource->file_path);
                                            @endphp
                                            <a href="{{ $imageUrl }}" target="_blank" rel="noopener noreferrer">
                                                <img
                                                    src="{{ $imageUrl }}"
                                                    alt="{{ $resource->title }}"
                                                    style="display:block; width:96px; height:72px; object-fit:cover; border-radius:8px; margin-bottom:6px;"
                                                >
                                                <strong>{{ $resource->title }}</strong>
                                            </a>
                                            <a class="btn btn-sm btn-outline-primary mt-1" href="{{ $imageUrl }}" download="{{ $resource->original_filename ?: 'learning-resource-image' }}">Download image</a>
                                        @elseif($resource->mime_type === 'application/pdf')
                                            <a href="{{ route('learning-resources.preview', $resource) }}" target="_blank" rel="noopener noreferrer"><strong>{{ $resource->title }} (Preview PDF)</strong></a>
                                        @else
                                            <a href="{{ route('learning-resources.file', $resource) }}"><strong>{{ $resource->title }}</strong></a>
                                        @endif
                                    @endif
                                </td>
                                <td>{{ $resource->courseOffering->course->code }} - {{ $resource->courseOffering->course->name }}</td>
                                <td>{{ ucfirst($resource->resource_type) }}</td>
                                <td>{{ $resource->creator->name }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="module-empty"><strong>No learning resources yet</strong><span>Your lecturer has not published materials for your enrolled courses.</span></div>
            @endif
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
