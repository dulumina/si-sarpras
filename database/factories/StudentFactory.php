<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_number' => fake()->unique()->numerify('STD-#####'),
            'name' => fake()->name(),
            'class_name' => fake()->randomElement(['X-A', 'X-B', 'XI-A', 'XI-B', 'XII-A']),
            'email' => fake()->optional()->safeEmail(),
            'phone' => fake()->optional()->numerify('08##########'),
            'is_active' => true,
        ];
    }
}
