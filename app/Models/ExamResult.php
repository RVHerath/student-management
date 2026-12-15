<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamResult extends Model
{
    protected $fillable = [
        'examination_id',
        'student_id',
        'entered_by',
        'marks',
        'feedback',
        'percentage',
        'grade_letter',
        'grade_points',
    ];

    protected function casts(): array
    {
        return [
            'marks' => 'decimal:2',
            'percentage' => 'decimal:2',
            'grade_points' => 'decimal:2',
        ];
    }

    public function examination(): BelongsTo
    {
        return $this->belongsTo(Examination::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
