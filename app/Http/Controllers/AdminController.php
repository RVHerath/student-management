<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Student;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{
    // Dashboard

public function dashboard()
{
    $students = Student::all();
    $totalStudents = Student::count();

    return response()
        ->view('dashboard', compact('students', 'totalStudents'))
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

    // Authenticate Admin
    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {

            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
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
    public function deleteStudent($id)
    {
        $student = Student::findOrFail($id);

        $student->delete();

        return redirect()->route('dashboard')
            ->with('success', 'Student deleted successfully!');
    }
}
