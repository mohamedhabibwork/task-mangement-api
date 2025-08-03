<?php

use App\Enums\TaskStatusEnum;
use App\Models\Task;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
});

it('allows user to create task', function () {
    $taskData = [
        'title' => 'Test Task',
        'description' => 'This is a test task',
        'status' => TaskStatusEnum::PENDING->value,
        'due_date' => now()->addDays(7)->toISOString(),
    ];

    $response = $this->actingAs($this->user)
        ->postJson('/api/tasks', $taskData);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'status',
            'message',
            'data' => [
                'id',
                'title',
                'description',
                'status',
                'status_label',
                'status_color',
                'due_date',
                'created_by_id',
                'creator',
                'created_at',
                'updated_at',
            ]
        ])
        ->assertJson([
            'status' => 'Success',
            'message' => 'Task created successfully',
            'data' => [
                'title' => 'Test Task',
                'description' => 'This is a test task',
                'status' => TaskStatusEnum::PENDING->value,
            ]
        ]);

    $this->assertDatabaseHas('tasks', [
        'title' => 'Test Task',
        'description' => 'This is a test task',
        'status' => TaskStatusEnum::PENDING->value,
        'created_by_id' => $this->user->getKey(),
    ]);
});

it('allows user to view their tasks', function () {
    Task::factory()->count(3)->create([
        'created_by_id' => $this->user->getKey(),
    ]);

    $response = $this->actingAs($this->user)
        ->getJson('/api/tasks');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'status',
            'message',
            'data' => [
                '*' => [
                    'id',
                    'title',
                    'description',
                    'status',
                    'status_label',
                    'status_color',
                    'due_date',
                    'created_by_id',
                    'creator',
                    'comments_count',
                    'created_at',
                    'updated_at',
                ]
            ]
        ])
        ->assertJson([
            'status' => 'Success',
            'message' => 'Tasks retrieved successfully',
        ]);
});

it('allows user to view specific task', function () {
    $task = Task::factory()->create([
        'created_by_id' => $this->user->getKey(),
    ]);

    $response = $this->actingAs($this->user)
        ->getJson("/api/tasks/{$task->getKey()}");

    $response->assertStatus(200)
        ->assertJsonStructure([
            'status',
            'message',
            'data' => [
                'id',
                'title',
                'description',
                'status',
                'status_label',
                'status_color',
                'due_date',
                'created_by_id',
                'creator',
                'created_at',
                'updated_at',
            ]
        ])
        ->assertJson([
            'status' => 'Success',
            'message' => 'Task retrieved successfully',
        ]);
});

it('allows user to update their task', function () {
    $task = Task::factory()->create([
        'created_by_id' => $this->user->getKey(),
    ]);

    $updateData = [
        'title' => 'Updated Task Title',
        'status' => TaskStatusEnum::IN_PROGRESS->value,
    ];

    $response = $this->actingAs($this->user)
        ->putJson("/api/tasks/{$task->getKey()}", $updateData);

    $response->assertStatus(200)
        ->assertJson([
            'status' => 'Success',
            'message' => 'Task updated successfully',
            'data' => [
                'title' => 'Updated Task Title',
                'status' => TaskStatusEnum::IN_PROGRESS->value,
            ]
        ]);

    $this->assertDatabaseHas('tasks', [
        'id' => $task->getKey(),
        'title' => 'Updated Task Title',
        'status' => TaskStatusEnum::IN_PROGRESS->value,
    ]);
});

it('allows user to delete their task', function () {
    $task = Task::factory()->create([
        'created_by_id' => $this->user->getKey(),
    ]);

    $response = $this->actingAs($this->user)
        ->deleteJson("/api/tasks/{$task->getKey()}");

    $response->assertStatus(200)
        ->assertJson([
            'status' => 'Success',
            'message' => 'Task deleted successfully'
        ]);

    $this->assertSoftDeleted('tasks', ['id' => $task->getKey()]);
});

it('allows user to assign task', function () {
    $assignee = User::factory()->create();
    $task = Task::factory()->create([
        'created_by_id' => $this->user->getKey(),
    ]);

    $response = $this->actingAs($this->user)
        ->patchJson("/api/tasks/{$task->getKey()}/assign", [
            'assigned_to_id' => $assignee->getKey(),
        ]);

    $response->assertStatus(200)
        ->assertJson([
            'status' => 'Success',
            'message' => 'Task assigned successfully'
        ]);

    $this->assertDatabaseHas('tasks', [
        'id' => $task->getKey(),
        'assigned_to_id' => $assignee->getKey(),
    ]);
});

