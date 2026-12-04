<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Учётные записи создаются сидером; пароли хранятся только в виде хеша (cast "hashed"). */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['login' => 'admin'], [
            'name' => 'Администратор', 'password' => 'toor', 'role' => User::ROLE_ADMIN,
        ]);
        User::updateOrCreate(['login' => 'analyst'], [
            'name' => 'Аналитик', 'password' => 'an@lyst-2026', 'role' => User::ROLE_ANALYST,
        ]);
    }
}
