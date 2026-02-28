<?php

namespace Database\Seeders;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Seed role-assigned users for development and testing.
     *
     * Admin: admin@example.com / password
     * Editor: editor@example.com / password
     * User: user@example.com / password
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'rene.zehl@ayatmedia.de'],
            [
                'name' => 'Rene',
                'password' => bcrypt('11111111'),
                'role' => RoleEnum::Admin,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'editor@example.com'],
            [
                'name' => 'Editor User',
                'password' => bcrypt('11111111'),
                'role' => RoleEnum::Editor,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'Regular User',
                'password' => bcrypt('11111111'),
                'role' => RoleEnum::User,
            ]
        );
    }
}