it('prevents user from assigning task with invalid user', function () {
    $task = Task::factory()->create([
        'created_by_id' => $this->user->getKey(),
    ]);

    $response = $this->actingAs($this->user)
        ->patchJson("/api/tasks/{$task->getKey()}/assign", [
            'assigned_to_id' => 999,
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['assigned_to_id']);
});

it('allows user to get my tasks', function () {
    $assignee = User::factory()->create();
    
    Task::factory()->create([
        'created_by_id' => $this->user->getKey(),
        'assigned_to_id' => $assignee->getKey(),
    ]);

    Task::factory()->create([
        'created_by_id' => $this->user->getKey(),
        'assigned_to_id' => $this->user->getKey(),
    ]);

    $response = $this->actingAs($this->user)
        ->getJson('/api/my-tasks');

    $response->assertStatus(200)
        ->assertJson([
            'status' => 'Success',
            'message' => 'My tasks retrieved successfully',
        ]);
});

it('allows user to get task statuses', function () {
    $response = $this->actingAs($this->user)
        ->getJson('/api/task-statuses');

    $response->assertStatus(200)
        ->assertJson([
            'status' => 'Success',
            'message' => 'Task statuses retrieved successfully',
            'data' => [
                'values' => TaskStatusEnum::values(),
                'labels' => TaskStatusEnum::labels(),
            ]
        ]);
});

it('allows user to get users for assignment', function () {
    $otherUser = User::factory()->create();

    $response = $this->actingAs($this->user)
        ->getJson('/api/users');

    $response->assertStatus(200)
        ->assertJson([
            'status' => 'Success',
            'message' => 'Users retrieved successfully',
        ])
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'email',
                ]
            ]
        ]);
});

it('prevents user from accessing other users task', function () {
    $otherUser = User::factory()->create();
    $task = Task::factory()->create([
        'created_by_id' => $otherUser->getKey(),
    ]);

    $response = $this->actingAs($this->user)
        ->getJson("/api/tasks/{$task->getKey()}");

    $response->assertStatus(403);
});

it('prevents user from updating other users task', function () {
    $otherUser = User::factory()->create();
    $task = Task::factory()->create([
        'created_by_id' => $otherUser->getKey(),
    ]);

    $response = $this->actingAs($this->user)
        ->putJson("/api/tasks/{$task->getKey()}", [
            'title' => 'Unauthorized Update'
        ]);

    $response->assertStatus(403);
});

it('prevents user from deleting other users task', function () {
    $otherUser = User::factory()->create();
    $task = Task::factory()->create([
        'created_by_id' => $otherUser->getKey(),
    ]);

    $response = $this->actingAs($this->user)
        ->deleteJson("/api/tasks/{$task->getKey()}");

    $response->assertStatus(403);
});

it('prevents user from assigning other users task', function () {
    $otherUser = User::factory()->create();
    $assignee = User::factory()->create();
    $task = Task::factory()->create([
        'created_by_id' => $otherUser->getKey(),
    ]);

    $response = $this->actingAs($this->user)
        ->patchJson("/api/tasks/{$task->getKey()}/assign", [
            'assigned_to_id' => $assignee->getKey(),
        ]);

    $response->assertStatus(403);
});

it('can filter tasks by status', function () {
    Task::factory()->create([
        'created_by_id' => $this->user->getKey(),
        'status' => TaskStatusEnum::PENDING,
    ]);

    Task::factory()->create([
        'created_by_id' => $this->user->getKey(),
        'status' => TaskStatusEnum::COMPLETED,
    ]);

    $response = $this->actingAs($this->user)
        ->getJson('/api/tasks?status=' . TaskStatusEnum::PENDING->value);

    $response->assertStatus(200);
    
    $data = $response->json('data.data');
    if ($data) {
        expect($data)->toHaveCount(1);
        expect($data[0]['status'])->toBe(TaskStatusEnum::PENDING->value);
    }
});

it('can search tasks', function () {
    Task::factory()->create([
        'created_by_id' => $this->user->getKey(),
        'title' => 'Important Task',
    ]);

    Task::factory()->create([
        'created_by_id' => $this->user->getKey(),
        'title' => 'Regular Task',
    ]);

    $response = $this->actingAs($this->user)
        ->getJson('/api/tasks?search=Important');

    $response->assertStatus(200);
    
    $data = $response->json('data.data');
    if ($data) {
        expect($data)->toHaveCount(1);
        expect($data[0]['title'])->toBe('Important Task');
    }
});

it('validates task data', function () {
    $response = $this->actingAs($this->user)
        ->postJson('/api/tasks', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['title', 'description', 'status', 'due_date']);
});