@extends('layouts.app')

@section('title', 'Quiz Attempt')
@section('page-title', $quizAttempt->quiz->title)
@section('page-description', $quizAttempt->quiz->courseOffering->course->code.' · Attempt '.$quizAttempt->attempt_number)
@section('page-action')<a href="{{ route('quizzes.show', $quizAttempt->quiz) }}" class="btn btn-outline-secondary">Back to quiz</a>@endsection

@section('content')
    <section class="module-form-card quiz-attempt-card">
        @if($quizAttempt->status === 'in_progress')
            <div class="quiz-timer" id="quizTimer" data-expires="{{ $quizAttempt->started_at->copy()->addMinutes($quizAttempt->quiz->duration_minutes)->timestamp }}">Time remaining <strong>--:--</strong></div>
            @if($quizAttempt->quiz->description)<div class="quiz-instructions">{{ $quizAttempt->quiz->description }}</div>@endif
            <form action="{{ route('quiz-attempts.submit', $quizAttempt) }}" method="POST" id="quizAttemptForm">
                @csrf
                @foreach($quizAttempt->quiz->questions as $index => $question)
                    <fieldset class="quiz-attempt-question">
                        <legend><span class="form-mark">{{ $loop->iteration }}</span><span>{{ $question->prompt }} <small>({{ $question->marks }} marks)</small></span></legend>
                        @if($question->type === 'mcq')
                            @foreach($question->options as $optionIndex => $option)
                                <label class="quiz-answer-option"><input type="radio" name="responses[{{ $question->id }}]" value="{{ $option }}"><span>{{ $option }}</span></label>
                            @endforeach
                        @elseif($question->type === 'true_false')
                            @foreach(['true' => 'True', 'false' => 'False'] as $value => $label)
                                <label class="quiz-answer-option"><input type="radio" name="responses[{{ $question->id }}]" value="{{ $value }}"><span>{{ $label }}</span></label>
                            @endforeach
                        @else
                            <textarea class="form-control" name="responses[{{ $question->id }}]" rows="5" maxlength="10000" placeholder="Write your answer here..."></textarea>
                        @endif
                    </fieldset>
                @endforeach
                <div class="module-form-actions"><button class="btn btn-primary px-4" type="submit">Submit answers</button></div>
            </form>
            <script>
                (() => {
                    const timer = document.getElementById('quizTimer');
                    const expires = Number(timer.dataset.expires) * 1000;
                    const update = () => {
                        const seconds = Math.max(0, Math.floor((expires - Date.now()) / 1000));
                        timer.querySelector('strong').textContent = `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
                        if (seconds === 0) timer.classList.add('timer-expired');
                    };
                    update();
                    window.setInterval(update, 1000);
                })();
            </script>
        @else
            <div class="quiz-attempt-complete">
                <span class="form-mark"><x-ui-icon name="check" /></span>
                <h2>Attempt submitted</h2>
                @if($quizAttempt->quiz->results_published_at)
                    <p>Your score: <strong>{{ $quizAttempt->score }} marks</strong></p>
                    <p class="form-hint">Published feedback is available on the quiz page.</p>
                @else
                    <p class="form-hint">Your results will appear here after the lecturer publishes them.</p>
                @endif
            </div>
        @endif
    </section>
@endsection
