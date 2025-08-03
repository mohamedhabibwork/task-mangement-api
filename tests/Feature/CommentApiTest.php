<?php

use App\Models\Comment;
use App\Models\Task;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->task = Task::factory()->create([
        'created_by_id' => $this->user->getKey(),
    ]);
});

it('allows user to create comment on task', function () {
    $commentData = [
        'comment' => 'This is a test comment',
    ];

    $response = $this->actingAs($this->user)
        ->postJson("/api/tasks/{$this->task->getKey()}/comments", $commentData);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'status',
            'message',
            'data' => [
                'id',
                'comment',
                'task_id',
                'user_id',
                'user',
                'created_at',
                'updated_at',
            ]
        ])
        ->assertJson([
            'status' => 'Success',
            'message' => 'Comment created successfully',
            'data' => [
                'comment' => 'This is a test comment',
            ]
        ]);

    $this->assertDatabaseHas('comments', [
        'comment' => 'This is a test comment',
        'commentable_type' => Task::class,
        'commentable_id' => $this->task->getKey(),
        'user_id' => $this->user->getKey(),
    ]);
});

it('allows user to view task comments', function () {
    // Create some comments
    $this->task->comments()->create([
        'comment' => 'First comment',
        'user_id' => $this->user->getKey(),
    ]);

    $this->task->comments()->create([
        'comment' => 'Second comment',
        'user_id' => $this->user->getKey(),
    ]);

    $response = $this->actingAs($this->user)
        ->getJson("/api/tasks/{$this->task->getKey()}/comments");

    $response->assertStatus(200)
        ->assertJsonStructure([
            'status',
            'message',
            'data' => [
                '*' => [
                    'id',
                    'comment',
                    'task_id',
                    'user_id',
                    'user',
                    'created_at',
                    'updated_at',
                ]
            ]
        ])
        ->assertJson([
            'status' => 'Success',
            'message' => 'Comments retrieved successfully',
        ]);

    $data = $response->json('data');
    expect($data)->toHaveCount(2);
});

it('allows user to update their comment', function () {
    $comment = $this->task->comments()->create([
        'comment' => 'Original comment',
        'user_id' => $this->user->getKey(),
    ]);

    $updateData = [
        'comment' => 'Updated comment',
    ];

    $response = $this->actingAs($this->user)
        ->putJson("/api/comments/{$comment->getKey()}", $updateData);

    $response->assertStatus(200)
        ->assertJson([
            'status' => 'Success',
            'message' => 'Comment updated successfully',
            'data' => [
                'comment' => 'Updated comment',
            ]
        ]);

    $this->assertDatabaseHas('comments', [
        'id' => $comment->getKey(),
        'comment' => 'Updated comment',
    ]);
});

it('allows user to delete their comment', function () {
    $comment = $this->task->comments()->create([
        'comment' => 'Comment to delete',
        'user_id' => $this->user->getKey(),
    ]);

    $response = $this->actingAs($this->user)
        ->deleteJson("/api/comments/{$comment->getKey()}");

    $response->assertStatus(200)
        ->assertJson([
            'status' => 'Success',
            'message' => 'Comment deleted successfully'
        ]);

    $this->assertSoftDeleted('comments', ['id' => $comment->getKey()]);
});

it('prevents user from accessing comments on unauthorized task', function () {
    $otherUser = User::factory()->create();
    $otherTask = Task::factory()->create([
        'created_by_id' => $otherUser->getKey(),
    ]);

    $response = $this->actingAs($this->user)
        ->getJson("/api/tasks/{$otherTask->getKey()}/comments");

    $response->assertStatus(403);
});

it('prevents user from commenting on unauthorized task', function () {
    $otherUser = User::factory()->create();
    $otherTask = Task::factory()->create([
        'created_by_id' => $otherUser->getKey(),
    ]);

    $response = $this->actingAs($this->user)
        ->postJson("/api/tasks/{$otherTask->getKey()}/comments", [
            'comment' => 'Unauthorized comment'
        ]);

    $response->assertStatus(403);
});

it('prevents user from updating other users comment', function () {
    $otherUser = User::factory()->create();
    $comment = $this->task->comments()->create([
        'comment' => 'Other user comment',
        'user_id' => $otherUser->getKey(),
    ]);

    $response = $this->actingAs($this->user)
        ->putJson("/api/comments/{$comment->getKey()}", [
            'comment' => 'Unauthorized update'
        ]);

    $response->assertStatus(403);
});

it('prevents user from deleting other users comment', function () {
    $otherUser = User::factory()->create();
    $comment = $this->task->comments()->create([
        'comment' => 'Other user comment',
        'user_id' => $otherUser->getKey(),
    ]);

    $response = $this->actingAs($this->user)
        ->deleteJson("/api/comments/{$comment->getKey()}");

    $response->assertStatus(403);
});

it('validates comment data', function () {
    $response = $this->actingAs($this->user)
        ->postJson("/api/tasks/{$this->task->getKey()}/comments", [
            'comment' => '', // Empty comment
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['comment']);

    $response = $this->actingAs($this->user)
        ->postJson("/api/tasks/{$this->task->getKey()}/comments", [
            'comment' => str_repeat('a', 1001), // Too long
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['comment']);
});