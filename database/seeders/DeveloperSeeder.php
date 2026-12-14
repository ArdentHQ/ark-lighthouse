<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DeveloperSeeder extends Seeder
{
    /**
     * Dev users seeded with the factory's default password ("password").
     *
     * @var array<int, array{name: string, email: string, role: UserRole}>
     */
    protected const USERS = [
        ['name' => 'Rok', 'email' => 'rok@ardenthq.com', 'role' => UserRole::Admin],
        ['name' => 'Sam', 'email' => 'sam@ardenthq.com', 'role' => UserRole::Admin],
        ['name' => 'Alex', 'email' => 'alex@ardenthq.com', 'role' => UserRole::Admin],
        ['name' => 'Goga', 'email' => 'goga@ardenthq.com', 'role' => UserRole::Admin],
        ['name' => 'Shahin', 'email' => 'shahin@ardenthq.com', 'role' => UserRole::Admin],
        ['name' => 'Alfonso', 'email' => 'alfonso@ardenthq.com', 'role' => UserRole::Admin],
        ['name' => 'Michel', 'email' => 'michel@ardenthq.com', 'role' => UserRole::Admin],
        ['name' => 'Test User', 'email' => 'user@example.com', 'role' => UserRole::User],
        ['name' => 'Unclaimed User', 'email' => 'unclaimed@example.com', 'role' => UserRole::User],
    ];

    /**
     * Seed the dev users, skipping any that already exist.
     */
    public function run(): void
    {
        foreach (static::USERS as $userData) {
            $this->seedUser($userData);
        }
    }

    /**
     * Seed a single dev user. The factory is used because `role` is not
     * mass assignable.
     *
     * @param  array{name: string, email: string, role: UserRole}  $userData
     */
    protected function seedUser(array $userData): User
    {
        return User::query()->firstWhere('email', $userData['email'])
            ?? User::factory()->create($userData);
    }
}
