<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\DegreeProgram;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');

        $courses = Course::with('degreePrograms')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('courses.index', [
            'courses' => $courses,
            'search' => $search,
            'totalCourses' => Course::count(),
            'activeCourses' => Course::where('status', 'active')->count(),
            'totalCredits' => Course::where('status', 'active')->sum('credits'),
        ]);
    }

    public function create()
    {
        return view('courses.form', [
            'degreePrograms' => DegreeProgram::where('status', 'active')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:courses,code'],
            'name' => ['required', 'string', 'max:255'],
            'credits' => ['required', 'integer', 'min:1', 'max:30'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'degree_program_ids' => ['required', 'array', 'min:1'],
            'degree_program_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('degree_programs', 'id')->where('status', 'active'),
            ],
        ]);

        DB::transaction(function () use ($validated) {
            $programIds = $validated['degree_program_ids'];
            unset($validated['degree_program_ids']);
            $course = Course::create($validated);
            $course->degreePrograms()->sync($programIds);
        });

        return redirect()->route('courses.index')
            ->with('success', 'Course created successfully.');
    }

    public function edit(Course $course)
    {
        $course->load('degreePrograms');

        return view('courses.form', [
            'course' => $course,
            'degreePrograms' => DegreeProgram::where('status', 'active')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(Request $request, Course $course)
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('courses', 'code')->ignore($course->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'credits' => ['required', 'integer', 'min:1', 'max:30'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'degree_program_ids' => ['required', 'array', 'min:1'],
            'degree_program_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('degree_programs', 'id')->where('status', 'active'),
            ],
        ]);

        DB::transaction(function () use ($validated, $course) {
            $programIds = $validated['degree_program_ids'];
            unset($validated['degree_program_ids']);
            $course->update($validated);
            $course->degreePrograms()->sync($programIds);
        });

        return redirect()->route('courses.index')
            ->with('success', 'Course updated successfully.');
    }
}
