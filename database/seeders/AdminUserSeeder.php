<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\DummyPassword;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'ryan@medify.id'],
            [
                'name' => 'Ryan',
                'username' => 'aryanata_andi',
                'email_verified_at' => now(),
                'password' => Hash::make(DummyPassword::value()),
            ]
        );

        $user->assignRole('admin');
    }
}
