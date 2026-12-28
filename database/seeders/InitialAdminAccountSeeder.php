<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InitialAdminAccountSeeder extends Seeder
{
    public function run(): void
    {
        $adminConfig = config('studenthub.admin_account');
        $name = $adminConfig['name'] ?? null;
        $email = $adminConfig['email'] ?? null;
        $password = $adminConfig['password'] ?? null;

        if (
            ! is_string($name) || trim($name) === ''
            || ! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || ! is_string($password) || strlen($password) < 12
        ) {
            throw new RuntimeException(
                'Set STUDENTHUB_ADMIN_ACCOUNT_NAME, STUDENTHUB_ADMIN_ACCOUNT_EMAIL, and a password of at least 12 characters in .env.'
            );
        }

        DB::transaction(function () use ($name, $email, $password): void {
            if (User::where('email', $email)->exists()) {
                throw new RuntimeException(
                    "An account already uses {$email}; no account or password was changed."
                );
            }

            $role = Role::where('slug', 'admin')
                ->where('status', 'active')
                ->first();

            if (! $role) {
                throw new RuntimeException('Active Admin role not found. Run the normal database seeder first.');
            }

            $user = new User([
                'name' => trim($name),
                'email' => $email,
                'password' => $password,
            ]);
            $user->status = 'active';
            $user->must_change_password = false;
            $user->save();
            $user->roles()->attach($role->id);
        });
    }
}
