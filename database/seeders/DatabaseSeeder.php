<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed users for different roles
        $users = [
            [
                'name' => 'Admin TAMep',
                'email' => 'admin@tamep.gob.bo',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
            ],
            [
                'name' => 'Comercial TAMep',
                'email' => 'comercial@tamep.gob.bo',
                'password' => Hash::make('password'),
                'role' => User::ROLE_COMERCIAL,
            ],
            [
                'name' => 'Combustible TAMep',
                'email' => 'combustible@tamep.gob.bo',
                'password' => Hash::make('password'),
                'role' => User::ROLE_COMBUSTIBLE,
            ],
            [
                'name' => 'Consulta TAMep',
                'email' => 'consulta@tamep.gob.bo',
                'password' => Hash::make('password'),
                'role' => User::ROLE_CONSULTA,
            ],
        ];

        foreach ($users as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                $userData
            );
        }

        // Sembrar tarifas si es necesario
        $this->call([
            TarifasComercialSeeder::class,
        ]);
    }
}

