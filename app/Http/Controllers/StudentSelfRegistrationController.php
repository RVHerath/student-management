<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\Student;
use App\Models\StudentActivity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentSelfRegistrationController extends Controller
{
    public function create()
    {
        return view('auth.student-register');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'reg_no' => ['required', 'string', 'max:255', 'unique:students,reg_no'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'Address' => ['required', 'string', 'max:255'],
            'dob' => ['required', 'date', 'before:today'],
            'Age' => ['nullable', 'integer', 'min:1', 'max:150'],
            'phone' => ['required', 'string', 'max:20'],
            'gender' => ['required', 'in:male,female,other'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        DB::transaction(function () use ($validated) {
            $studentRole = Role::where('slug', 'student')
                ->where('status', 'active')
                ->firstOrFail();

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);
            $user->status = 'pending';
            $user->save();

            $student = new Student([
                'reg_no' => $validated['reg_no'],
                'Address' => $validated['Address'],
                'dob' => $validated['dob'],
                'Age' => $validated['Age'] ?? null,
                'phone' => $validated['phone'],
                'gender' => $validated['gender'],
                'status' => 'active',
            ]);
            $student->forceFill([
                'name' => $validated['name'],
                'email' => $validated['email'],
            ]);

            $user->student()->save($student);
            $user->roles()->syncWithoutDetaching([$studentRole->id]);
            StudentActivity::create([
                'student_id' => $student->id,
                'actor_id' => $user->id,
                'event_type' => 'registered',
            ]);
        });

        return redirect()->route('admin.login')->with(
            'status',
            'Registration received. You can log in with your password after an administrator approves your account.'
        );
    }
}
