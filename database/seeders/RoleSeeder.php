<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'Super Admin',
                'slug' => 'super-admin',
                'description' => 'Has full access to the StudentHub system.',
            ],
            [
                'name' => 'Admin',
                'slug' => 'admin',
                'description' => 'Manages university-wide operations.',
            ],
            [
                'name' => 'HOD',
                'slug' => 'hod',
                'description' => 'Manages department operations.',
            ],
            [
                'name' => 'Lecturer',
                'slug' => 'lecturer',
                'description' => 'Manages assigned courses and students.',
            ],
            [
                'name' => 'Student',
                'slug' => 'student',
                'description' => 'Accesses personal academic information.',
            ],
        ];

        $now = now();

        foreach ($roles as &$role) {
            $role['created_at'] = $now;
            $role['updated_at'] = $now;
        }

        unset($role);

        DB::table('roles')->upsert(
            $roles,
            ['slug'],
            ['name', 'description', 'updated_at']
        );
    }
}
