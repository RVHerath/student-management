<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Student extends Model
{
    protected $fillable = [
        'user_id',
        'reg_no',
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
}
