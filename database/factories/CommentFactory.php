<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Comment>
 */
class CommentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'commentable_id' => $this->faker->boolean ? Task::factory() : User::factory(),
            'commentable_type' => $this->faker->randomElement(['App\Models\Task', 'App\Models\User']),
            'user_id' => User::factory(),
            'comment' => $this->faker->paragraph,
        ];
    }
}
