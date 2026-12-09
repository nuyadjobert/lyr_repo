<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $firstName = config('lyr.admin.first_name');
        $lastName = config('lyr.admin.last_name');
        $email = config('lyr.admin.email');
        $password = config('lyr.admin.password');

        if (empty($email) || empty($password)) {
            throw new \RuntimeException(
                'Admin email and password must be configured in .env.'
            );
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'password' => $password,
                'role' => 'admin',
            ]
        );
    }
}
