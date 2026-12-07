<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Administrador SGCV', 'email' => 'administrador@sgcv.test', 'role' => 'administrador'],
            ['name' => 'Veterinario SGCV', 'email' => 'veterinario@sgcv.test', 'role' => 'veterinario'],
            ['name' => 'Recepcionista SGCV', 'email' => 'recepcionista@sgcv.test', 'role' => 'recepcionista'],
        ] as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'role' => $user['role'],
                    'password' => Hash::make('password123'),
                    'active' => true,
                ],
            );
        }
    }
}
