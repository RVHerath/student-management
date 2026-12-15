<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\ExamResult;
use App\Models\FeeInvoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $types = $this->availableTypes(auth()->user());
        $type = $request->query('type', 'enrollments');
        abort_unless(in_array($type, $types, true), 403);

        $query = $this->reportQuery($type, auth()->user());
        $preview = $query->limit(10)->get()->map(fn ($row) => $this->formatRow($type, $row));
        $headings = match ($type) {
            'attendance' => ['Student', 'Registration number', 'Course', 'Date', 'Topic', 'Status'],
            'results' => ['Student', 'Registration number', 'Course', 'Examination', 'Marks', 'Maximum marks', 'Percentage', 'Letter grade', 'Grade points'],
            'fees' => ['Student', 'Registration number', 'Invoice', 'Term', 'Currency', 'Amount', 'Paid', 'Balance', 'Due date'],
            default => ['Student', 'Registration number', 'Course', 'Degree program', 'Academic year', 'Semester', 'Status'],
        };

        $offeringQuery = $this->accessibleOfferings(auth()->user());
        $summary = [
            'offerings' => (clone $offeringQuery)->count(),
            'enrollments' => Enrollment::where('status', 'enrolled')
                ->whereHas('courseOffering', fn ($query) => $this->applyOfferingScope($query, auth()->user()))
                ->count(),
            'attendance' => AttendanceRecord::whereHas(
                'attendanceSession.courseOffering',
                fn ($query) => $this->applyOfferingScope($query, auth()->user())
            )->count(),
            'results' => ExamResult::whereHas('examination', fn ($query) => $query
                ->whereNotNull('results_published_at')
                ->whereHas('courseOffering', fn ($query) => $this->applyOfferingScope($query, auth()->user())))
                ->count(),
        ];

        return view('reports.index', compact('types', 'type', 'preview', 'summary', 'headings'));
    }

    public function export(Request $request): StreamedResponse
    {
        $user = auth()->user();
        $type = $request->query('type', 'enrollments');
        abort_unless(in_array($type, $this->availableTypes($user), true), 403);

        $headers = match ($type) {
            'attendance' => ['Student', 'Registration number', 'Course', 'Date', 'Topic', 'Status'],
            'results' => ['Student', 'Registration number', 'Course', 'Examination', 'Marks', 'Maximum marks', 'Percentage', 'Letter grade', 'Grade points'],
            'fees' => ['Student', 'Registration number', 'Invoice', 'Term', 'Currency', 'Amount', 'Paid', 'Balance', 'Due date'],
            default => ['Student', 'Registration number', 'Course', 'Degree program', 'Academic year', 'Semester', 'Status'],
        };

        return response()->streamDownload(function () use ($type, $user, $headers): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, $headers);

            foreach ($this->reportQuery($type, $user)->lazyById(500) as $row) {
                fputcsv($output, array_map([$this, 'safeCsvValue'], $this->formatRow($type, $row)));
            }

            fclose($output);
        }, $type.'-report-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function reportQuery(string $type, User $user): Builder
    {
        if ($type === 'attendance') {
            return AttendanceRecord::with(['student.user', 'attendanceSession.courseOffering.course'])
                ->whereHas('attendanceSession.courseOffering', fn ($query) => $this->applyOfferingScope($query, $user))
                ->orderBy('id');
        }

        if ($type === 'results') {
            return ExamResult::with(['student.user', 'examination.courseOffering.course'])
                ->whereNotNull('marks')
                ->whereHas('examination', fn ($query) => $query
                    ->whereNotNull('results_published_at')
                    ->whereHas('courseOffering', fn ($query) => $this->applyOfferingScope($query, $user)))
                ->orderBy('id');
        }

        if ($type === 'fees') {
            return FeeInvoice::with(['student.user', 'payments'])
                ->orderBy('id');
        }

        return Enrollment::with(['student.user', 'courseOffering.course', 'courseOffering.degreeProgram'])
            ->where('status', 'enrolled')
            ->whereHas('courseOffering', fn ($query) => $this->applyOfferingScope($query, $user))
            ->orderBy('id');
    }

    private function formatRow(string $type, object $row): array
    {
        $studentName = $row->student->user?->name ?? $row->student->name;
        $registrationNumber = $row->student->reg_no;

        if ($type === 'attendance') {
            return [
                $studentName,
                $registrationNumber,
                $row->attendanceSession->courseOffering->course->code.' · '
                    .$row->attendanceSession->courseOffering->course->name,
                $row->attendanceSession->held_on->format('Y-m-d'),
                $row->attendanceSession->topic,
                ucfirst($row->status),
            ];
        }

        if ($type === 'results') {
            $examination = $row->examination;

            return [
                $studentName,
                $registrationNumber,
                $examination->courseOffering->course->code.' · '
                    .$examination->courseOffering->course->name,
                $examination->title,
                $row->marks,
                $examination->max_marks,
                number_format((float) $row->percentage, 2, '.', ''),
                $row->grade_letter,
                number_format((float) $row->grade_points, 2, '.', ''),
            ];
        }

        if ($type === 'fees') {
            $paid = (float) $row->payments->where('status', 'paid')->sum('amount');

            return [
                $studentName,
                $registrationNumber,
                'INV-'.str_pad((string) $row->id, 6, '0', STR_PAD_LEFT),
                $row->term,
                $row->currency,
                number_format((float) $row->amount, 2, '.', ''),
                number_format($paid, 2, '.', ''),
                number_format(max(0, (float) $row->amount - $paid), 2, '.', ''),
                $row->due_date?->format('Y-m-d'),
            ];
        }

        return [
            $studentName,
            $registrationNumber,
            $row->courseOffering->course->code.' · '.$row->courseOffering->course->name,
            $row->courseOffering->degreeProgram->name,
            $row->courseOffering->academic_year,
            $row->courseOffering->semester,
            ucfirst($row->status),
        ];
    }

    private function availableTypes(User $user): array
    {
        return $user->hasPermission('finance.view')
            ? ['enrollments', 'attendance', 'results', 'fees']
            : ['enrollments', 'attendance', 'results'];
    }

    private function accessibleOfferings(User $user): Builder
    {
        return $this->applyOfferingScope(CourseOffering::query(), $user);
    }

    private function applyOfferingScope(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole(['super-admin', 'admin'])) {
            return $query;
        }
        if ($user->hasAnyRole(['hod'])) {
            if (! $user->department_id) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas(
                'degreeProgram',
                fn (Builder $degreeProgramQuery) => $degreeProgramQuery
                    ->where('department_id', $user->department_id)
            );
        }
        if ($user->hasAnyRole(['lecturer'])) {
            return $query->where('lecturer_user_id', $user->id);
        }

        return $query->whereRaw('1 = 0');
    }

    private function safeCsvValue(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        return preg_match('/^[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }
}
