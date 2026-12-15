<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    protected $fillable = [
        'faculty_id',
        'name',
        'code',
        'description',
        'status',
    ];

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    public function degreePrograms(): HasMany
    {
        return $this->hasMany(DegreeProgram::class);
    }

    public function staff(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
