<?php

namespace App\Http\Controllers;

use App\Models\Faculty;
use Illuminate\Http\Request;

class FacultyController extends Controller
{
    public function index()
    {
        $faculties = Faculty::latest()->get();

        return view('faculties.index', compact('faculties'));
    }

    public function create()
    {
        return view('faculties.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', 'unique:faculties,code'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:active,inactive'],
        ], [
            'code.unique' => 'This faculty code is already in use. Edit the existing faculty or choose a different code.',
        ]);

        Faculty::create($validated);

        return redirect()
            ->route('faculties.index')
            ->with('success', 'Faculty created successfully.');
    }

    public function edit(Faculty $faculty)
    {
        return view('faculties.edit', compact('faculty'));
    }

    public function update(Request $request, Faculty $faculty)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:20',
                'unique:faculties,code,'.$faculty->id,
            ],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:active,inactive'],
        ], [
            'code.unique' => 'This faculty code is already in use. Choose a different code.',
        ]);

        $faculty->update($validated);

        return redirect()
            ->route('faculties.index')
            ->with('success', 'Faculty updated successfully.');
    }
}
