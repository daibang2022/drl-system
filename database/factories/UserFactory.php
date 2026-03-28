<?php

// database/factories/UserFactory.php
namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'password' => 'Pass@123', // sẽ được hash bởi mutator trong Model User
            'full_name' => fake()->name(),
            'role' => 'user',
            'position_type_id' => 4, // đoàn viên
            'status' => 'active',
        ];
    }
}
