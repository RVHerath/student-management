<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Faculty extends Model
{
    protected $fillable = [
        'name',
        'code',
        'description',
        'status',
        'dean_name',
        'email',
        'phone',
        'logo',
    ];

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function audits(): HasMany
    {
        return $this->hasMany(FacultyAudit::class);
    }
}
