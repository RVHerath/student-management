<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roleIds = DB::table('roles')->pluck('id', 'slug');

        $permissionIds = DB::table('permissions')
            ->pluck('id', 'slug');

        $roleManagementPermissions = [
            'roles.view',
            'roles.manage',
            'permissions.view',
            'permissions.manage',
        ];
        $adminPermissions = array_values(array_diff(
            $permissionIds->keys()->all(),
            $roleManagementPermissions
        ));

        $rolePermissions = [

            // Super Admin - All permissions
            'super-admin' => $permissionIds->keys()->all(),

            // Admin - University-wide management
            'admin' => $adminPermissions,

            // HOD - Department-level academic management
            'hod' => [
                'dashboard.view',
                'departments.view',
                'departments.manage',
                'programs.view',
                'programs.manage',
                'students.view',
                'students.update',
                'lecturers.view',
                'lecturers.manage',
                'courses.view',
                'courses.manage',
                'course_offerings.view',
                'course_offerings.manage',
                'course_offerings.assign_lecturer',
                'enrollments.view',
                'enrollments.manage',
                'attendance.view',
                'attendance.mark',
                'quizzes.view',
                'quizzes.manage',
                'examinations.view',
                'examinations.manage',
                'results.view',
                'results.enter',
                'results.publish',
                'timetable.view',
                'timetable.manage',
                'notifications.view',
                'notifications.manage',
                'reports.view',
                'reports.export',
                'profile.view',
                'profile.update',
            ],

            // Lecturer - Assigned academic activities
            'lecturer' => [
                'dashboard.view',
                'students.view',
                'courses.view',
                'course_offerings.view',
                'enrollments.view',
                'attendance.view',
                'attendance.mark',
                'quizzes.view',
                'quizzes.manage',
                'resources.view',
                'resources.manage',
                'examinations.view',
                'examinations.manage',
                'results.view',
                'results.enter',
                'timetable.view',
                'notifications.view',
                'notifications.manage',
                'reports.view',
                'profile.view',
                'profile.update',
            ],

            // Student - Personal academic portal
            'student' => [
                'dashboard.view',
                'courses.view',
                'course_offerings.view',
                'enrollments.view',
                'attendance.view',
                'quizzes.view',
                'resources.view',
                'examinations.view',
                'results.view',
                'timetable.view',
                'finance.view',
                'notifications.view',
                'profile.view',
                'profile.update',
            ],
        ];

        DB::transaction(function () use (
            $roleIds,
            $permissionIds,
            $rolePermissions,
            $roleManagementPermissions
        ) {
            $now = now();

            DB::table('role_permissions')
                ->where('role_id', $roleIds['admin'])
                ->whereIn(
                    'permission_id',
                    $permissionIds->only($roleManagementPermissions)->values()
                )
                ->delete();

            foreach ($rolePermissions as $roleSlug => $permissions) {

                if (! $roleIds->has($roleSlug)) {
                    throw new RuntimeException(
                        "Role not found: {$roleSlug}"
                    );
                }

                foreach ($permissions as $permissionSlug) {

                    if (! $permissionIds->has($permissionSlug)) {
                        throw new RuntimeException(
                            "Permission not found: {$permissionSlug}"
                        );
                    }

                    DB::table('role_permissions')->insertOrIgnore([
                        'role_id' => $roleIds[$roleSlug],
                        'permission_id' => $permissionIds[$permissionSlug],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            $restrictedAdminPermissions = collect([
                'roles.view',
                'roles.manage',
                'permissions.view',
                'permissions.manage',
            ])->filter(fn ($slug) => $permissionIds->has($slug))
                ->map(fn ($slug) => $permissionIds[$slug])
                ->all();

            if ($restrictedAdminPermissions !== []) {
                DB::table('role_permissions')
                    ->where('role_id', $roleIds['admin'])
                    ->whereIn('permission_id', $restrictedAdminPermissions)
                    ->delete();
            }
        });
    }
}
