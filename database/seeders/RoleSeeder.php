<?php

namespace Database\Seeders;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RoleSeeder extends Seeder
{
    /**
     * Seed role-assigned users for development and testing.
     *
     * Password is loaded from config('app.seeders.default_user_password').
     */
    public function run(): void
    {
        $defaultUserPassword = config('app.seeders.default_user_password');

        User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make($defaultUserPassword),
                'role' => RoleEnum::Admin,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'editor@example.com'],
            [
                'name' => 'Editor User',
                'password' => Hash::make($defaultUserPassword),
                'role' => RoleEnum::Editor,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'Regular User',
                'password' => Hash::make($defaultUserPassword),
                'role' => RoleEnum::User,
            ]
        );
    }
}
