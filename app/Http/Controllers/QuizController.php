<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\CourseOffering;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QuizController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');

        $user = auth()->user();
        $canManage = $user->hasPermission('quizzes.manage');
        if (! $canManage && $user->hasAnyRole(['student'])) {
            abort_unless($user->student, 403, 'No student profile is linked to this account.');
        }

        $quizzes = Quiz::with(['courseOffering.course', 'courseOffering.degreeProgram'])
            ->withCount('questions')
            ->when(! $canManage, function ($query) use ($user) {
                if ($user->student) {
                    $query->where('status', 'published')
                        ->whereHas('courseOffering.enrollments', function ($enrollmentQuery) use ($user) {
                            $enrollmentQuery->where('student_id', $user->student->id)
                                ->where('status', 'enrolled');
                        });
                } else {
                    $query->whereHas('courseOffering', fn ($offeringQuery) => $offeringQuery
                        ->where('lecturer_user_id', $user->id));
                }
            })
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($query) use ($like) {
                    $query->where('title', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhere('status', 'like', $like)
                        ->orWhereHas('courseOffering.course', fn ($courseQuery) => $courseQuery
                            ->where('code', 'like', $like)
                            ->orWhere('name', 'like', $like))
                        ->orWhereHas('courseOffering.degreeProgram', fn ($programQuery) => $programQuery
                            ->where('code', 'like', $like)
                            ->orWhere('name', 'like', $like));
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('quizzes.index', compact('quizzes', 'canManage', 'search'));
    }

    public function create()
    {
        return view('quizzes.create', [
            'offerings' => $this->accessibleOfferings()->with(['course', 'degreeProgram'])
                ->orderByDesc('academic_year')
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'course_offering_id' => ['required', 'integer', 'exists:course_offerings,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:300'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:10'],
            'opens_at' => ['required', 'date'],
            'closes_at' => ['required', 'date', 'after:opens_at'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'questions' => ['required', 'array', 'min:1', 'max:50'],
            'questions.*.type' => ['required', Rule::in(['mcq', 'true_false', 'essay'])],
            'questions.*.prompt' => ['required', 'string', 'max:3000'],
            'questions.*.marks' => ['required', 'numeric', 'gt:0', 'max:1000'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.options.*' => ['nullable', 'string', 'max:255'],
            'questions.*.correct_answer' => ['nullable', 'string', 'max:255'],
        ]);

        $offering = $this->accessibleOfferings()
            ->whereKey($validated['course_offering_id'])
            ->first();
        abort_unless($offering, 403, 'You cannot create a quiz for this course offering.');

        $validated['questions'] = $this->validateQuestionAnswers($validated['questions']);

        $quiz = DB::transaction(function () use ($validated) {
            $questionData = $validated['questions'];
            unset($validated['questions']);
            $quiz = Quiz::create([
                ...$validated,
                'created_by' => auth()->id(),
            ]);

            foreach ($questionData as $index => $question) {
                $quiz->questions()->create([
                    'type' => $question['type'],
                    'prompt' => $question['prompt'],
                    'options' => $question['type'] === 'mcq' ? array_values($question['options']) : null,
                    'correct_answer' => $question['type'] === 'essay' ? null : $question['correct_answer'],
                    'marks' => $question['marks'],
                    'sort_order' => $index,
                ]);
            }

            return $quiz;
        });

        if ($quiz->status === 'published') {
            Announcement::notifyOfferingStudents(
                $offering,
                'Quiz published: '.$quiz->title,
                'A new quiz is available for '.$offering->course->name.'.'
            );
        }

        return redirect()->route('quizzes.index')->with('success', 'Quiz and questions created successfully.');
    }

    public function show(Request $request, Quiz $quiz)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');

        $user = auth()->user();
        $canManage = $user->hasPermission('quizzes.manage');

        if ($canManage) {
            $this->authorizeQuiz($quiz);
        } else {
            abort_unless($quiz->status === 'published', 404);
            abort_unless($user->student, 403, 'No student profile is linked to this account.');
            abort_unless(
                $quiz->courseOffering->enrollments()
                    ->where('student_id', $user->student->id)
                    ->where('status', 'enrolled')
                    ->exists(),
                403,
                'You must be enrolled in this course to access its quizzes.'
            );
        }

        $quiz->load([
            'courseOffering.course',
            'courseOffering.degreeProgram',
            'questions',
        ]);

        $attempts = $quiz->attempts()
            ->with('student.user', 'responses.question')
            ->when(! $canManage, fn ($query) => $query->where('student_id', $user->student->id))
            ->when($canManage && $search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($query) use ($like) {
                    $query->where('status', 'like', $like)
                        ->orWhere('score', 'like', $like)
                        ->orWhere('attempt_number', 'like', $like)
                        ->orWhereHas('student', function ($studentQuery) use ($like) {
                            $studentQuery->where('reg_no', 'like', $like)
                                ->orWhere('name', 'like', $like)
                                ->orWhereHas('user', fn ($userQuery) => $userQuery
                                    ->where('name', 'like', $like)
                                    ->orWhere('email', 'like', $like));
                        });
                });
            })
            ->latest()
            ->get();

        return view('quizzes.show', compact('quiz', 'attempts', 'canManage', 'search'));
    }

    public function publish(Quiz $quiz)
    {
        $this->authorizeQuiz($quiz);
        abort_unless(auth()->user()->hasPermission('quizzes.manage'), 403);
        abort_if($quiz->questions()->count() === 0, 422, 'A quiz must contain questions before it can be published.');

        if ($quiz->status !== 'published') {
            $quiz->update(['status' => 'published']);
            Announcement::notifyOfferingStudents(
                $quiz->courseOffering,
                'Quiz published: '.$quiz->title,
                'A new quiz is available for '.$quiz->courseOffering->course->name.'.'
            );
        }

        return back()->with('success', 'Quiz published for enrolled students.');
    }

    public function startAttempt(Quiz $quiz)
    {
        abort_unless(auth()->user()->student, 403, 'Only students can start a quiz attempt.');
        abort_unless($quiz->status === 'published', 404);
        abort_unless(now()->between($quiz->opens_at, $quiz->closes_at), 403, 'This quiz is not currently open.');

        $student = auth()->user()->student;
        abort_unless(
            $quiz->courseOffering->enrollments()
                ->where('student_id', $student->id)
                ->where('status', 'enrolled')
                ->exists(),
            403,
            'You must be enrolled in this course to attempt its quiz.'
        );

        $attempt = DB::transaction(function () use ($quiz, $student) {
            $attemptNumber = $quiz->attempts()
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->count() + 1;

            if ($attemptNumber > $quiz->max_attempts) {
                throw ValidationException::withMessages([
                    'quiz' => 'You have used all available attempts for this quiz.',
                ]);
            }

            return $quiz->attempts()->create([
                'student_id' => $student->id,
                'attempt_number' => $attemptNumber,
                'started_at' => now(),
            ]);
        });

        return redirect()->route('quiz-attempts.show', $attempt);
    }

    public function showAttempt(QuizAttempt $quizAttempt)
    {
        $this->authorizeAttempt($quizAttempt);
        $quizAttempt->load('quiz.questions', 'responses.question');

        return view('quizzes.attempt', compact('quizAttempt'));
    }

    public function submitAttempt(Request $request, QuizAttempt $quizAttempt)
    {
        $this->authorizeAttempt($quizAttempt);
        abort_unless($quizAttempt->status === 'in_progress', 403, 'This attempt has already been submitted.');

        if (now()->gt($quizAttempt->started_at->copy()->addMinutes($quizAttempt->quiz->duration_minutes))
            || now()->gt($quizAttempt->quiz->closes_at)) {
            return back()->withErrors(['quiz' => 'The quiz time limit has expired; answers can no longer be submitted.']);
        }

        $validated = $request->validate([
            'responses' => ['nullable', 'array'],
            'responses.*' => ['nullable', 'string', 'max:10000'],
        ]);

        $questions = $quizAttempt->quiz->questions;
        $answers = $validated['responses'] ?? [];
        $questionIds = $questions->modelKeys();
        if (array_diff(array_keys($answers), $questionIds)) {
            throw ValidationException::withMessages(['responses' => 'The submitted answer set contains an invalid question.']);
        }

        $autoScore = 0;
        $hasEssay = false;

        DB::transaction(function () use ($questions, $answers, $quizAttempt, &$autoScore, &$hasEssay) {
            foreach ($questions as $question) {
                $answer = trim((string) ($answers[$question->id] ?? ''));
                $isEssay = $question->type === 'essay';
                $awardedMarks = null;
                if ($isEssay) {
                    $hasEssay = true;
                } else {
                    $awardedMarks = mb_strtolower($answer) === mb_strtolower(trim($question->correct_answer))
                        ? $question->marks
                        : 0;
                    $autoScore += $awardedMarks;
                }

                QuizResponse::create([
                    'quiz_attempt_id' => $quizAttempt->id,
                    'quiz_question_id' => $question->id,
                    'answer' => $answer,
                    'awarded_marks' => $awardedMarks,
                ]);
            }

            $quizAttempt->update([
                'status' => $hasEssay ? 'submitted' : 'graded',
                'score' => $autoScore,
                'submitted_at' => now(),
            ]);
        });

        return redirect()->route('quizzes.show', $quizAttempt->quiz)
            ->with('success', 'Your quiz answers have been submitted.');
    }

    public function gradeAttempt(Request $request, QuizAttempt $quizAttempt)
    {
        $this->authorizeQuiz($quizAttempt->quiz);
        abort_unless(auth()->user()->hasPermission('quizzes.manage'), 403);
        abort_unless($quizAttempt->status === 'submitted', 403, 'This attempt is not waiting for manual marking.');

        $validated = $request->validate([
            'responses' => ['required', 'array', 'min:1'],
            'responses.*.marks' => ['required', 'numeric', 'min:0'],
            'responses.*.feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $essayQuestions = $quizAttempt->quiz->questions()->where('type', 'essay')->get()->keyBy('id');
        if (array_diff(array_keys($validated['responses']), $essayQuestions->keys()->all())) {
            throw ValidationException::withMessages(['responses' => 'Only essay questions can receive manual marks.']);
        }

        foreach ($essayQuestions as $question) {
            if (! array_key_exists($question->id, $validated['responses'])) {
                throw ValidationException::withMessages(['responses' => 'Please mark every essay response before saving.']);
            }
            if ($validated['responses'][$question->id]['marks'] > $question->marks) {
                throw ValidationException::withMessages(['responses' => 'Awarded marks cannot exceed the question maximum.']);
            }
        }

        DB::transaction(function () use ($validated, $quizAttempt) {
            foreach ($validated['responses'] as $questionId => $responseData) {
                $quizAttempt->responses()
                    ->where('quiz_question_id', $questionId)
                    ->update([
                        'awarded_marks' => $responseData['marks'],
                        'feedback' => $responseData['feedback'] ?? null,
                    ]);
            }

            $autoMarks = $quizAttempt->responses()->sum('awarded_marks');
            $quizAttempt->update(['status' => 'graded', 'score' => $autoMarks]);
        });

        return back()->with('success', 'Essay answers graded successfully.');
    }

    public function publishResults(Quiz $quiz)
    {
        $this->authorizeQuiz($quiz);
        abort_unless(auth()->user()->hasPermission('quizzes.manage'), 403);
        abort_if($quiz->attempts()->where('status', 'submitted')->exists(), 422, 'Grade all essay responses before publishing results.');

        if (! $quiz->results_published_at) {
            $quiz->update(['results_published_at' => now()]);
            Announcement::notifyOfferingStudents(
                $quiz->courseOffering,
                'Quiz results published: '.$quiz->title,
                'Your quiz results and feedback are now available.'
            );
        }

        return back()->with('success', 'Quiz results and feedback are now available to students.');
    }

    private function accessibleOfferings()
    {
        $user = auth()->user();

        return CourseOffering::query()
            ->when(! $user->hasPermission('course_offerings.manage'), fn ($query) => $query
                ->where('lecturer_user_id', $user->id));
    }

    private function validateQuestionAnswers(array $questions): array
    {
        foreach ($questions as $index => $question) {
            if ($question['type'] === 'mcq') {
                $options = array_values(array_filter(array_map('trim', $question['options'] ?? [])));
                $correctAnswer = trim($question['correct_answer'] ?? '');
                $matchingOption = collect($options)->first(
                    fn ($option) => strcasecmp($option, $correctAnswer) === 0
                );
                if (count($options) < 2 || $matchingOption === null) {
                    throw ValidationException::withMessages([
                        "questions.$index.options" => 'MCQ questions need at least two options and the correct answer must match one of them.',
                    ]);
                }
                $questions[$index]['options'] = $options;
                $questions[$index]['correct_answer'] = $matchingOption;
            } elseif ($question['type'] === 'true_false'
            ) {
                $answer = mb_strtolower(trim($question['correct_answer'] ?? ''));
                if (! in_array($answer, ['true', 'false'], true)) {
                    throw ValidationException::withMessages([
                        "questions.$index.correct_answer" => 'Choose True or False as the correct answer.',
                    ]);
                }
                $questions[$index]['correct_answer'] = $answer;
            }
        }

        return $questions;
    }

    private function authorizeQuiz(Quiz $quiz): void
    {
        if (! auth()->user()->hasPermission('course_offerings.manage')) {
            abort_unless($quiz->courseOffering->lecturer_user_id === auth()->id(), 403);
        }
    }

    private function authorizeAttempt(QuizAttempt $quizAttempt): void
    {
        if (auth()->user()->hasPermission('quizzes.manage')) {
            $this->authorizeQuiz($quizAttempt->quiz);

            return;
        }

        abort_unless(
            auth()->user()->student
                && $quizAttempt->student_id === auth()->user()->student->id,
            403
        );
    }
}
