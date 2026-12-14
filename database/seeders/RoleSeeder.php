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

        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(
                ['slug' => $role['slug']],
                [
                    'name' => $role['name'],
                    'description' => $role['description'],
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
