<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class UserRoleSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            // Find the existing Admin user
            $user = DB::table('users')
                ->where('email', 'admin@studenthub.com')
                ->first();

            if (!$user) {
                throw new RuntimeException(
                    'Admin user not found.'
                );
            }

            // Find the Super Admin role
            $role = DB::table('roles')
                ->where('slug', 'super-admin')
                ->first();

            if (!$role) {
                throw new RuntimeException(
                    'Super Admin role not found.'
                );
            }

            // Assign Super Admin role without duplicates
            DB::table('user_roles')->insertOrIgnore([
                'user_id' => $user->id,
                'role_id' => $role->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }
}
