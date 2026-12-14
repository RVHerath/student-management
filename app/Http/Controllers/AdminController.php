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

        // Show active students only
        $studentQuery = Student::with('user')
            ->where('status', 'active');

        // Search students using their profile and user account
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

        // Active student statistics
        $totalStudents = Student::where('status', 'active')->count();

        $maleStudents = Student::where('status', 'active')
            ->where('gender', 'male')
            ->count();

        $femaleStudents = Student::where('status', 'active')
            ->where('gender', 'female')
            ->count();

        return response()
            ->view('dashboard', compact(
                'students',
                'totalStudents',
                'maleStudents',
                'femaleStudents',
                'search'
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
        RateLimiter::hit($key, 900);

        if (RateLimiter::tooManyAttempts($key, 5)) {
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

    // Register Student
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

    // Edit Student
    public function editStudent($id)
    {
        $student = Student::with('user')->findOrFail($id);

        return view('edit-student', compact('student'));
    }

    // Update Student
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

    // Withdraw Student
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

            // Update Student status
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
