<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Faculty;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    /**
     * Display all departments.
     */
    public function index()
    {
        $departments = Department::with('faculty')
            ->latest()
            ->get();

        $totalDepartments = $departments->count();

        $activeDepartments = $departments
            ->where('status', 'active')
            ->count();

        $inactiveDepartments = $departments
            ->where('status', 'inactive')
            ->count();

        return view('departments.index', compact(
            'departments',
            'totalDepartments',
            'activeDepartments',
            'inactiveDepartments'
        ));
    }

    /**
     * Show department creation form.
     */
    public function create()
    {
        $faculties = Faculty::where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('departments.create', compact('faculties'));
    }

    /**
     * Store a new department.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'faculty_id' => [
                'required',
                'integer',
                Rule::exists('faculties', 'id')
                    ->where('status', 'active'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', 'unique:departments,code'],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        Department::create($validated);

        return redirect()
            ->route('departments.index')
            ->with('success', 'Department created successfully.');
    }

    /**
     * Show department edit form.
     */
    public function edit(Department $department)
    {
        $faculties = Faculty::where('status', 'active')
            ->orWhere('id', $department->faculty_id)
            ->orderBy('name')
            ->get();

        return view('departments.edit', compact(
            'department',
            'faculties'
        ));
    }

    /**
     * Update an existing department.
     */
    public function update(Request $request, Department $department)
    {
        $validated = $request->validate([
            'faculty_id' => [
                'required',
                'integer',
                Rule::exists('faculties', 'id')
                    ->where('status', 'active'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('departments', 'code')
                    ->ignore($department->id),
            ],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $department->update($validated);

        return redirect()
            ->route('departments.index')
            ->with('success', 'Department updated successfully.');
    }
}
