<?php

namespace Database\Factories;

use App\Models\Profilee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profilee>
 */
class ProfileeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'firstname' => fake()->firstName(),
            'lastname' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'dob' => fake()->dateTimeBetween('-90 years', '-18 years')->format('Y-m-d'),
            'gender' => fake()->randomElement(['Male', 'Female', 'Other']),
            'postcode' => fake()->postcode(),
            'mobile' => fake()->numerify('09#########'),
        ];
    }
}
