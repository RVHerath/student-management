<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\DegreeProgram;
use App\Models\Department;
use App\Models\LearningResource;
use App\Models\Quiz;
use App\Models\Student;
use App\Models\StudentActivity;
use App\Services\AcademicScope;
use App\Services\GradeScale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function dashboard(Request $request)
    {
        abort_unless(
            Auth::user()?->hasAnyRole(['super-admin', 'admin']),
            403,
            'The global student dashboard is currently limited to administrators.'
        );

        $filters = $this->validatedDirectoryFilters($request);
        $search = trim($filters['search'] ?? '');
        $status = $filters['status'] ?? 'active';
        $sort = $filters['sort'] ?? 'created_at';
        $direction = $filters['direction'] ?? 'desc';
        $chartRange = (int) ($filters['chart_range'] ?? 6);

        $students = $this->studentDirectoryQuery($search, $status, $sort, $direction)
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

        $startMonth = now()->startOfMonth()->subMonths($chartRange - 1);
        $endMonth = $startMonth->copy()->addMonths($chartRange);
        $monthExpression = match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', created_at)",
            'pgsql' => "TO_CHAR(created_at, 'YYYY-MM')",
            default => "DATE_FORMAT(created_at, '%Y-%m')",
        };

        $monthlyRegistrationCounts = Student::selectRaw(
            "{$monthExpression} as month, COUNT(*) as total"
        )
            ->where('created_at', '>=', $startMonth)
            ->where('created_at', '<', $endMonth)
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month');

        $monthlyRegistrations = collect();

        for ($i = 0; $i < $chartRange; $i++) {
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
        $recentActivities = StudentActivity::with(['student.user', 'actor'])
            ->latest('created_at')
            ->latest('id')
            ->take(8)
            ->get();

        return response()
            ->view('admin.dashboard', compact(
                'students',
                'search',
                'status',
                'sort',
                'direction',
                'chartRange',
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
                'registrationTotals',
                'recentActivities'
            ))
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function exportStudents(Request $request): StreamedResponse
    {
        abort_unless(
            Auth::user()?->hasAnyRole(['super-admin', 'admin']),
            403,
            'Student exports are currently limited to administrators.'
        );

        $filters = $this->validatedDirectoryFilters($request);
        $query = $this->studentDirectoryQuery(
            trim($filters['search'] ?? ''),
            $filters['status'] ?? 'active',
            $filters['sort'] ?? 'created_at',
            $filters['direction'] ?? 'desc'
        );

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new RuntimeException('The student export stream could not be opened.');
            }

            fputcsv($output, ['Registration number', 'Student name', 'Email', 'Phone', 'Status', 'Registered at']);

            foreach ($query->cursor() as $student) {
                fputcsv($output, array_map([$this, 'safeCsvValue'], [
                    $student->reg_no,
                    $student->directory_user_name ?? $student->name,
                    $student->directory_user_email ?? $student->email,
                    $student->phone,
                    $student->status,
                    $student->created_at?->format('Y-m-d H:i:s'),
                ]));
            }

            fclose($output);
        }, 'students-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedDirectoryFilters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['all', 'active', 'withdrawn', 'graduated'])],
            'sort' => ['nullable', Rule::in(['created_at', 'name', 'reg_no', 'status'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'chart_range' => ['nullable', Rule::in(['3', '6', '12'])],
        ]);
    }

    private function studentDirectoryQuery(string $search, string $status, string $sort, string $direction): Builder
    {
        $sortColumns = [
            'created_at' => 'students.created_at',
            'name' => 'student_users.name',
            'reg_no' => 'students.reg_no',
            'status' => 'students.status',
        ];

        $query = Student::query()
            ->with('user')
            ->leftJoin('users as student_users', 'student_users.id', '=', 'students.user_id')
            ->select([
                'students.*',
                'student_users.name as directory_user_name',
                'student_users.email as directory_user_email',
            ]);

        if ($status !== 'all') {
            $query->where('students.status', $status);
        }

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->where('students.reg_no', 'like', "%{$search}%")
                    ->orWhere('students.phone', 'like', "%{$search}%")
                    ->orWhere('student_users.name', 'like', "%{$search}%")
                    ->orWhere('student_users.email', 'like', "%{$search}%")
                    // Search legacy columns until old student rows are migrated.
                    ->orWhere('students.name', 'like', "%{$search}%")
                    ->orWhere('students.email', 'like', "%{$search}%");
            });
        }

        return $query
            ->orderBy($sortColumns[$sort], $direction)
            ->orderBy('students.id', $direction);
    }

    private function safeCsvValue(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        return preg_match('/^[=+\-@]/', $value) === 1 ? "'".$value : $value;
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
        $learningResources = LearningResource::with(['courseOffering.course', 'creator'])
            ->where('status', 'published')
            ->whereHas('courseOffering', function ($offeringQuery) use ($student) {
                $offeringQuery->where('degree_program_id', $student->degree_program_id)
                    ->orWhereHas('enrollments', fn ($query) => $query
                        ->where('student_id', $student->id)
                        ->where('status', 'enrolled'));
            })
            ->latest()
            ->take(5)
            ->get();
        $publishedQuizzes = Quiz::with(['courseOffering.course'])
            ->withCount('questions')
            ->where('status', 'published')
            ->whereHas('courseOffering', function ($offeringQuery) use ($student) {
                $offeringQuery->where('degree_program_id', $student->degree_program_id)
                    ->orWhereHas('enrollments', fn ($query) => $query
                        ->where('student_id', $student->id)
                        ->where('status', 'enrolled'));
            })
            ->latest()
            ->take(5)
            ->get();

        return response()
            ->view('student.dashboard', compact(
                'student',
                'academicSummary',
                'learningResources',
                'publishedQuizzes'
            ))
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }
}
