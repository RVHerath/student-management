@extends('layouts.app')

@section('title', $examination->title)
@section('page-title', $examination->title)
@section('page-description', $examination->courseOffering->course->code.' · '.$examination->courseOffering->degreeProgram->name)
@section('page-action')<a href="{{ route('examinations.index') }}" class="btn btn-outline-secondary">Back to examinations</a>@endsection

@section('content')
    <section class="student-section module-panel">
        <div class="section-header">
            <div><h2>{{ ucfirst($examination->type) }} examination</h2><p>{{ $examination->scheduled_at->format('M d, Y H:i') }} · {{ $examination->duration_minutes }} minutes · Maximum {{ $examination->max_marks }} marks</p></div>
            <span class="status-pill {{ $examination->results_published_at ? 'is-active' : 'is-inactive' }}">{{ $examination->results_published_at ? 'Results published' : 'Results pending' }}</span>
        </div>

        @if($isStudent)
            @if($examination->results_published_at)
                @forelse($results as $result)
                    <div class="result-summary">
                        <span>Your marks</span>
                        <strong>{{ $result->marks }} / {{ $examination->max_marks }}</strong>
                        <span>{{ $result->grade_letter }} · {{ number_format((float) $result->percentage, 1) }}% · {{ number_format((float) $result->grade_points, 2) }} GPA</span>
                    </div>
                    @if($result->feedback)<div class="quiz-instructions"><strong>Lecturer feedback</strong><br>{{ $result->feedback }}</div>@endif
                @empty
                    <div class="module-empty"><strong>No marks recorded</strong><span>Contact the examination office if you believe this is incorrect.</span></div>
                @endforelse
            @else
                <div class="module-empty"><strong>Results have not been published</strong><span>Your marks will appear here after they are reviewed and published.</span></div>
            @endif
        @else
            @if($canEnterResults && $students->isNotEmpty() && !$examination->results_published_at)
                @php($resultsByStudent = $results->keyBy('student_id'))
                <form action="{{ route('examinations.results.store', $examination) }}" method="POST">
                    @csrf @method('PUT')
                    <div class="table-responsive">
                        <table class="table student-table align-middle">
                            <thead><tr><th>Student ID</th><th>Student</th><th>Marks / {{ $examination->max_marks }}</th><th>Feedback</th></tr></thead>
                            <tbody>
                            @foreach($students as $index => $student)
                                @php($result = $resultsByStudent->get($student->id))
                                <tr>
                                    <td><span class="module-code">{{ $student->reg_no }}</span><input type="hidden" name="results[{{ $index }}][student_id]" value="{{ $student->id }}"></td>
                                    <td>
                                        <span class="person-cell">
                                            <x-profile-avatar :user="$student->user" :name="$student->user->name ?? $student->name" size="sm" />
                                            <span>{{ $student->user->name ?? $student->name }}</span>
                                        </span>
                                    </td>
                                    <td><input class="form-control result-mark-input" type="number" name="results[{{ $index }}][marks]" value="{{ $result->marks ?? '' }}" min="0" max="{{ $examination->max_marks }}" step="0.01" required></td>
                                    <td><input class="form-control" name="results[{{ $index }}][feedback]" value="{{ $result->feedback ?? '' }}" maxlength="2000"></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="module-form-actions"><button class="btn btn-primary px-4" type="submit">Save marks</button></div>
                </form>
            @else
                <form action="{{ route('examinations.show', $examination) }}" method="GET" class="module-search mb-3">
                    <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Search student, marks, grade, or feedback">
                    <button class="btn btn-outline-primary" type="submit">Search results</button>
                    @if($search)<a class="btn btn-outline-secondary" href="{{ route('examinations.show', $examination) }}">Clear</a>@endif
                </form>
                @if($results->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table student-table align-middle">
                            <thead><tr><th>Student ID</th><th>Student</th><th>Marks</th><th>Percentage</th><th>Grade</th><th>Points</th><th>Feedback</th></tr></thead>
                            <tbody>
                                @foreach($results as $result)
                                    <tr>
                                        <td>{{ $result->student->reg_no }}</td>
                                        <td>
                                            <span class="person-cell">
                                                <x-profile-avatar :user="$result->student->user" :name="$result->student->user->name ?? $result->student->name" size="sm" />
                                                <span>{{ $result->student->user->name ?? $result->student->name }}</span>
                                            </span>
                                        </td>
                                        <td>{{ $result->marks }} / {{ $examination->max_marks }}</td>
                                        <td>{{ $result->marks === null ? '—' : number_format((float) $result->percentage, 1).'%' }}</td>
                                        <td>{{ $result->grade_letter ?: '—' }}</td>
                                        <td>{{ $result->grade_points === null ? '—' : number_format((float) $result->grade_points, 2) }}</td>
                                        <td>{{ $result->feedback ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="module-empty"><strong>{{ $search ? 'No results matched your search' : 'No examination results yet' }}</strong><span>{{ $search ? 'Try another student, mark, grade, or feedback keyword.' : 'Enrolled students appear here when the results entry form is ready.' }}</span></div>
                @endif
            @endif

            @if(auth()->user()->hasPermission('results.publish') && !$examination->results_published_at)
                <form action="{{ route('examinations.results.publish', $examination) }}" method="POST" class="module-form-actions">
                    @csrf<button class="btn btn-primary px-4" type="submit">Publish results</button>
                </form>
            @endif
        @endif
    </section>
@endsection
