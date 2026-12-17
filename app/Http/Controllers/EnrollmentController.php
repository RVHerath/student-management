<?php

namespace App\Http\Controllers;

use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EnrollmentController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');

        $user = auth()->user();
        $canManage = $user->hasPermission('enrollments.manage');

        $enrollments = Enrollment::with([
            'student.user',
            'courseOffering.course',
            'courseOffering.degreeProgram',
            'courseOffering.lecturer',
        ])
            ->when(! $canManage, function ($query) use ($user) {
                if ($user->student) {
                    $query->where('student_id', $user->student->id);
                } else {
                    $query->whereHas('courseOffering', function ($offeringQuery) use ($user) {
                        $offeringQuery->where('lecturer_user_id', $user->id);
                    });
                }
            })
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($query) use ($like) {
                    $query->where('status', 'like', $like)
                        ->orWhereHas('student', function ($studentQuery) use ($like) {
                            $studentQuery->where('reg_no', 'like', $like)
                                ->orWhere('name', 'like', $like)
                                ->orWhereHas('user', fn ($userQuery) => $userQuery
                                    ->where('name', 'like', $like)
                                    ->orWhere('email', 'like', $like));
                        })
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

        return view('enrollments.index', [
            'enrollments' => $enrollments,
            'canManage' => $canManage,
            'search' => $search,
            'students' => $canManage
                ? Student::with('user')->where('status', 'active')->orderBy('reg_no')->get()
                : collect(),
            'offerings' => $canManage
                ? CourseOffering::with(['course', 'degreeProgram'])
                    ->where('status', 'open')
                    ->orderBy('academic_year', 'desc')
                    ->get()
                : collect(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('status', 'active')],
            'course_offering_id' => [
                'required',
                'integer',
                Rule::exists('course_offerings', 'id')->where('status', 'open'),
                Rule::unique('enrollments', 'course_offering_id')
                    ->where('student_id', $request->input('student_id')),
            ],
        ]);

        Enrollment::create($validated);

        return redirect()->route('enrollments.index')
            ->with('success', 'Student enrolled successfully.');
    }

    public function update(Request $request, Enrollment $enrollment)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['enrolled', 'pending', 'dropped', 'completed'])],
        ]);

        $enrollment->update($validated);

        return redirect()->route('enrollments.index')
            ->with('success', 'Enrollment status updated.');
    }
}
