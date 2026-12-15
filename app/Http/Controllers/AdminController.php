<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Student;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    // Dashboard
    public function dashboard(Request $request)
    {
        $search = $request->input('search');

        /*
        |--------------------------------------------------------------------------
        | Student Management Table
        |--------------------------------------------------------------------------
        */

        // Display active students only
        $studentQuery = Student::with('user')
            ->where('status', 'active');

        // Search students
        if ($search) {
            $studentQuery->where(function ($query) use ($search) {

                $query->where('reg_no', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {

                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");

                    });

            });
        }

        // Paginated student records
        $students = $studentQuery
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();


        /*
        |--------------------------------------------------------------------------
        | Student Statistics
        |--------------------------------------------------------------------------
        */

        // Total students (all academic statuses)
        $totalStudents = Student::count();

        // Active students
        $activeStudents = Student::where('status', 'active')
            ->count();

        // Withdrawn students
        $withdrawnStudents = Student::where('status', 'withdrawn')
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Gender Statistics
        |--------------------------------------------------------------------------
        */

        // Male active students
        $maleStudents = Student::where('status', 'active')
            ->where('gender', 'male')
            ->count();

        // Female active students
        $femaleStudents = Student::where('status', 'active')
            ->where('gender', 'female')
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Student Academic Status Statistics
        |--------------------------------------------------------------------------
        */

        $studentStatusCounts = Student::select(
                'status',
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('status')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Student Account Statistics
        |--------------------------------------------------------------------------
        |
        | Count only users linked to student profiles.
        | Admin accounts are excluded.
        |
        */

        // Pending student accounts
        $pendingStudentAccounts = Student::join(
                'users',
                'students.user_id',
                '=',
                'users.id'
            )
            ->where('users.status', 'pending')
            ->count();

        // Active student accounts
        $activeStudentAccounts = Student::join(
                'users',
                'students.user_id',
                '=',
                'users.id'
            )
            ->where('users.status', 'active')
            ->count();

        // Inactive student accounts
        $inactiveStudentAccounts = Student::join(
                'users',
                'students.user_id',
                '=',
                'users.id'
            )
            ->where('users.status', 'inactive')
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Account Status Breakdown
        |--------------------------------------------------------------------------
        */

        $accountStatusCounts = Student::join(
                'users',
                'students.user_id',
                '=',
                'users.id'
            )
            ->select(
                'users.status',
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('users.status')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Monthly Student Registrations
        |--------------------------------------------------------------------------
        |
        | Display registrations from the last six months,
        | including months with zero registrations.
        |
        */

        $startMonth = now()
            ->startOfMonth()
            ->subMonths(5);

        $endMonth = now()->endOfMonth();

        // Get monthly registration counts from database
        $monthlyRegistrationCounts = Student::selectRaw("
                DATE_FORMAT(created_at, '%Y-%m') as month,
                COUNT(*) as total
            ")
            ->whereBetween('created_at', [
                $startMonth,
                $endMonth
            ])
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month');

        // Prepare chart data for all six months
        $monthlyRegistrations = collect();

        for ($i = 0; $i < 6; $i++) {

            $month = $startMonth->copy()->addMonths($i);

            $monthKey = $month->format('Y-m');

            $monthlyRegistrations->push([
                'month' => $monthKey,
                'label' => $month->format('M Y'),
                'total' => (int) ($monthlyRegistrationCounts[$monthKey] ?? 0),
            ]);
        }

        // Chart labels
        $registrationMonths = $monthlyRegistrations
            ->pluck('label')
            ->values();

        // Chart values
        $registrationTotals = $monthlyRegistrations
            ->pluck('total')
            ->values();


        /*
        |--------------------------------------------------------------------------
        | Return Dashboard
        |--------------------------------------------------------------------------
        */

        return response()
            ->view('dashboard', compact(
                // Student table
                'students',
                'search',

                // Student statistics
                'totalStudents',
                'activeStudents',
                'withdrawnStudents',

                // Gender statistics
                'maleStudents',
                'femaleStudents',

                // Academic status
                'studentStatusCounts',

                // Account statistics
                'pendingStudentAccounts',
                'activeStudentAccounts',
                'inactiveStudentAccounts',
                'accountStatusCounts',

                // Monthly registrations
                'monthlyRegistrations',
                'registrationMonths',
                'registrationTotals'
            ))
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }


    // Show Login Page
    public function login()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }


    // Authenticate User
    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $key = Str::lower($request->input('email')) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {

            $seconds = RateLimiter::availableIn($key);

            return back()->withErrors([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ])->onlyInput('email');
        }

        // Allow only active accounts
        $credentials['status'] = 'active';

        if (Auth::attempt(
            $credentials,
            $request->boolean('remember')
        )) {

            RateLimiter::clear($key);

            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        // Record failed login attempt
        RateLimiter::hit($key, 180);

        if (RateLimiter::tooManyAttempts($key, 6)) {

            $seconds = RateLimiter::availableIn($key);

            return back()->withErrors([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ])->onlyInput('email');
        }

        return back()->withErrors([
            'email' => 'Invalid email or password.',
        ])->onlyInput('email');
    }


    // Logout
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')
            ->withHeaders([
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);
    }


    // About Page
    public function about()
    {
        return view('about');
    }


    // Contact Page
    public function contact()
    {
        return view('contact');
    }


    /*
    |--------------------------------------------------------------------------
    | Register Student
    |--------------------------------------------------------------------------
    */

    public function storeStudent(Request $request)
    {
        $validated = $request->validate([
            'reg_no' => 'required|string|max:255|unique:students,reg_no',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'Address' => 'required|string|max:255',
            'dob' => 'required|date|before:today',
            'Age' => 'nullable|integer|min:1|max:150',
            'phone' => 'required|string|max:20',
            'gender' => 'required|in:male,female,other',
        ]);

        DB::transaction(function () use ($validated) {

            // Find Student role
            $studentRole = Role::where('slug', 'student')
                ->firstOrFail();

            // Create User account
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Str::random(64),
            ]);

            // Set account status
            $user->status = 'pending';
            $user->save();

            // Create Student profile
            $student = new Student([
                'reg_no' => $validated['reg_no'],
                'Address' => $validated['Address'],
                'dob' => $validated['dob'],
                'Age' => $validated['Age'] ?? null,
                'phone' => $validated['phone'],
                'gender' => $validated['gender'],
                'status' => 'active',
            ]);

            // Temporary legacy columns
            $student->name = $validated['name'];
            $student->email = $validated['email'];

            // Connect Student profile to User
            $user->student()->save($student);

            // Assign Student role
            $user->roles()->attach($studentRole->id);
        });

        return redirect()->route('dashboard')
            ->with('success', 'Student registered successfully!');
    }


    /*
    |--------------------------------------------------------------------------
    | Edit Student
    |--------------------------------------------------------------------------
    */

    public function editStudent($id)
    {
        $student = Student::with('user')->findOrFail($id);

        return view('edit-student', compact('student'));
    }


    /*
    |--------------------------------------------------------------------------
    | Update Student
    |--------------------------------------------------------------------------
    */

    public function updateStudent(Request $request, $id)
    {
        $student = Student::with('user')->findOrFail($id);

        // Ensure Student has a linked User account
        if (!$student->user) {
            abort(409, 'This student does not have a linked user account.');
        }

        // Prevent editing withdrawn students
        if ($student->status === 'withdrawn') {
            abort(409, 'Withdrawn students cannot be edited.');
        }

        $validated = $request->validate([
            'reg_no' => 'required|string|max:255|unique:students,reg_no,' . $student->id,
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $student->user_id,
            'Address' => 'required|string|max:255',
            'dob' => 'required|date|before:today',
            'Age' => 'nullable|integer|min:1|max:150',
            'phone' => 'required|string|max:20',
            'gender' => 'required|in:male,female,other',
        ]);

        DB::transaction(function () use ($student, $validated) {

            // Update User account
            $user = $student->user;

            $user->name = $validated['name'];
            $user->email = $validated['email'];
            $user->save();

            // Update Student profile
            $student->reg_no = $validated['reg_no'];
            $student->Address = $validated['Address'];
            $student->dob = $validated['dob'];
            $student->Age = $validated['Age'] ?? null;
            $student->phone = $validated['phone'];
            $student->gender = $validated['gender'];

            // Temporary legacy columns
            $student->name = $validated['name'];
            $student->email = $validated['email'];

            $student->save();
        });

        return redirect()->route('dashboard')
            ->with('success', 'Student updated successfully!');
    }


    /*
    |--------------------------------------------------------------------------
    | Withdraw Student
    |--------------------------------------------------------------------------
    */

    public function deleteStudent($id)
    {
        $student = Student::with('user')->findOrFail($id);

        // Ensure Student has a linked User account
        if (!$student->user) {
            abort(409, 'This student does not have a linked user account.');
        }

        // Prevent repeated withdrawal
        if ($student->status === 'withdrawn') {

            return redirect()->route('dashboard')
                ->with('success', 'Student is already withdrawn.');
        }

        DB::transaction(function () use ($student) {

            // Update Student academic status
            $student->status = 'withdrawn';
            $student->save();

            // Deactivate associated User account
            $user = $student->user;
            $user->status = 'inactive';
            $user->save();
        });

        return redirect()->route('dashboard')
            ->with('success', 'Student withdrawn successfully!');
    }
}
