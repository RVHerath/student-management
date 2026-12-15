<?php

namespace App\Http\Controllers;

use App\Models\DegreeProgram;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DegreeProgramController extends Controller
{
    /**
     * Display all degree programs.
     */
    public function index()
    {
        $programs = DegreeProgram::with('department.faculty')
            ->latest()
            ->get();

        $totalPrograms = $programs->count();

        $activePrograms = $programs
            ->where('status', 'active')
            ->count();

        $inactivePrograms = $programs
            ->where('status', 'inactive')
            ->count();

        return view('degree-programs.index', compact(
            'programs',
            'totalPrograms',
            'activePrograms',
            'inactivePrograms'
        ));
    }

    /**
     * Show the form for creating a degree program.
     */
    public function create()
    {
        $departments = Department::where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('degree-programs.create', compact('departments'));
    }

    /**
     * Store a newly created degree program.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'department_id' => [
                'required',
                'integer',
                Rule::exists('departments', 'id')
                    ->where('status', 'active'),
            ],

            'name' => ['required', 'string', 'max:255'],

            'code' => [
                'required',
                'string',
                'max:20',
                'unique:degree_programs,code',
            ],

            'duration_years' => [
                'required',
                'integer',
                'min:1',
                'max:10',
            ],

            'description' => ['nullable', 'string'],

            'status' => [
                'required',
                Rule::in(['active', 'inactive']),
            ],
        ]);

        DegreeProgram::create($validated);

        return redirect()
            ->route('degree-programs.index')
            ->with('success', 'Degree program created successfully.');
    }

    /**
     * Show the form for editing a degree program.
     */
    public function edit(DegreeProgram $degreeProgram)
    {
        $departments = Department::where('status', 'active')
            ->orWhere('id', $degreeProgram->department_id)
            ->orderBy('name')
            ->get();

        return view('degree-programs.edit', compact(
            'degreeProgram',
            'departments'
        ));
    }

    /**
     * Update an existing degree program.
     */
    public function update(Request $request, DegreeProgram $degreeProgram)
    {
        $validated = $request->validate([
            'department_id' => [
                'required',
                'integer',
                Rule::exists('departments', 'id')
                    ->where('status', 'active'),
            ],

            'name' => ['required', 'string', 'max:255'],

            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('degree_programs', 'code')
                    ->ignore($degreeProgram->id),
            ],

            'duration_years' => [
                'required',
                'integer',
                'min:1',
                'max:10',
            ],

            'description' => ['nullable', 'string'],

            'status' => [
                'required',
                Rule::in(['active', 'inactive']),
            ],
        ]);

        $degreeProgram->update($validated);

        return redirect()
            ->route('degree-programs.index')
            ->with('success', 'Degree program updated successfully.');
    }
}
