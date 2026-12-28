<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class SyncAdminAccountPasswordSeeder extends Seeder
{
    public function run(): void
    {
        $adminConfig = config('studenthub.admin_account');
        $email = $adminConfig['email'] ?? null;
        $password = $adminConfig['password'] ?? null;

        if (
            ! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || ! is_string($password) || strlen($password) < 12
        ) {
            throw new RuntimeException(
                'Set STUDENTHUB_ADMIN_ACCOUNT_EMAIL and a unique STUDENTHUB_ADMIN_ACCOUNT_PASSWORD of at least 12 characters in .env.'
            );
        }

        $user = User::where('email', $email)->first();

        if (
            ! $user || $user->status !== 'active'
            || ! $user->hasAnyRole(['admin']) || $user->hasAnyRole(['super-admin'])
        ) {
            throw new RuntimeException(
                'No active, non-Super-Admin account with the Admin role matches STUDENTHUB_ADMIN_ACCOUNT_EMAIL; no password was changed.'
            );
        }

        $user->password = $password;
        $user->save();
    }
}
