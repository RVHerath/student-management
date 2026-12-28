<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    protected $fillable = [
        'user_id',
        'reg_no',
        'name',
        'email',
        'degree_program_id',
        'Address',
        'dob',
        'Age',
        'phone',
        'gender',
        'status',
    ];

    // A student belongs to one user account
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function degreeProgram(): BelongsTo
    {
        return $this->belongsTo(DegreeProgram::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }
}
