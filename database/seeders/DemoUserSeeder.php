<?php

namespace Database\Seeders;

use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            'super-admin' => config('studenthub.demo_accounts.super_admin'),
            'admin' => config('studenthub.demo_accounts.admin'),
            'lecturer' => config('studenthub.demo_accounts.teacher'),
            'student' => config('studenthub.demo_accounts.student'),
        ];

        DB::transaction(function () use ($accounts) {
            foreach ($accounts as $roleSlug => $account) {
                $email = is_array($account) ? ($account['email'] ?? null) : null;
                $name = is_array($account) ? ($account['name'] ?? null) : null;
                $password = is_array($account) ? ($account['password'] ?? null) : null;

                if (! is_string($email) || $email === '' ||
                    ! is_string($name) || $name === '' ||
                    ! is_string($password) || strlen($password) < 12) {
                    throw new RuntimeException("Invalid demo account configuration for role: {$roleSlug}");
                }

                $user = User::where('email', $email)->first();

                if (! $user) {
                    $user = new User([
                        'name' => $name,
                        'email' => $email,
                        'password' => $password,
                    ]);
                    $user->email_verified_at = now();
                    $user->status = 'active';
                    $user->must_change_password = false;
                    $user->save();
                }

                $role = DB::table('roles')->where('slug', $roleSlug)->first();

                if (! $role) {
                    throw new RuntimeException("Role not found: {$roleSlug}");
                }

                // Keep demo accounts limited to their intended role.
                DB::table('user_roles')->where('user_id', $user->id)->delete();
                DB::table('user_roles')->insertOrIgnore([
                    'user_id' => $user->id,
                    'role_id' => $role->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($roleSlug === 'student' && ! Student::where('user_id', $user->id)->exists()) {
                    Student::create([
                        'user_id' => $user->id,
                        'reg_no' => 'STU-DEMO-001',
                        'name' => $name,
                        'Address' => 'Demo Address',
                        'dob' => '2000-01-01',
                        'Age' => 26,
                        'email' => $email,
                        'phone' => '0000000000',
                        'gender' => 'Other',
                        'status' => 'active',
                    ]);
                }
            }
        });
    }
}
