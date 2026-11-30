<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Creates only the initial administrator. Runtime users are managed by the admin UI. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $existing = User::where('role', User::ADMIN)->first();
        if ($existing) {
            return;
        }

        $password = config('app.initial_admin_password');
        $email = config('app.initial_admin_email');
        $fullName = config('app.initial_admin_name');
        $idNumber = config('app.initial_admin_id_number');

        if (! is_string($password) || strlen($password) < 12) {
            throw new \RuntimeException('Set INITIAL_ADMIN_PASSWORD to a password of at least 12 characters before creating the initial administrator.');
        }
        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('Set INITIAL_ADMIN_EMAIL to a valid email address before creating the initial administrator.');
        }

        User::create([
                'id_number' => $idNumber,
                'full_name' => $fullName,
                'email' => $email,
                'password_hash' => $password,
                'role' => User::ADMIN,
                'is_active' => true,
            ]);
    }
}
