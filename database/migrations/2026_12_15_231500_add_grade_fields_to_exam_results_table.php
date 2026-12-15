<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_results', function (Blueprint $table) {
            $table->decimal('percentage', 5, 2)->nullable()->after('marks');
            $table->string('grade_letter', 3)->nullable()->after('percentage');
            $table->decimal('grade_points', 3, 2)->nullable()->after('grade_letter');
        });

        $gradeScales = [
            [90, 'A+', 4.00],
            [85, 'A', 4.00],
            [80, 'A-', 3.70],
            [75, 'B+', 3.30],
            [70, 'B', 3.00],
            [65, 'C+', 2.30],
            [60, 'C', 2.00],
            [55, 'C-', 1.70],
            [50, 'D', 1.00],
            [0, 'F', 0.00],
        ];

        DB::table('exam_results')
            ->join('examinations', 'examinations.id', '=', 'exam_results.examination_id')
            ->whereNotNull('exam_results.marks')
            ->select(
                'exam_results.id',
                'exam_results.marks',
                'examinations.max_marks'
            )
            ->orderBy('exam_results.id')
            ->chunkById(500, function ($results) use ($gradeScales): void {
                foreach ($results as $result) {
                    $percentage = (float) $result->max_marks > 0
                        ? ((float) $result->marks / (float) $result->max_marks) * 100
                        : 0.0;

                    $grade = ['letter' => 'F', 'points' => 0.0];
                    foreach ($gradeScales as [$minimum, $letter, $points]) {
                        if ($percentage >= $minimum) {
                            $grade = ['letter' => $letter, 'points' => $points];
                            break;
                        }
                    }

                    DB::table('exam_results')->where('id', $result->id)->update([
                        'percentage' => round($percentage, 2),
                        'grade_letter' => $grade['letter'],
                        'grade_points' => $grade['points'],
                    ]);
                }
            }, 'exam_results.id');
    }

    public function down(): void
    {
        Schema::table('exam_results', function (Blueprint $table) {
            $table->dropColumn(['percentage', 'grade_letter', 'grade_points']);
        });
    }
};
