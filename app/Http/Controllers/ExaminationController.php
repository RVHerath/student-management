<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\CourseOffering;
use App\Models\Examination;
use App\Models\ExamResult;
use App\Services\GradeScale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExaminationController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');

        $user = auth()->user();
        $canManage = $user->hasPermission('examinations.manage');

        $examinations = Examination::with(['courseOffering.course', 'courseOffering.degreeProgram'])
            ->when(! $canManage, function ($query) use ($user) {
                if ($user->student) {
                    $query->whereHas('courseOffering.enrollments', fn ($enrollmentQuery) => $enrollmentQuery
                        ->where('student_id', $user->student->id)
                        ->where('status', 'enrolled'));
                } else {
                    $query->whereHas('courseOffering', fn ($offeringQuery) => $offeringQuery
                        ->where('lecturer_user_id', $user->id));
                }
            })
            ->when($search !== '', function ($query) use ($search) {
            $like = '%'.$search.'%';
            $query->where(function ($query) use ($like) {
                $query->where('title', 'like', $like)
                    ->orWhere('type', 'like', $like)
                    ->orWhereHas('courseOffering.course', fn ($courseQuery) => $courseQuery
                        ->where('code', 'like', $like)
                        ->orWhere('name', 'like', $like))
                    ->orWhereHas('courseOffering.degreeProgram', fn ($programQuery) => $programQuery
                        ->where('code', 'like', $like)
                        ->orWhere('name', 'like', $like));
            });
            })
            ->latest('scheduled_at')
            ->paginate(12)
            ->withQueryString();

        return view('examinations.index', compact('examinations', 'canManage', 'search'));
    }

    public function create()
    {
        return view('examinations.create', [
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
            'type' => ['required', Rule::in(['midterm', 'final', 'practical', 'other'])],
            'scheduled_at' => ['required', 'date'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'max_marks' => ['required', 'numeric', 'gt:0', 'max:10000'],
        ]);

        $offering = $this->accessibleOfferings()->whereKey($validated['course_offering_id'])->exists();
        abort_unless($offering, 403, 'You cannot schedule an examination for this offering.');

        $examination = Examination::create([
            ...$validated,
            'created_by' => auth()->id(),
        ]);
        $examination->load('courseOffering.course');
        Announcement::notifyOfferingStudents(
            $examination->courseOffering,
            'Examination scheduled: '.$examination->title,
            'An examination for '.$examination->courseOffering->course->name.' has been scheduled for '
                .$examination->scheduled_at->format('M d, Y g:i A').'.'
        );

        return redirect()->route('examinations.index')->with('success', 'Examination scheduled successfully.');
    }

    public function show(Request $request, Examination $examination)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');

        $user = auth()->user();
        $canManage = $user->hasPermission('examinations.manage');
        $canEnterResults = $user->hasPermission('results.enter');
        $isStudent = $user->hasAnyRole(['student']) && ! $canManage;

        $this->authorizeExamination($examination, $isStudent);

        if ($isStudent) {
            abort_unless($user->student, 403, 'No student profile is linked to this account.');
            abort_unless(
                $examination->courseOffering->enrollments()
                    ->where('student_id', $user->student->id)
                    ->where('status', 'enrolled')
                    ->exists(),
                403,
                'You must be enrolled in this course to view its examination.'
            );
            $results = $examination->results()
                ->where('student_id', $user->student->id)
                ->with('student.user')
                ->get();
        } elseif ($canEnterResults || $user->hasPermission('results.publish')) {
            $results = $examination->results()->with('student.user')->orderBy('student_id')->get();
        } else {
            $results = collect();
        }

        $examination->load(['courseOffering.course', 'courseOffering.degreeProgram']);
        $students = ($canEnterResults && ! $examination->results_published_at)
            ? $examination->courseOffering->enrollments()
                ->where('status', 'enrolled')
                ->with('student.user')
                ->get()
                ->pluck('student')
                ->filter()
            : collect();

        if (
            $search !== ''
            && ! $isStudent
            && (! $canEnterResults || $examination->results_published_at || $students->isEmpty())
        ) {
            $needle = mb_strtolower($search);
            $results = $results->filter(function ($result) use ($needle) {
                $values = [
                    $result->student->reg_no,
                    $result->student->name,
                    $result->student->user?->name,
                    $result->student->user?->email,
                    (string) $result->marks,
                    $result->grade_letter,
                    $result->feedback,
                ];

                foreach ($values as $value) {
                    if ($value !== null && mb_stripos((string) $value, $needle) !== false) {
                        return true;
                    }
                }

                return false;
            });
        }

        return view('examinations.show', compact(
            'examination',
            'results',
            'students',
            'isStudent',
            'canEnterResults',
            'search'
        ));
    }

    public function storeResults(Request $request, Examination $examination)
    {
        abort_unless(auth()->user()->hasPermission('results.enter'), 403);
        $this->authorizeExamination($examination);
        abort_if($examination->results_published_at, 403, 'Published results cannot be changed.');

        $validated = $request->validate([
            'results' => ['required', 'array', 'min:1'],
            'results.*.student_id' => ['required', 'integer', 'distinct'],
            'results.*.marks' => ['required', 'numeric', 'min:0'],
            'results.*.feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $eligibleStudentIds = $examination->courseOffering->enrollments()
            ->where('status', 'enrolled')
            ->pluck('student_id')
            ->all();

        foreach ($validated['results'] as $entry) {
            if (! in_array($entry['student_id'], $eligibleStudentIds)) {
                throw ValidationException::withMessages([
                    'results' => 'Marks can only be recorded for students enrolled in this course offering.',
                ]);
            }
            if ($entry['marks'] > $examination->max_marks) {
                throw ValidationException::withMessages([
                    'results' => 'Marks cannot exceed the examination maximum.',
                ]);
            }
        }

        DB::transaction(function () use ($validated, $examination) {
            foreach ($validated['results'] as $entry) {
                $percentage = ((float) $entry['marks'] / (float) $examination->max_marks) * 100;
                $grade = app(GradeScale::class)->forPercentage($percentage);

                ExamResult::updateOrCreate(
                    [
                        'examination_id' => $examination->id,
                        'student_id' => $entry['student_id'],
                    ],
                    [
                        'entered_by' => auth()->id(),
                        'marks' => $entry['marks'],
                        'feedback' => $entry['feedback'] ?? null,
                        'percentage' => round($percentage, 2),
                        'grade_letter' => $grade['letter'],
                        'grade_points' => $grade['points'],
                    ]
                );
            }
        });

        return back()->with('success', 'Examination marks saved.');
    }

    public function publishResults(Examination $examination)
    {
        abort_unless(auth()->user()->hasPermission('results.publish'), 403);
        $this->authorizeExamination($examination);
        abort_if($examination->results_published_at, 422, 'Examination results have already been published.');

        $expectedStudentIds = $examination->courseOffering->enrollments()
            ->where('status', 'enrolled')
            ->pluck('student_id');
        $markedStudentIds = $examination->results()
            ->whereNotNull('marks')
            ->pluck('student_id');

        if ($expectedStudentIds->diff($markedStudentIds)->isNotEmpty()) {
            throw ValidationException::withMessages([
                'results' => 'Enter marks for every enrolled student before publishing results.',
            ]);
        }

        $examination->update(['results_published_at' => now()]);
        Announcement::notifyOfferingStudents(
            $examination->courseOffering,
            'Examination results published: '.$examination->title,
            'Your examination results are now available.'
        );

        return back()->with('success', 'Examination results have been published.');
    }

    private function accessibleOfferings()
    {
        $user = auth()->user();

        return CourseOffering::query()
            ->when(! $user->hasPermission('course_offerings.manage'), fn ($query) => $query
                ->where('lecturer_user_id', $user->id));
    }

    private function authorizeExamination(Examination $examination, bool $isStudent = false): void
    {
        if (! $isStudent && ! auth()->user()->hasPermission('course_offerings.manage')) {
            abort_unless($examination->courseOffering->lecturer_user_id === auth()->id(), 403);
        }
    }
}
