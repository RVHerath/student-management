<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class UserRoleSeeder extends Seeder
{
    public function run(): void
    {
        $adminEmail = config('studenthub.initial_admin.email', 'admin@studenthub.com');

        DB::transaction(function () use ($adminEmail) {
            $user = DB::table('users')
                ->where('email', $adminEmail)
                ->first();

            if (! $user) {
                throw new RuntimeException(
                    "Initial administrator account not found: {$adminEmail}"
                );
            }

            $role = DB::table('roles')
                ->where('slug', 'super-admin')
                ->first();

            if (! $role) {
                throw new RuntimeException('Super Admin role not found.');
            }

            // Assign the Super Admin role without duplicating existing role links.
            DB::table('user_roles')->insertOrIgnore([
                'user_id' => $user->id,
                'role_id' => $role->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }
}
