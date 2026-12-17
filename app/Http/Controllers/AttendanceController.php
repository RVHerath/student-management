<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\CourseOffering;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');

        $user = auth()->user();

        if ($user->hasAnyRole(['student']) && ! $user->hasPermission('attendance.mark')) {
            $student = $user->student;
            abort_unless($student, 403, 'No student profile is linked to this account.');

            $records = AttendanceRecord::with([
                'attendanceSession.courseOffering.course',
                'attendanceSession.courseOffering.degreeProgram',
            ])
                ->where('student_id', $student->id)
                ->when($search !== '', function ($query) use ($search) {
                    $like = '%'.$search.'%';
                    $query->where(function ($query) use ($like) {
                        $query->where('status', 'like', $like)
                            ->orWhereHas('attendanceSession', function ($sessionQuery) use ($like) {
                                $sessionQuery->where('topic', 'like', $like)
                                    ->orWhere('held_on', 'like', $like)
                                    ->orWhereHas('courseOffering.course', fn ($courseQuery) => $courseQuery
                                        ->where('code', 'like', $like)
                                        ->orWhere('name', 'like', $like))
                                    ->orWhereHas('courseOffering.degreeProgram', fn ($programQuery) => $programQuery
                                        ->where('code', 'like', $like)
                                        ->orWhere('name', 'like', $like));
                            })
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
                ->paginate(12)
                ->withQueryString();

            $markedCount = AttendanceRecord::where('student_id', $student->id)
                ->whereIn('status', ['present', 'absent', 'late'])
                ->count();
            $attendedCount = AttendanceRecord::where('student_id', $student->id)
                ->whereIn('status', ['present', 'late'])
                ->count();

            return view('attendance.index', [
                'studentView' => true,
                'records' => $records,
                'sessions' => null,
                'offerings' => collect(),
                'search' => $search,
                'attendanceRate' => $markedCount > 0 ? round($attendedCount / $markedCount * 100, 1) : 0,
                'markedCount' => $markedCount,
            ]);
        }

        $visibleSessions = AttendanceSession::query()
            ->whereHas('courseOffering', function ($query) use ($user) {
                if (! $user->hasPermission('course_offerings.manage')) {
                    $query->where('lecturer_user_id', $user->id);
                }
            });

        $sessions = (clone $visibleSessions)
            ->with(['courseOffering.course', 'courseOffering.degreeProgram', 'creator'])
            ->withCount('records')
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($query) use ($like) {
                    $query->where('topic', 'like', $like)
                        ->orWhere('held_on', 'like', $like)
                        ->orWhereHas('courseOffering.course', fn ($courseQuery) => $courseQuery
                            ->where('code', 'like', $like)
                            ->orWhere('name', 'like', $like))
                        ->orWhereHas('courseOffering.degreeProgram', fn ($programQuery) => $programQuery
                            ->where('code', 'like', $like)
                            ->orWhere('name', 'like', $like))
                        ->orWhereHas('records.student', function ($studentQuery) use ($like) {
                            $studentQuery->where('reg_no', 'like', $like)
                                ->orWhere('name', 'like', $like)
                                ->orWhereHas('user', fn ($userQuery) => $userQuery
                                    ->where('name', 'like', $like)
                                    ->orWhere('email', 'like', $like));
                        });
                });
            })
            ->latest('held_on')
            ->paginate(12)
            ->withQueryString();

        $canMark = $user->hasPermission('attendance.mark');
        $offerings = $canMark
            ? CourseOffering::with(['course', 'degreeProgram'])
                ->where(function ($query) use ($user) {
                    if (! $user->hasPermission('course_offerings.manage')) {
                        $query->where('lecturer_user_id', $user->id);
                    }
                })
                ->orderByDesc('academic_year')
                ->get()
            : collect();

        $visibleRecords = AttendanceRecord::whereHas('attendanceSession', function ($query) use ($user) {
            $query->whereHas('courseOffering', function ($offeringQuery) use ($user) {
                if (! $user->hasPermission('course_offerings.manage')) {
                    $offeringQuery->where('lecturer_user_id', $user->id);
                }
            });
        });
        $markedCount = (clone $visibleRecords)
            ->whereIn('status', ['present', 'absent', 'late'])
            ->count();
        $attendedCount = (clone $visibleRecords)
            ->whereIn('status', ['present', 'late'])
            ->count();

        return view('attendance.index', [
            'studentView' => false,
            'records' => null,
            'sessions' => $sessions,
            'search' => $search,
            'offerings' => $offerings,
            'canMark' => $canMark,
            'attendanceRate' => $markedCount > 0 ? round($attendedCount / $markedCount * 100, 1) : 0,
            'markedCount' => $markedCount,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'course_offering_id' => ['required', 'integer', 'exists:course_offerings,id'],
            'held_on' => ['required', 'date', 'before_or_equal:today'],
            'topic' => ['nullable', 'string', 'max:255'],
        ]);

        $offeringQuery = CourseOffering::whereKey($validated['course_offering_id']);
        if (! auth()->user()->hasPermission('course_offerings.manage')) {
            $offeringQuery->where('lecturer_user_id', auth()->id());
        }
        abort_unless($offeringQuery->exists(), 403, 'You cannot mark attendance for this course offering.');

        $request->validate([
            'held_on' => [
                Rule::unique('attendance_sessions', 'held_on')
                    ->where('course_offering_id', $validated['course_offering_id']),
            ],
        ]);

        AttendanceSession::create([
            ...$validated,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('attendance.index')
            ->with('success', 'Attendance session created. Mark the enrolled students below.');
    }

    public function show(Request $request, AttendanceSession $attendanceSession)
    {
        abort_unless(auth()->user()->hasPermission('attendance.mark'), 403);
        $this->authorizeOffering($attendanceSession->courseOffering);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');

        $attendanceSession->load([
            'courseOffering.course',
            'courseOffering.degreeProgram',
            'records',
        ]);

        $students = $attendanceSession->courseOffering->enrollments()
            ->where('status', 'enrolled')
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->whereHas('student', function ($studentQuery) use ($like) {
                    $studentQuery->where('reg_no', 'like', $like)
                        ->orWhere('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhereHas('user', fn ($userQuery) => $userQuery
                            ->where('name', 'like', $like)
                            ->orWhere('email', 'like', $like));
                });
            })
            ->with('student.user')
            ->get()
            ->map(fn ($enrollment) => $enrollment->student)
            ->filter()
            ->values();
        $recordsByStudent = $attendanceSession->records->keyBy('student_id');

        return view('attendance.show', compact('attendanceSession', 'students', 'recordsByStudent', 'search'));
    }

    public function update(Request $request, AttendanceSession $attendanceSession)
    {
        abort_unless(auth()->user()->hasPermission('attendance.mark'), 403);
        $this->authorizeOffering($attendanceSession->courseOffering);

        $validated = $request->validate([
            'attendance' => ['required', 'array', 'min:1'],
            'attendance.*.student_id' => ['required', 'integer', 'distinct'],
            'attendance.*.status' => ['required', Rule::in(['present', 'absent', 'late', 'excused'])],
        ]);

        $eligibleStudentIds = $attendanceSession->courseOffering->enrollments()
            ->where('status', 'enrolled')
            ->pluck('student_id')
            ->all();
        $submittedStudentIds = collect($validated['attendance'])
            ->pluck('student_id')
            ->all();

        if (array_diff($submittedStudentIds, $eligibleStudentIds)) {
            throw ValidationException::withMessages([
                'attendance' => 'Attendance can only be recorded for students enrolled in this course offering.',
            ]);
        }

        DB::transaction(function () use ($validated, $attendanceSession) {
            foreach ($validated['attendance'] as $entry) {
                AttendanceRecord::updateOrCreate(
                    [
                        'attendance_session_id' => $attendanceSession->id,
                        'student_id' => $entry['student_id'],
                    ],
                    [
                        'status' => $entry['status'],
                        'marked_by' => auth()->id(),
                    ]
                );
            }
        });

        return redirect()->route('attendance.sessions.show', $attendanceSession)
            ->with('success', 'Attendance has been saved.');
    }

    private function authorizeOffering(CourseOffering $offering): void
    {
        if (! auth()->user()->hasPermission('course_offerings.manage')) {
            abort_unless($offering->lecturer_user_id === auth()->id(), 403);
        }
    }
}
