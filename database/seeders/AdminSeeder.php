<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        if (blank(config('admin.email')) || blank(config('admin.password'))) {
            throw new RuntimeException('ADMIN_EMAIL and ADMIN_PASSWORD must be set in .env before seeding the admin user.');
        }

        $admin = User::updateOrCreate(
            ['email' => config('admin.email')],
            [
                'name' => 'Admin',
                'password' => config('admin.password'),
            ],
        );

        $admin->forceFill([
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
            'email_verified_at' => $admin->email_verified_at ?? now(),
        ])->save();
    }
}
