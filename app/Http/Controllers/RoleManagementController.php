<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class RoleManagementController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeAccess($request);

        $roles = Role::withCount(['permissions', 'users'])
            ->where('slug', '!=', 'super-admin')
            ->orderBy('name')
            ->get();

        return view('roles.index', compact('roles'));
    }

    public function editPermissions(Request $request, Role $role)
    {
        $this->authorizeAccess($request);
        $this->authorizeTargetRole($role);

        $role->load('permissions');
        $permissionGroups = Permission::query()
            ->orderBy('slug')
            ->get()
            ->groupBy(fn (Permission $permission) => Str::headline(Str::before($permission->slug, '.')));

        return view('roles.permissions', compact('role', 'permissionGroups'));
    }

    public function updatePermissions(Request $request, Role $role)
    {
        $this->authorizeAccess($request);
        $this->authorizeTargetRole($role);

        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'distinct', Rule::exists('permissions', 'id')],
        ]);

        DB::transaction(function () use ($role, $validated) {
            $role->permissions()->sync(array_values($validated['permissions'] ?? []));
        });

        return redirect()
            ->route('roles.index')
            ->with('success', "Permissions updated for {$role->name}.");
    }

    private function authorizeAccess(Request $request): void
    {
        abort_unless(
            $request->user()->hasAnyRole(['super-admin']),
            403,
            'Only Super Admin accounts can manage roles and permissions.'
        );
    }

    private function authorizeTargetRole(Role $role): void
    {
        abort_if(
            $role->slug === 'super-admin',
            403,
            'Super Admin permissions cannot be changed.'
        );
    }
}
