@extends('layouts.app')

@section('title', 'Create Quiz')
@section('page-title', 'Create a quiz')
@section('page-description', 'Build a quiz with multiple-choice, true/false, and essay questions.')
@section('page-action')<a href="{{ route('quizzes.index') }}" class="btn btn-outline-secondary">Back to quizzes</a>@endsection

@section('content')
    <section class="module-form-card quiz-form-card">
        <form action="{{ route('quizzes.store') }}" method="POST" id="quizForm">
            @csrf
            <div class="module-form-heading"><span class="form-mark">05</span><div><h2>Quiz settings</h2><p>Choose an offering and set the availability window and time limit.</p></div></div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="title">Quiz title</label>
                    <input class="form-control" id="title" name="title" value="{{ old('title') }}" maxlength="255" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="course_offering_id">Course offering</label>
                    <select class="form-select" name="course_offering_id" id="course_offering_id" required>
                        <option value="">Select an offering</option>
                        @foreach($offerings as $offering)
                            <option value="{{ $offering->id }}" @selected(old('course_offering_id') == $offering->id)>{{ $offering->course->code }} · {{ $offering->degreeProgram->code }} · {{ $offering->academic_year }} S{{ $offering->semester }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="description">Instructions <span class="text-muted">(optional)</span></label>
                    <textarea class="form-control" name="description" id="description" rows="2" maxlength="5000">{{ old('description') }}</textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="duration_minutes">Time limit (minutes)</label>
                    <input class="form-control" type="number" id="duration_minutes" name="duration_minutes" value="{{ old('duration_minutes', 30) }}" min="1" max="300" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="max_attempts">Maximum attempts</label>
                    <input class="form-control" type="number" id="max_attempts" name="max_attempts" value="{{ old('max_attempts', 1) }}" min="1" max="10" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="status">Publication</label>
                    <select class="form-select" name="status" id="status" required>
                        <option value="draft" @selected(old('status', 'draft') === 'draft')>Save as draft</option>
                        <option value="published" @selected(old('status') === 'published')>Publish when created</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="opens_at">Opens at</label>
                    <input class="form-control" type="datetime-local" name="opens_at" id="opens_at" value="{{ old('opens_at', now()->format('Y-m-d\TH:i')) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="closes_at">Closes at</label>
                    <input class="form-control" type="datetime-local" name="closes_at" id="closes_at" value="{{ old('closes_at', now()->addHours(2)->format('Y-m-d\TH:i')) }}" required>
                </div>
            </div>

            <div class="quiz-question-builder">
                <div class="quiz-builder-heading"><div><h2>Questions</h2><p>At least one question is required. Essay responses are marked manually.</p></div><button class="btn btn-outline-primary" type="button" id="addQuestion"><x-ui-icon name="plus" /> Add question</button></div>
                <div id="questions">
                    @php($oldQuestions = old('questions', [['type' => 'mcq', 'prompt' => '', 'marks' => 1, 'options' => ['', '', '', ''], 'correct_answer' => '']]))
                    @foreach($oldQuestions as $index => $question)
                        <fieldset class="quiz-question-card" data-question>
                            <legend>Question <span data-number>{{ $loop->iteration }}</span></legend>
                            <button class="remove-question" type="button" aria-label="Remove question">Remove</button>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Question type</label>
                                    <select class="form-select question-type" name="questions[{{ $index }}][type]" required>
                                        @foreach(['mcq' => 'Multiple choice', 'true_false' => 'True / False', 'essay' => 'Essay'] as $value => $label)
                                            <option value="{{ $value }}" @selected(($question['type'] ?? 'mcq') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Marks</label>
                                    <input class="form-control" type="number" name="questions[{{ $index }}][marks]" value="{{ $question['marks'] ?? 1 }}" min="0.5" step="0.5" max="1000" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Question prompt</label>
                                    <textarea class="form-control" name="questions[{{ $index }}][prompt]" rows="2" maxlength="3000" required>{{ $question['prompt'] ?? '' }}</textarea>
                                </div>
                                <div class="col-12 options-fields">
                                    <label class="form-label">Answer options <span class="text-muted">(MCQ only; at least two)</span></label>
                                    <div class="row g-2">
                                        @for($optionIndex = 0; $optionIndex < 4; $optionIndex++)
                                            <div class="col-md-3"><input class="form-control" name="questions[{{ $index }}][options][]" value="{{ $question['options'][$optionIndex] ?? '' }}" placeholder="Option {{ $optionIndex + 1 }}" maxlength="255"></div>
                                        @endfor
                                    </div>
                                </div>
                                <div class="col-md-6 correct-answer-field">
                                    <label class="form-label">Correct answer</label>
                                    <input class="form-control" name="questions[{{ $index }}][correct_answer]" value="{{ $question['correct_answer'] ?? '' }}" placeholder="For True/False, enter true or false" maxlength="255">
                                </div>
                            </div>
                        </fieldset>
                    @endforeach
                </div>
            </div>
            <div class="module-form-actions">
                <a href="{{ route('quizzes.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button class="btn btn-primary px-4" type="submit">Save quiz</button>
            </div>
        </form>
    </section>

    <template id="questionTemplate">
        <fieldset class="quiz-question-card" data-question>
            <legend>Question <span data-number></span></legend>
            <button class="remove-question" type="button" aria-label="Remove question">Remove</button>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Question type</label><select class="form-select question-type" data-field="type" required><option value="mcq">Multiple choice</option><option value="true_false">True / False</option><option value="essay">Essay</option></select></div>
                <div class="col-md-2"><label class="form-label">Marks</label><input class="form-control" type="number" data-field="marks" value="1" min="0.5" step="0.5" max="1000" required></div>
                <div class="col-md-6"><label class="form-label">Question prompt</label><textarea class="form-control" data-field="prompt" rows="2" maxlength="3000" required></textarea></div>
                <div class="col-12 options-fields"><label class="form-label">Answer options <span class="text-muted">(MCQ only; at least two)</span></label><div class="row g-2">
                    <div class="col-md-3"><input class="form-control" data-option placeholder="Option 1" maxlength="255"></div>
                    <div class="col-md-3"><input class="form-control" data-option placeholder="Option 2" maxlength="255"></div>
                    <div class="col-md-3"><input class="form-control" data-option placeholder="Option 3" maxlength="255"></div>
                    <div class="col-md-3"><input class="form-control" data-option placeholder="Option 4" maxlength="255"></div>
                </div></div>
                <div class="col-md-6 correct-answer-field"><label class="form-label">Correct answer</label><input class="form-control" data-field="correct_answer" placeholder="For True/False, enter true or false" maxlength="255"></div>
            </div>
        </fieldset>
    </template>
    <script>
        (() => {
            const list = document.getElementById('questions');
            const template = document.getElementById('questionTemplate');
            const refresh = () => {
                [...list.querySelectorAll('[data-question]')].forEach((card, index) => {
                    card.querySelector('[data-number]').textContent = index + 1;
                    const type = card.querySelector('.question-type').value;
                    card.querySelector('.options-fields').hidden = type !== 'mcq';
                    card.querySelector('.correct-answer-field').hidden = type === 'essay';
                });
            };
            const addQuestion = () => {
                const index = Date.now() + Math.floor(Math.random() * 1000);
                const card = template.content.firstElementChild.cloneNode(true);
                card.querySelectorAll('[data-field]').forEach((field) => {
                    field.name = `questions[${index}][${field.dataset.field}]`;
                });
                card.querySelectorAll('[data-option]').forEach((field) => {
                    field.name = `questions[${index}][options][]`;
                });
                list.append(card);
                refresh();
            };
            document.getElementById('addQuestion').addEventListener('click', addQuestion);
            list.addEventListener('click', (event) => {
                if (event.target.closest('.remove-question')) {
                    const cards = list.querySelectorAll('[data-question]');
                    if (cards.length > 1) event.target.closest('[data-question]').remove();
                    refresh();
                }
            });
            list.addEventListener('change', (event) => {
                if (event.target.matches('.question-type')) refresh();
            });
            refresh();
        })();
    </script>
@endsection
