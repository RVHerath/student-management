<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $adminConfig = config('studenthub.initial_admin');
        $email = $adminConfig['email'] ?? 'admin@studenthub.com';

        // Never overwrite an existing administrator's name, password, or status.
        if (User::where('email', $email)->exists()) {
            return;
        }

        $password = $adminConfig['password'] ?? null;

        if (! is_string($password) || strlen($password) < 12) {
            throw new RuntimeException(
                'A new administrator is required. Set STUDENTHUB_ADMIN_PASSWORD in .env (at least 12 characters) before running the seeder.'
            );
        }

        $admin = new User([
            'name' => $adminConfig['name'] ?? 'Administrator',
            'email' => $email,
            'password' => $password,
        ]);

        // The migration defaults this to active; set explicitly for clarity.
        $admin->status = 'active';
        $admin->save();
    }
}
