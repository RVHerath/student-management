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
    public function index()
    {
        $user = auth()->user();

        if ($user->hasAnyRole(['student']) && ! $user->hasPermission('attendance.mark')) {
            $student = $user->student;
            abort_unless($student, 403, 'No student profile is linked to this account.');

            $records = AttendanceRecord::with([
                'attendanceSession.courseOffering.course',
                'attendanceSession.courseOffering.degreeProgram',
            ])
                ->where('student_id', $student->id)
                ->latest()
                ->paginate(12);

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
            ->latest('held_on')
            ->paginate(12);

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

    public function show(AttendanceSession $attendanceSession)
    {
        abort_unless(auth()->user()->hasPermission('attendance.mark'), 403);
        $this->authorizeOffering($attendanceSession->courseOffering);

        $attendanceSession->load([
            'courseOffering.course',
            'courseOffering.degreeProgram',
            'courseOffering.enrollments' => fn ($query) => $query
                ->where('status', 'enrolled')
                ->with(['student.user', 'student']),
            'records',
        ]);

        $students = $attendanceSession->courseOffering->enrollments
            ->map(fn ($enrollment) => $enrollment->student)
            ->filter()
            ->values();
        $recordsByStudent = $attendanceSession->records->keyBy('student_id');

        return view('attendance.show', compact('attendanceSession', 'students', 'recordsByStudent'));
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
