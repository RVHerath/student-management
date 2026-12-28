<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class SyncSuperAdminPasswordSeeder extends Seeder
{
    public function run(): void
    {
        $adminConfig = config('studenthub.initial_admin');
        $email = $adminConfig['email'] ?? null;
        $password = $adminConfig['password'] ?? null;

        if (
            ! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || ! is_string($password) || strlen($password) < 12
        ) {
            throw new RuntimeException(
                'Set STUDENTHUB_ADMIN_EMAIL and a unique STUDENTHUB_ADMIN_PASSWORD of at least 12 characters in .env.'
            );
        }

        $user = User::where('email', $email)->first();

        if (! $user || $user->status !== 'active' || ! $user->hasAnyRole(['super-admin'])) {
            throw new RuntimeException(
                'No active Super Admin account matches STUDENTHUB_ADMIN_EMAIL; no password was changed.'
            );
        }

        $user->password = $password;
        $user->save();
    }
}
