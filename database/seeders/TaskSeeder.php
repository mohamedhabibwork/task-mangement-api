<?php

namespace Database\Seeders;

use App\Enums\TaskStatusEnum;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create test users
        $user1 = User::factory()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
        ]);

        $user2 = User::factory()->create([
            'name' => 'Jane Smith',
            'email' => 'jane@example.com',
        ]);

        // Create tasks
        $tasks = [
            [
                'title' => 'Complete API Documentation',
                'description' => 'Write comprehensive API documentation for the task management system',
                'status' => TaskStatusEnum::IN_PROGRESS,
                'due_date' => now()->addDays(7),
                'created_by_id' => $user1->getKey(),
                'assigned_to_id' => $user2->getKey(),
            ],
            [
                'title' => 'Implement Authentication',
                'description' => 'Set up Laravel Sanctum for API authentication',
                'status' => TaskStatusEnum::COMPLETED,
                'due_date' => now()->subDays(2),
                'created_by_id' => $user1->getKey(),
                'assigned_to_id' => $user1->getKey(),
            ],
            [
                'title' => 'Design Database Schema',
                'description' => 'Create the database schema for tasks and comments',
                'status' => TaskStatusEnum::PENDING,
                'due_date' => now()->addDays(14),
                'created_by_id' => $user2->getKey(),
                'assigned_to_id' => $user1->getKey(),
            ],
            [
                'title' => 'Write Unit Tests',
                'description' => 'Create comprehensive test coverage for all API endpoints',
                'status' => TaskStatusEnum::PENDING,
                'due_date' => now()->addDays(10),
                'created_by_id' => $user2->getKey(),
                'assigned_to_id' => $user2->getKey(),
            ],
        ];

        foreach ($tasks as $taskData) {
            $task = Task::create($taskData);

            // Add some comments to tasks
            if ($task->status === TaskStatusEnum::IN_PROGRESS) {
                $task->comments()->create([
                    'comment' => 'Great progress on the documentation!',
                    'user_id' => $user2->getKey(),
                ]);

                $task->comments()->create([
                    'comment' => 'I\'ll add more examples to the API docs.',
                    'user_id' => $user1->getKey(),
                ]);
            }

            if ($task->status === TaskStatusEnum::COMPLETED) {
                $task->comments()->create([
                    'comment' => 'Authentication is working perfectly!',
                    'user_id' => $user1->getKey(),
                ]);
            }
        }
    }
}
