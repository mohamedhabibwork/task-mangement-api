<?php

use App\Enums\TaskStatusEnum;
use App\Models\Comment;
use App\Models\Task;
use App\Models\User;

beforeEach(function () {
    $this->user1 = User::factory()->create();
    $this->user2 = User::factory()->create();
    $this->task = Task::factory()->create([
        'created_by_id' => $this->user1->getKey(),
        'assigned_to_id' => $this->user2->getKey(),
    ]);
});

it('allows task creator to view task', function () {
    $response = $this->actingAs($this->user1)
        ->getJson("/api/tasks/{$this->task->getKey()}");
    
    $response->assertStatus(200);
});

it('allows task assignee to view task', function () {
    $response = $this->actingAs($this->user2)
        ->getJson("/api/tasks/{$this->task->getKey()}");
    
    $response->assertStatus(200);
});

it('prevents unauthorized user from viewing task', function () {
    $user3 = User::factory()->create();
    
    $response = $this->actingAs($user3)
        ->getJson("/api/tasks/{$this->task->getKey()}");
    
    $response->assertStatus(403);
});

it('allows task creator to update task', function () {
    $response = $this->actingAs($this->user1)
        ->putJson("/api/tasks/{$this->task->getKey()}", [
            'title' => 'Updated Title'
        ]);
    
    $response->assertStatus(200);
});

it('prevents task assignee from updating task', function () {
    $response = $this->actingAs($this->user2)
        ->putJson("/api/tasks/{$this->task->getKey()}", [
            'title' => 'Updated Title'
        ]);
    
    $response->assertStatus(403);
});

it('allows task creator to delete task', function () {
    $response = $this->actingAs($this->user1)
        ->deleteJson("/api/tasks/{$this->task->getKey()}");
    
    $response->assertStatus(200);
});

it('prevents task assignee from deleting task', function () {
    $response = $this->actingAs($this->user2)
        ->deleteJson("/api/tasks/{$this->task->getKey()}");
    
    $response->assertStatus(403);
});

it('allows task creator to view comments', function () {
    $response = $this->actingAs($this->user1)
        ->getJson("/api/tasks/{$this->task->getKey()}/comments");
    
    $response->assertStatus(200);
});

it('allows task assignee to view comments', function () {
    $response = $this->actingAs($this->user2)
        ->getJson("/api/tasks/{$this->task->getKey()}/comments");
    
    $response->assertStatus(200);
});

it('allows task creator to create comment', function () {
    $response = $this->actingAs($this->user1)
        ->postJson("/api/tasks/{$this->task->getKey()}/comments", [
            'comment' => 'Test comment'
        ]);
    
    $response->assertStatus(201);
});

it('allows task assignee to create comment', function () {
    $response = $this->actingAs($this->user2)
        ->postJson("/api/tasks/{$this->task->getKey()}/comments", [
            'comment' => 'Test comment'
        ]);
    
    $response->assertStatus(201);
});

it('prevents unauthorized user from creating comment', function () {
    $user3 = User::factory()->create();
    
    $response = $this->actingAs($user3)
        ->postJson("/api/tasks/{$this->task->getKey()}/comments", [
            'comment' => 'Test comment'
        ]);
    
    $response->assertStatus(403);
});

it('allows comment creator to update comment', function () {
    $comment = $this->task->comments()->create([
        'comment' => 'Original comment',
        'user_id' => $this->user1->getKey(),
    ]);

    $response = $this->actingAs($this->user1)
        ->putJson("/api/comments/{$comment->getKey()}", [
            'comment' => 'Updated comment'
        ]);
    
    $response->assertStatus(200);
});

it('prevents other user from updating comment', function () {
    $comment = $this->task->comments()->create([
        'comment' => 'Original comment',
        'user_id' => $this->user1->getKey(),
    ]);

    $response = $this->actingAs($this->user2)
        ->putJson("/api/comments/{$comment->getKey()}", [
            'comment' => 'Updated comment'
        ]);
    
    $response->assertStatus(403);
});

it('allows comment creator to delete comment', function () {
    $comment = $this->task->comments()->create([
        'comment' => 'Test comment',
        'user_id' => $this->user1->getKey(),
    ]);

    $response = $this->actingAs($this->user1)
        ->deleteJson("/api/comments/{$comment->getKey()}");
    
    $response->assertStatus(200);
});

it('prevents other user from deleting comment', function () {
    $comment = $this->task->comments()->create([
        'comment' => 'Test comment',
        'user_id' => $this->user1->getKey(),
    ]);

    $response = $this->actingAs($this->user2)
        ->deleteJson("/api/comments/{$comment->getKey()}");
    
    $response->assertStatus(403);
});