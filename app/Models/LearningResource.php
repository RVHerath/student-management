<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningResource extends Model
{
    protected $fillable = [
        'course_offering_id',
        'created_by',
        'title',
        'description',
        'resource_type',
        'file_path',
        'original_filename',
        'mime_type',
        'file_size',
        'external_url',
        'status',
    ];

    public function courseOffering(): BelongsTo
    {
        return $this->belongsTo(CourseOffering::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
