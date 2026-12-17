<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class HostFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'display_name' => fake()->company(),
            'company' => fake()->company(),
            'bio' => fake()->paragraph(),
            'status' => 'approved',
            'verified_at' => now(),
        ];
    }
}
