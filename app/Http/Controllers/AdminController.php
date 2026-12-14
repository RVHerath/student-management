<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Student;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    // Dashboard
    public function dashboard(Request $request)
    {
        // Database-based student search
        $search = $request->input('search');

        $studentQuery = Student::query();

        if ($search) {
            $studentQuery->where(function ($query) use ($search) {
                $query->where('reg_no', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Pagination: 10 students per page
        $students = $studentQuery
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        // Dashboard statistics
        $totalStudents = Student::count();

        $maleStudents = Student::where('gender', 'male')->count();

        $femaleStudents = Student::where('gender', 'female')->count();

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
            'reg_no' => 'required',
            'name' => 'required',
            'Address' => 'required',
            'dob' => 'required|date',
            'Age' => 'nullable|integer',
            'email' => 'nullable|email',
            'phone' => 'nullable',
            'gender' => 'nullable',
        ]);

        Student::create($validated);

        return redirect()->route('dashboard')
            ->with('success', 'Student registered successfully!');
    }

    // Edit Student
    public function editStudent($id)
    {
        $student = Student::findOrFail($id);

        return view('edit-student', compact('student'));
    }

    // Update Student
    public function updateStudent(Request $request, $id)
    {
        $student = Student::findOrFail($id);

        $validated = $request->validate([
            'reg_no' => 'required',
            'name' => 'required',
            'Address' => 'required',
            'dob' => 'required|date',
            'Age' => 'nullable|integer',
            'email' => 'nullable|email',
            'phone' => 'nullable',
            'gender' => 'nullable',
        ]);

        $student->update($validated);

        return redirect()->route('dashboard')
            ->with('success', 'Student updated successfully!');
    }

    // Delete Student
    public function deleteStudent($id)
    {
        $student = Student::findOrFail($id);

        $student->delete();

        return redirect()->route('dashboard')
            ->with('success', 'Student deleted successfully!');
    }
}
