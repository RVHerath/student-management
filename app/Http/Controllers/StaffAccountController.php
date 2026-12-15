<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StaffAccountController extends Controller
{
    public function index()
    {
        $this->ensureAdministratorAccess();

        $staff = User::with(['roles', 'department'])
            ->whereHas('roles', fn ($query) => $query->whereIn('slug', ['hod', 'lecturer']))
            ->latest()
            ->paginate(15);

        return view('staff-accounts.index', compact('staff'));
    }

    public function create()
    {
        $this->ensureAdministratorAccess();

        $roles = Role::whereIn('slug', ['hod', 'lecturer'])
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $departments = Department::where('status', 'active')->orderBy('name')->get();

        return view('staff-accounts.create', compact('roles', 'departments'));
    }

    public function store(Request $request)
    {
        $this->ensureAdministratorAccess();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => [
                'required',
                'string',
                Rule::in(['hod', 'lecturer']),
                Rule::exists('roles', 'slug')->where(fn ($query) => $query->where('status', 'active')),
            ],
            'department_id' => [
                'required_if:role,hod',
                'nullable',
                'integer',
                Rule::exists('departments', 'id')->where(fn ($query) => $query->where('status', 'active')),
            ],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        DB::transaction(function () use ($validated) {
            $role = Role::where('slug', $validated['role'])
                ->where('status', 'active')
                ->firstOrFail();

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'department_id' => $validated['role'] === 'hod'
                    ? ($validated['department_id'] ?? null)
                    : null,
            ]);

            $user->forceFill([
                'status' => 'active',
                'must_change_password' => true,
            ])->save();
            $user->roles()->sync([$role->id]);
        });

        return redirect()
            ->route('staff-accounts.index')
            ->with('success', 'Staff account created. Share the temporary password through a secure channel; it must be changed at first login.');
    }

    public function resetPassword(Request $request, User $staff)
    {
        $this->ensureAdministratorAccess();
        abort_unless(
            $staff->hasAnyRole(['hod', 'lecturer']),
            404,
            'Staff account not found.'
        );

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $staff->forceFill([
            'password' => $validated['password'],
            'status' => 'active',
            'must_change_password' => true,
        ])->save();

        return back()->with('success', 'Temporary password reset. Share it through a secure channel.');
    }

    public function updateStatus(Request $request, User $staff)
    {
        $this->ensureAdministratorAccess();
        abort_unless(
            $staff->hasAnyRole(['hod', 'lecturer']),
            404,
            'Staff account not found.'
        );

        $validated = $request->validate([
            'status' => ['required', 'in:active,inactive'],
        ]);

        $staff->forceFill(['status' => $validated['status']])->save();

        return back()->with(
            'success',
            $validated['status'] === 'active'
                ? 'Staff account activated.'
                : 'Staff account deactivated.'
        );
    }

    private function ensureAdministratorAccess(): void
    {
        abort_unless(
            Auth::user()?->hasAnyRole(['super-admin', 'admin']),
            403,
            'Only administrators can manage staff accounts.'
        );
    }
}
