<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Creates only the initial administrator. Runtime users are managed by the admin UI. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['id_number' => 'ADMIN001'],
            [
                'full_name' => 'System Administrator',
                'email' => 'admin001@example.test',
                'password_hash' => 'password',
                'role' => User::ADMIN,
                'is_active' => true,
            ],
        );
    }
}
