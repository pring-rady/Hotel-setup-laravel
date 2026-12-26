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
        $users = [
            [
                'id' => 1,
                'name' => 'heng',
                'email' => 'john@gmail.com',
                'role' => 'admin',
            ],
            [
                'id' => 2,
                'name' => 'dy',
                'email' => 'david@gmail.com',
                'role' => 'seller',
            ],
            [
                'id' => 3,
                'name' => 'thoung',
                'email' => 'mary@gmail.com',
                'role' => 'customer',
            ],
        ];

        $password = Hash::make('123456789');

        foreach ($users as $data) {
            $user = User::firstOrNew(['id' => $data['id']]);
            $user->forceFill([
                'id' => $data['id'],
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $data['role'],
                'password' => $password,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        }

        $extraAdmin = User::firstOrNew(['email' => 'brononame456@gmail.com']);
        $extraAdmin->forceFill([
            'name' => $extraAdmin->name ?: 'brononame',
            'email' => 'brononame456@gmail.com',
            'role' => 'admin',
            'password' => $password,
            'email_verified_at' => $extraAdmin->email_verified_at ?? now(),
        ])->save();
    }
}
