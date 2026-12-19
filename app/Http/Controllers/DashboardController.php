<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\DegreeProgram;
use App\Models\Department;
use App\Models\Student;
use App\Services\AcademicScope;
use App\Services\GradeScale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function dashboard(Request $request)
    {
        abort_unless(
            Auth::user()?->hasAnyRole(['super-admin', 'admin']),
            403,
            'The global student dashboard is currently limited to administrators.'
        );

        $searchInput = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $search = trim($searchInput['search'] ?? '');

        // Student Management Table
        $studentQuery = Student::with('user')
            ->where('status', 'active');

        if ($search !== '') {
            $studentQuery->where(function ($query) use ($search) {
                $query->where('reg_no', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    // Search legacy columns until old student rows are migrated.
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $students = $studentQuery
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        // Student Statistics
        $totalStudents = Student::count();
        $activeStudents = Student::where('status', 'active')->count();
        $withdrawnStudents = Student::where('status', 'withdrawn')->count();
        $departmentCount = Department::count();
        $degreeProgramCount = DegreeProgram::count();
        $recentStudents = Student::with('user')
            ->latest()
            ->take(5)
            ->get();

        // Gender Statistics (active student profiles only)
        $maleStudents = Student::where('status', 'active')
            ->where('gender', 'male')
            ->count();

        $femaleStudents = Student::where('status', 'active')
            ->where('gender', 'female')
            ->count();

        // Academic status breakdown
        $studentStatusCounts = Student::select(
            'status',
            DB::raw('COUNT(*) as total')
        )
            ->groupBy('status')
            ->get();

        // Count only user accounts linked to student profiles; admin accounts are excluded.
        $pendingStudentAccounts = Student::join('users', 'students.user_id', '=', 'users.id')
            ->where('users.status', 'pending')
            ->count();

        $activeStudentAccounts = Student::join('users', 'students.user_id', '=', 'users.id')
            ->where('users.status', 'active')
            ->count();

        $inactiveStudentAccounts = Student::join('users', 'students.user_id', '=', 'users.id')
            ->where('users.status', 'inactive')
            ->count();

        $accountStatusCounts = Student::join('users', 'students.user_id', '=', 'users.id')
            ->select('users.status', DB::raw('COUNT(*) as total'))
            ->groupBy('users.status')
            ->get();

        // Monthly student registrations for the last six months, including empty months.
        $startMonth = now()->startOfMonth()->subMonths(5);
        $endMonth = now()->endOfMonth();

        $monthExpression = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', created_at)"
            : "DATE_FORMAT(created_at, '%Y-%m')";

        $monthlyRegistrationCounts = Student::selectRaw(
            "{$monthExpression} as month, COUNT(*) as total"
        )
            ->whereBetween('created_at', [$startMonth, $endMonth])
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month');

        $monthlyRegistrations = collect();

        for ($i = 0; $i < 6; $i++) {
            $month = $startMonth->copy()->addMonths($i);
            $monthKey = $month->format('Y-m');

            $monthlyRegistrations->push([
                'month' => $monthKey,
                'label' => $month->format('M Y'),
                'total' => (int) ($monthlyRegistrationCounts[$monthKey] ?? 0),
            ]);
        }

        $registrationMonths = $monthlyRegistrations->pluck('label')->values();
        $registrationTotals = $monthlyRegistrations->pluck('total')->values();

        return response()
            ->view('admin.dashboard', compact(
                'students',
                'search',
                'totalStudents',
                'activeStudents',
                'withdrawnStudents',
                'departmentCount',
                'degreeProgramCount',
                'recentStudents',
                'maleStudents',
                'femaleStudents',
                'studentStatusCounts',
                'pendingStudentAccounts',
                'activeStudentAccounts',
                'inactiveStudentAccounts',
                'accountStatusCounts',
                'monthlyRegistrations',
                'registrationMonths',
                'registrationTotals'
            ))
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function staffDashboard()
    {
        $user = Auth::user();

        abort_unless(
            $user?->hasAnyRole(['hod', 'lecturer']),
            403,
            'This portal is reserved for HOD and Lecturer accounts.'
        );

        $offeringsQuery = app(AcademicScope::class)->offerings($user)
            ->with(['course', 'degreeProgram', 'lecturer']);

        $offerings = (clone $offeringsQuery)->latest()->take(5)->get();
        $offeringCount = (clone $offeringsQuery)->count();
        $enrollmentCount = Enrollment::whereIn(
            'course_offering_id',
            (clone $offeringsQuery)->select('course_offerings.id')
        )->count();

        return response()
            ->view('staff.dashboard', compact('offerings', 'offeringCount', 'enrollmentCount'))
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function studentDashboard()
    {
        $user = Auth::user();
        $student = $user?->student;

        abort_unless($student, 403, 'No student profile is linked to this account.');
        $student->load([
            'degreeProgram',
            'enrollments.courseOffering.course',
            'enrollments.courseOffering.degreeProgram',
            'enrollments.courseOffering.lecturer',
        ]);

        $academicSummary = app(GradeScale::class)->gpaForStudent($student);

        return response()
            ->view('student.dashboard', compact('student', 'academicSummary'))
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }
}
