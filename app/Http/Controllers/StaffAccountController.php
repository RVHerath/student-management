<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Services\PasswordSetupLinkSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StaffAccountController extends Controller
{
    public function __construct(private PasswordSetupLinkSender $passwordSetupLinkSender) {}

    public function index()
    {
        $this->ensureAdministratorAccess();

        $manageableRoleSlugs = $this->manageableRoleSlugs();
        $staff = User::with(['roles', 'department'])
            ->whereHas('roles', fn ($query) => $query->whereIn('slug', $manageableRoleSlugs))
            ->latest()
            ->paginate(15);

        return view('staff-accounts.index', compact('staff'));
    }

    public function create()
    {
        $this->ensureAdministratorAccess();

        $roles = Role::whereIn('slug', $this->manageableRoleSlugs())
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $departments = Department::where('status', 'active')->orderBy('name')->get();

        return view('staff-accounts.create', compact('roles', 'departments'));
    }

    public function store(Request $request)
    {
        $this->ensureAdministratorAccess();

        $manageableRoleSlugs = $this->manageableRoleSlugs();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => [
                'required',
                'string',
                Rule::in($manageableRoleSlugs),
                Rule::exists('roles', 'slug')->where(fn ($query) => $query->where('status', 'active')),
            ],
            'department_id' => [
                'required_if:role,hod',
                'nullable',
                'integer',
                Rule::exists('departments', 'id')->where(fn ($query) => $query->where('status', 'active')),
            ],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $role = Role::where('slug', $validated['role'])
                ->where('status', 'active')
                ->firstOrFail();

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Str::random(64),
                'department_id' => $validated['role'] === 'hod'
                    ? ($validated['department_id'] ?? null)
                    : null,
            ]);

            $user->forceFill([
                'status' => 'active',
                'must_change_password' => true,
            ])->save();
            $user->roles()->sync([$role->id]);

            return $user;
        });

        if (! $this->passwordSetupLinkSender->send($user)) {
            return redirect()
                ->route('staff-accounts.index')
                ->with('warning', 'Account created, but the password setup email could not be delivered. Check the mail settings and use Resend setup email to retry.');
        }

        return redirect()
            ->route('staff-accounts.index')
            ->with('success', 'Account created. A password setup link was emailed to the account holder.');
    }

    public function resendSetupEmail(User $staff)
    {
        $this->ensureAdministratorAccess();
        abort_unless(
            $staff->hasAnyRole($this->manageableRoleSlugs()),
            404,
            'Account not found.'
        );
        abort_unless($staff->status === 'active', 409, 'Activate this staff account before sending a password setup email.');
        abort_unless($staff->must_change_password, 409, 'Password setup is complete. The account holder can request a password reset from the login page.');

        if (! $this->passwordSetupLinkSender->send($staff)) {
            return back()->with('warning', 'The password setup email could not be delivered. Check the mail settings and try again.');
        }

        return back()->with('success', 'Password setup email sent to the account holder.');
    }

    public function updateStatus(Request $request, User $staff)
    {
        $this->ensureAdministratorAccess();
        abort_unless(
            $staff->hasAnyRole($this->manageableRoleSlugs()),
            404,
            'Account not found.'
        );

        $validated = $request->validate([
            'status' => ['required', 'in:active,inactive'],
        ]);

        $staff->forceFill(['status' => $validated['status']])->save();

        return back()->with(
            'success',
            $validated['status'] === 'active'
                ? 'Account activated.'
                : 'Account deactivated.'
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

    private function manageableRoleSlugs(): array
    {
        return Auth::user()?->hasAnyRole(['super-admin'])
            ? ['admin', 'hod', 'lecturer']
            : ['hod', 'lecturer'];
    }
}
