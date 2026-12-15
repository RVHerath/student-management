<?php

namespace App\Services;

use App\Models\CourseOffering;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class AcademicScope
{
    public function offerings(User $user): Builder
    {
        $query = CourseOffering::query();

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
}
