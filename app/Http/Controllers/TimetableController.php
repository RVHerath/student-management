<?php

namespace App\Http\Controllers;

use App\Models\CourseOffering;
use App\Models\TimetableEntry;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TimetableController extends Controller
{
    private const WEEKDAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    public function index()
    {
        $user = auth()->user();
        $entries = TimetableEntry::with(['courseOffering.course', 'courseOffering.degreeProgram', 'courseOffering.lecturer'])
            ->whereHas('courseOffering', function ($query) use ($user) {
                if ($user->student) {
                    $query->whereHas('enrollments', fn ($enrollmentQuery) => $enrollmentQuery
                        ->where('student_id', $user->student->id)
                        ->where('status', 'enrolled'));
                } elseif (! $user->hasPermission('timetable.manage')) {
                    $query->where('lecturer_user_id', $user->id);
                }
            })
            ->orderBy('weekday')
            ->orderBy('starts_at')
            ->paginate(20);

        return view('timetable.index', [
            'entries' => $entries,
            'weekdays' => self::WEEKDAYS,
            'canManage' => $user->hasPermission('timetable.manage'),
        ]);
    }

    public function create()
    {
        return view('timetable.create', [
            'offerings' => CourseOffering::with(['course', 'degreeProgram'])
                ->where('status', 'open')
                ->orderByDesc('academic_year')
                ->get(),
            'weekdays' => self::WEEKDAYS,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'course_offering_id' => ['required', 'integer', 'exists:course_offerings,id'],
            'weekday' => ['required', 'integer', 'between:0,6'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'room' => ['required', 'string', 'max:100'],
        ]);

        $offering = CourseOffering::with('course', 'degreeProgram')
            ->findOrFail($validated['course_offering_id']);
        $this->assertNoConflict($offering, $validated);

        TimetableEntry::create([
            ...$validated,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('timetable.index')->with('success', 'Lecture added to the timetable.');
    }

    private function assertNoConflict(CourseOffering $offering, array $slot): void
    {
        $conflict = TimetableEntry::where('weekday', $slot['weekday'])
            ->where('starts_at', '<', $slot['ends_at'])
            ->where('ends_at', '>', $slot['starts_at'])
            ->whereHas('courseOffering', function ($query) use ($offering) {
                $query->where('academic_year', $offering->academic_year)
                    ->where('semester', $offering->semester);
            })
            ->where(function ($query) use ($offering, $slot) {
                $query->where('room', $slot['room'])
                    ->orWhereHas('courseOffering', function ($offeringQuery) use ($offering) {
                        $offeringQuery->where('degree_program_id', $offering->degree_program_id);
                        if ($offering->lecturer_user_id) {
                            $offeringQuery->orWhere('lecturer_user_id', $offering->lecturer_user_id);
                        }
                    });
            })
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                'starts_at' => 'This time conflicts with another lecture for the same program, lecturer, or classroom.',
            ]);
        }
    }
}
