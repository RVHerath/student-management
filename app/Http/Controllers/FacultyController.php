<?php

namespace App\Http\Controllers;

use App\Models\Faculty;
use App\Models\FacultyAudit;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FacultyController extends Controller
{
    public function index(Request $request)
    {
        $query = Faculty::query()->withCount('departments');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('dean_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (in_array($request->status, ['active', 'inactive'], true)) {
            $query->where('status', $request->status);
        }

        $sort = $request->input('sort', 'latest');
        match ($sort) {
            'name' => $query->orderBy('name'),
            'code' => $query->orderBy('code'),
            'status' => $query->orderBy('status'),
            'oldest' => $query->oldest(),
            default => $query->latest(),
        };

        $faculties = $query->paginate(10)->withQueryString();
        $stats = [
            'total' => Faculty::count(),
            'active' => Faculty::where('status', 'active')->count(),
            'inactive' => Faculty::where('status', 'inactive')->count(),
        ];

        foreach ($faculties as $faculty) {
            $faculty->student_count = Student::whereHas('degreeProgram.department', function ($query) use ($faculty) {
                $query->where('faculty_id', $faculty->id);
            })->count();
            $faculty->teacher_count = User::whereHas('department', function ($query) use ($faculty) {
                $query->where('faculty_id', $faculty->id);
            })->whereHas('roles', function ($query) {
                $query->where('roles.slug', 'teacher')->where('roles.status', 'active');
            })->count();
        }

        return view('faculties.index', compact('faculties', 'stats'));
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
            'dean_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => ['required', 'in:active,inactive'],
        ], [
            'code.unique' => 'This faculty code is already in use. Edit the existing faculty or choose a different code.',
        ]);

        if ($request->hasFile('logo')) {
            $validated['logo'] = $request->file('logo')->store('faculty-logos', 'public');
        }

        $faculty = Faculty::create($validated);
        $this->logAudit($faculty, 'created', $faculty->getAttributes());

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
            'dean_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => ['required', 'in:active,inactive'],
        ], [
            'code.unique' => 'This faculty code is already in use. Choose a different code.',
        ]);

        $original = $faculty->getAttributes();
        if ($request->hasFile('logo')) {
            if ($faculty->logo) {
                Storage::disk('public')->delete($faculty->logo);
            }
            $validated['logo'] = $request->file('logo')->store('faculty-logos', 'public');
        }

        $faculty->update($validated);
        $this->logAudit($faculty, 'updated', [
            'before' => $original,
            'after' => $faculty->getAttributes(),
        ]);

        return redirect()
            ->route('faculties.index')
            ->with('success', 'Faculty updated successfully.');
    }

    public function show(Faculty $faculty)
    {
        $faculty->loadCount('departments');
        $faculty->load(['audits' => function ($query) {
            $query->with('user')->latest()->limit(20);
        }]);
        $faculty->student_count = Student::whereHas('degreeProgram.department', function ($query) use ($faculty) {
            $query->where('faculty_id', $faculty->id);
        })->count();
        $faculty->teacher_count = User::whereHas('department', function ($query) use ($faculty) {
            $query->where('faculty_id', $faculty->id);
        })->whereHas('roles', function ($query) {
            $query->where('roles.slug', 'teacher')->where('roles.status', 'active');
        })->count();

        return view('faculties.show', compact('faculty'));
    }

    public function toggleStatus(Faculty $faculty)
    {
        $oldStatus = $faculty->status;
        $faculty->status = $faculty->status === 'active' ? 'inactive' : 'active';
        $faculty->save();
        $this->logAudit($faculty, 'status_changed', [
            'before' => $oldStatus,
            'after' => $faculty->status,
        ]);

        return back()->with('success', "Faculty marked {$faculty->status}.");
    }

    public function destroy(Faculty $faculty)
    {
        if ($faculty->departments()->exists()) {
            return back()->withErrors('This faculty cannot be deleted because it has departments linked to it.');
        }

        $this->logAudit($faculty, 'deleted', $faculty->getAttributes());
        if ($faculty->logo) {
            Storage::disk('public')->delete($faculty->logo);
        }
        $faculty->delete();

        return redirect()
            ->route('faculties.index')
            ->with('success', 'Faculty deleted successfully.');
    }

    public function export(Request $request): StreamedResponse
    {
        $query = Faculty::query();

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('dean_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }
        if (in_array($request->status, ['active', 'inactive'], true)) {
            $query->where('status', $request->status);
        }

        $filename = 'faculties-' . now()->format('Y-m-d-His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        return response()->stream(function () use ($query) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Name', 'Code', 'Dean', 'Email', 'Phone', 'Status', 'Description', 'Created At']);
            $query->latest()->each(function ($faculty) use ($output) {
                fputcsv($output, [
                    $faculty->name,
                    $faculty->code,
                    $faculty->dean_name,
                    $faculty->email,
                    $faculty->phone,
                    $faculty->status,
                    $faculty->description,
                    $faculty->created_at?->toDateTimeString(),
                ]);
            });
            fclose($output);
        }, 200, $headers);
    }

    private function logAudit(Faculty $faculty, string $action, array $changes): void
    {
        FacultyAudit::create([
            'faculty_id' => $faculty->id,
            'user_id' => auth()->id(),
            'action' => $action,
            'changes' => $changes,
        ]);
    }
}
