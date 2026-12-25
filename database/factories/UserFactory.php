<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->lexify('user_????????'),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Rahasia#123'),
            'pin' => '123456',
            'role' => 'user',
            'status' => 'active',
            'employee_id' => Employee::factory(),
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => 'admin']);
    }

    public function pending(): static
    {
        return $this->state(['status' => 'pending', 'pin' => null]);
    }

    /**
     * @param  array<string, list<string>>  $permissions
     */
    public function withAccess(array $permissions): static
    {
        return $this->state(['employee_id' => Employee::factory()->state(['permissions' => $permissions])]);
    }
}
