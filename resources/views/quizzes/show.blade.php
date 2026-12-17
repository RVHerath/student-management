@extends('layouts.app')

@section('title', $quiz->title)
@section('page-title', $quiz->title)
@section('page-description', $quiz->courseOffering->course->code.' · '.$quiz->courseOffering->degreeProgram->name.' · '.$quiz->duration_minutes.' minutes')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/pages/quizzes/css/quizzes.css') }}">
@endpush
@section('page-action')<a href="{{ route('quizzes.index') }}" class="btn btn-outline-secondary">Back to quizzes</a>@endsection

@section('content')
    <section class="module-form-card quiz-detail-card">
        <div class="quiz-detail-meta">
            <div><span class="form-hint">Opens</span><strong>{{ $quiz->opens_at->format('M d, Y H:i') }}</strong></div>
            <div><span class="form-hint">Closes</span><strong>{{ $quiz->closes_at->format('M d, Y H:i') }}</strong></div>
            <div><span class="form-hint">Questions</span><strong>{{ $quiz->questions->count() }}</strong></div>
            <div><span class="form-hint">Attempts</span><strong>{{ $quiz->max_attempts }} maximum</strong></div>
        </div>
        @if($quiz->description)<div class="quiz-instructions">{{ $quiz->description }}</div>@endif

        @if($canManage)
            <div class="quiz-admin-actions">
                <span class="status-pill {{ $quiz->status === 'published' ? 'is-active' : 'is-inactive' }}">{{ ucfirst($quiz->status) }}</span>
                @if($quiz->status === 'draft')
                    <form action="{{ route('quizzes.publish', $quiz) }}" method="POST">@csrf<button class="btn btn-primary" type="submit">Publish quiz</button></form>
                @endif
                @if(!$quiz->results_published_at)
                    <form action="{{ route('quizzes.results.publish', $quiz) }}" method="POST">@csrf<button class="btn btn-outline-primary" type="submit">Publish results</button></form>
                @else
                    <span class="text-success small">Results published {{ $quiz->results_published_at->format('M d, Y H:i') }}</span>
                @endif
            </div>
            <div class="quiz-question-preview">
                <h2>Question bank <span class="form-hint">Correct answers are only shown to quiz managers.</span></h2>
                @foreach($quiz->questions as $question)
                    <article class="quiz-preview-question">
                        <div><span class="module-code">{{ strtoupper(str_replace('_', ' ', $question->type)) }} · {{ $question->marks }} marks</span><p>{{ $question->prompt }}</p></div>
                        @if($question->type === 'mcq')
                            <ul>@foreach($question->options as $option)<li>{{ $option }} @if($option === $question->correct_answer)<strong class="text-success">(Correct)</strong>@endif</li>@endforeach</ul>
                        @elseif($question->type === 'true_false')
                            <small class="text-muted">Correct answer: {{ ucfirst($question->correct_answer) }}</small>
                        @else
                            <small class="text-muted">Manual marking required</small>
                        @endif
                    </article>
                @endforeach
            </div>

            <div class="quiz-question-preview">
                <h2>Student attempts</h2>
                <form action="{{ route('quizzes.show', $quiz) }}" method="GET" class="module-search mb-3">
                    <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Search student, status, or score">
                    <button class="btn btn-outline-primary" type="submit">Search attempts</button>
                    @if($search)<a class="btn btn-outline-secondary" href="{{ route('quizzes.show', $quiz) }}">Clear</a>@endif
                </form>
                @forelse($attempts as $attempt)
                    <article class="quiz-preview-question">
                        <div class="quiz-attempt-heading">
                            <div class="person-cell">
                                <x-profile-avatar :user="$attempt->student->user" :name="$attempt->student->user->name ?? $attempt->student->name" size="sm" />
                                <span>
                                    <strong>{{ $attempt->student->user->name ?? $attempt->student->name }}</strong>
                                    <small class="d-block text-muted">{{ $attempt->student->reg_no }} · Attempt {{ $attempt->attempt_number }}</small>
                                </span>
                            </div>
                            <span class="status-pill {{ $attempt->status === 'graded' ? 'is-active' : 'is-inactive' }}">{{ ucfirst(str_replace('_', ' ', $attempt->status)) }} · {{ $attempt->score }} marks</span>
                        </div>
                        @if($attempt->status === 'submitted')
                            <form action="{{ route('quiz-attempts.grade', $attempt) }}" method="POST" class="essay-grading-form">
                                @csrf
                                @foreach($attempt->responses->where('question.type', 'essay') as $response)
                                    <div class="essay-answer">
                                        <strong>{{ $response->question->prompt }}</strong>
                                        <p>{{ $response->answer ?: 'No answer submitted.' }}</p>
                                        <div class="row g-2">
                                            <div class="col-md-3"><label class="form-label">Marks (max {{ $response->question->marks }})</label><input class="form-control" type="number" name="responses[{{ $response->question->id }}][marks]" value="{{ $response->awarded_marks ?? 0 }}" min="0" max="{{ $response->question->marks }}" step="0.01" required></div>
                                            <div class="col-md-9"><label class="form-label">Feedback</label><input class="form-control" name="responses[{{ $response->question->id }}][feedback]" value="{{ $response->feedback }}" maxlength="2000"></div>
                                        </div>
                                    </div>
                                @endforeach
                                <button class="btn btn-primary btn-sm mt-3" type="submit">Save essay marks</button>
                            </form>
                        @endif
                        @if($quiz->results_published_at)
                            @foreach($attempt->responses as $response)
                                @if($response->feedback)<p class="feedback-note mb-0"><strong>{{ $response->question->type === 'essay' ? 'Lecturer feedback' : 'Answer review' }}:</strong> {{ $response->feedback }}</p>@endif
                            @endforeach
                        @endif
                    </article>
                @empty
                    <p class="form-hint">No student attempts have been submitted yet.</p>
                @endforelse
            </div>
        @else
            <div class="quiz-student-actions">
                <div><strong>{{ $attempts->count() }} / {{ $quiz->max_attempts }} attempts used</strong><span class="d-block form-hint">Your results and feedback are visible after the lecturer publishes them.</span></div>
                @if($inProgressAttempt = $attempts->firstWhere('status', 'in_progress'))
                    <a href="{{ route('quiz-attempts.show', $inProgressAttempt) }}" class="btn btn-primary px-4">Continue attempt</a>
                @elseif($quiz->status === 'published' && now()->between($quiz->opens_at, $quiz->closes_at) && $attempts->count() < $quiz->max_attempts)
                    <form action="{{ route('quizzes.attempts.store', $quiz) }}" method="POST">@csrf<button class="btn btn-primary px-4" type="submit">Start quiz</button></form>
                @elseif(now()->lt($quiz->opens_at))
                    <span class="status-pill is-inactive">Opens {{ $quiz->opens_at->format('M d, H:i') }}</span>
                @elseif(now()->gt($quiz->closes_at))
                    <span class="status-pill is-inactive">Quiz closed</span>
                @else
                    <span class="status-pill is-active">Attempt limit reached</span>
                @endif
            </div>
            @if($quiz->results_published_at)
                <div class="quiz-question-preview">
                    <h2>Published attempts and feedback</h2>
                    @foreach($attempts as $attempt)
                        <article class="quiz-preview-question">
                            <strong>Attempt {{ $attempt->attempt_number }} · {{ $attempt->score }} marks</strong>
                            @foreach($attempt->responses as $response)
                                <p class="feedback-note mb-0 mt-2"><strong>{{ $response->question->prompt }}</strong><br>Marks: {{ $response->awarded_marks ?? 'Pending manual mark' }} / {{ $response->question->marks }}<br>{{ $response->feedback ?: 'No feedback provided.' }}</p>
                            @endforeach
                        </article>
                    @endforeach
                </div>
            @endif
        @endif
    </section>
@endsection
