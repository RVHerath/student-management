<?php

namespace App\Services;

use App\Models\ExamResult;
use App\Models\Student;

class GradeScale
{
    public function forPercentage(float $percentage): array
    {
        $percentage = max(0, min(100, $percentage));

        foreach (config('academic.grade_scales', []) as $grade) {
            if ($percentage >= (float) $grade['minimum']) {
                return [
                    'letter' => $grade['letter'],
                    'points' => (float) $grade['points'],
                ];
            }
        }

        return ['letter' => 'F', 'points' => 0.0];
    }

    public function forResult(ExamResult $result): array
    {
        $examination = $result->examination()->with('courseOffering.course')->first();
        $percentage = $examination && (float) $examination->max_marks > 0
            ? ((float) $result->marks / (float) $examination->max_marks) * 100
            : 0.0;

        $grade = $this->forPercentage($percentage);

        return [
            'percentage' => round($percentage, 2),
            'letter' => $grade['letter'],
            'points' => $grade['points'],
        ];
    }

    public function gpaForStudent(Student $student): array
    {
        $results = ExamResult::query()
            ->with(['examination.courseOffering.course'])
            ->where('student_id', $student->id)
            ->whereNotNull('marks')
            ->whereHas('examination', fn ($query) => $query->whereNotNull('results_published_at'))
            ->get();

        $qualityPoints = 0.0;
        $credits = 0.0;

        foreach ($results as $result) {
            $examination = $result->examination;
            $courseCredits = (float) ($examination->courseOffering->course->credits ?? 0);

            if ($courseCredits <= 0) {
                continue;
            }

            $qualityPoints += (float) $result->grade_points * $courseCredits;
            $credits += $courseCredits;
        }

        return [
            'gpa' => $credits > 0 ? round($qualityPoints / $credits, 2) : null,
            'credits' => $credits,
            'results' => $results->count(),
        ];
    }
}
