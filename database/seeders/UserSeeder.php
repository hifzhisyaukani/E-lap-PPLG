<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('1234'),
                'role' => 'guru',
            ]
        );

        User::updateOrCreate(
            ['email' => 'sapras@gmail.com'],
            [
                'name' => 'Sapras',
                'password' => Hash::make('1234'),
                'role' => 'sapras',
            ]
        );
    }
}
