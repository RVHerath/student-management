<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseOffering;
use App\Models\DegreeProgram;
use App\Models\User;
use App\Services\AcademicScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CourseOfferingController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'academic_year' => ['nullable', 'string', 'max:9'],
            'semester' => ['nullable', 'integer', Rule::in([1, 2])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');

        $user = auth()->user();
        $visibleOfferings = app(AcademicScope::class)->offerings($user);
        if ($user->student) {
            $visibleOfferings->where('status', 'open');
        }

        $offerings = (clone $visibleOfferings)
            ->with(['course', 'degreeProgram', 'lecturer'])
            ->when($filters['academic_year'] ?? null, fn ($query, $year) => $query->where('academic_year', $year))
            ->when($filters['semester'] ?? null, fn ($query, $semester) => $query->where('semester', $semester))
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($query) use ($like) {
                    $query->where('academic_year', 'like', $like)
                        ->orWhere('semester', 'like', $like)
                        ->orWhereHas('course', fn ($courseQuery) => $courseQuery
                            ->where('code', 'like', $like)
                            ->orWhere('name', 'like', $like))
                        ->orWhereHas('degreeProgram', fn ($programQuery) => $programQuery
                            ->where('code', 'like', $like)
                            ->orWhere('name', 'like', $like))
                        ->orWhereHas('lecturer', fn ($lecturerQuery) => $lecturerQuery
                            ->where('name', 'like', $like)
                            ->orWhere('email', 'like', $like));
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('course-offerings.index', [
            'offerings' => $offerings,
            'filters' => $filters,
            'search' => $search,
            'totalOfferings' => (clone $visibleOfferings)->count(),
            'openOfferings' => (clone $visibleOfferings)->where('status', 'open')->count(),
            'assignedOfferings' => (clone $visibleOfferings)->whereNotNull('lecturer_user_id')->count(),
        ]);
    }

    public function create()
    {
        return view('course-offerings.form', $this->formOptions());
    }

    public function store(Request $request)
    {
        $validated = $this->validateOffering($request);
        CourseOffering::create($validated);

        return redirect()->route('course-offerings.index')
            ->with('success', 'Course offering created successfully.');
    }

    public function edit(CourseOffering $courseOffering)
    {
        return view('course-offerings.form', array_merge(
            $this->formOptions(),
            ['offering' => $courseOffering]
        ));
    }

    public function update(Request $request, CourseOffering $courseOffering)
    {
        $courseOffering->update($this->validateOffering($request, $courseOffering->id));

        return redirect()->route('course-offerings.index')
            ->with('success', 'Course offering updated successfully.');
    }

    private function formOptions(): array
    {
        return [
            'courses' => Course::with('degreePrograms')
                ->where('status', 'active')
                ->orderBy('code')
                ->get(),
            'degreePrograms' => DegreeProgram::where('status', 'active')
                ->orderBy('name')
                ->get(),
            'lecturers' => User::where('status', 'active')
                ->whereHas('roles', function ($query) {
                    $query->where('slug', 'lecturer')
                        ->where('roles.status', 'active');
                })
                ->orderBy('name')
                ->get(),
        ];
    }

    private function validateOffering(Request $request, ?int $ignoreOfferingId = null): array
    {
        $validator = Validator::make($request->all(), [
            'course_id' => [
                'required',
                'integer',
                Rule::exists('courses', 'id')->where('status', 'active'),
                Rule::unique('course_offerings', 'course_id')
                    ->where(fn ($query) => $query
                        ->where('degree_program_id', $request->input('degree_program_id'))
                        ->where('academic_year', $request->input('academic_year'))
                        ->where('semester', $request->input('semester')))
                    ->ignore($ignoreOfferingId),
            ],
            'degree_program_id' => [
                'required',
                'integer',
                Rule::exists('degree_programs', 'id')->where('status', 'active'),
            ],
            'lecturer_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('status', 'active'),
            ],
            'academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', 'integer', Rule::in([1, 2])],
            'status' => ['required', Rule::in(['open', 'closed'])],
        ]);

        $validator->after(function ($validator) use ($request) {
            $course = Course::with('degreePrograms')->find($request->input('course_id'));
            if ($course && ! $course->degreePrograms->contains('id', (int) $request->input('degree_program_id'))) {
                $validator->errors()->add('degree_program_id', 'Select a program linked to this course.');
            }

            $lecturerId = $request->input('lecturer_user_id');
            if ($lecturerId) {
                $lecturer = User::with('roles')->where('status', 'active')->find($lecturerId);
                if (! $lecturer || ! $lecturer->hasAnyRole(['lecturer'])) {
                    $validator->errors()->add('lecturer_user_id', 'Select an active lecturer account.');
                }
            }
        });

        return $validator->validate();
    }
}
