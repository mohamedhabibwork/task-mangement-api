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

it('allows user to get notifications', function () {
    // Create a notification by assigning a task
    $assignee = User::factory()->create();
    $this->task->update(['assigned_to_id' => $assignee->getKey()]);

    $response = $this->actingAs($assignee)
        ->getJson('/api/notifications');

    $response->assertStatus(200)
        ->assertJson([
            'status' => 'Success',
            'message' => 'Notifications retrieved successfully',
        ]);
});

it('allows user to get unread notifications', function () {
    // Create a notification by assigning a task
    $assignee = User::factory()->create();
    $this->task->update(['assigned_to_id' => $assignee->getKey()]);

    $response = $this->actingAs($assignee)
        ->getJson('/api/notifications?unread=true');

    $response->assertStatus(200);
    
    $data = $response->json('data.data');
    expect($data)->not->toBeEmpty();
});

it('allows user to mark notification as read', function () {
    // Create a notification by assigning a task
    $assignee = User::factory()->create();
    $this->task->update(['assigned_to_id' => $assignee->getKey()]);

    $notification = $assignee->notifications()->first();

    $response = $this->actingAs($assignee)
        ->patchJson("/api/notifications/{$notification->getKey()}/read");

    $response->assertStatus(200)
        ->assertJson([
            'status' => 'Success',
            'message' => 'Notification marked as read',
        ]);

    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('allows user to mark all notifications as read', function () {
    // Create notifications by assigning tasks
    $assignee = User::factory()->create();
    $this->task->update(['assigned_to_id' => $assignee->getKey()]);

    Task::factory()->create([
        'created_by_id' => $this->user->getKey(),
        'assigned_to_id' => $assignee->getKey(),
    ]);

    $response = $this->actingAs($assignee)
        ->patchJson('/api/notifications/mark-all-read');

    $response->assertStatus(200)
        ->assertJson([
            'status' => 'Success',
            'message' => 'All notifications marked as read',
        ]);

    expect($assignee->unreadNotifications()->count())->toBe(0);
});

it('allows user to delete notification', function () {
    // Create a notification by assigning a task
    $assignee = User::factory()->create();
    $this->task->update(['assigned_to_id' => $assignee->getKey()]);

    $notification = $assignee->notifications()->first();

    $response = $this->actingAs($assignee)
        ->deleteJson("/api/notifications/{$notification->getKey()}");

    $response->assertStatus(200)
        ->assertJson([
            'status' => 'Success',
            'message' => 'Notification deleted',
        ]);

    $this->assertDatabaseMissing('notifications', ['id' => $notification->getKey()]);
});

it('allows user to get unread count', function () {
    // Create a notification by assigning a task
    $assignee = User::factory()->create();
    $this->task->update(['assigned_to_id' => $assignee->getKey()]);

    $response = $this->actingAs($assignee)
        ->getJson('/api/notifications/unread-count');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'status',
            'message',
            'data' => [
                'unread_count',
            ],
        ])
        ->assertJson([
            'status' => 'Success',
            'message' => 'Unread count retrieved successfully',
        ]);

    expect($response->json('data.unread_count'))->toBeGreaterThan(0);
});

it('prevents user from accessing other users notifications', function () {
    $otherUser = User::factory()->create();
    $assignee = User::factory()->create();
    
    // Create notification for assignee
    $this->task->update(['assigned_to_id' => $assignee->getKey()]);
    $notification = $assignee->notifications()->first();

    // Try to access notification as other user
    $response = $this->actingAs($otherUser)
        ->patchJson("/api/notifications/{$notification->getKey()}/read");

    // This is actually correct - notification doesn't exist for other user
    $response->assertStatus(404);
});

it('creates notifications for task assignment', function () {
    $assignee = User::factory()->create();

    $this->actingAs($this->user)
        ->patchJson("/api/tasks/{$this->task->getKey()}/assign", [
            'assigned_to_id' => $assignee->getKey(),
        ]);

    $this->assertDatabaseHas('notifications', [
        'notifiable_type' => User::class,
        'notifiable_id' => $assignee->getKey(),
    ]);
});

it('creates notifications for comments', function () {
    $assignee = User::factory()->create();
    $this->task->update(['assigned_to_id' => $assignee->getKey()]);

    $this->actingAs($assignee)
        ->postJson("/api/tasks/{$this->task->getKey()}/comments", [
            'comment' => 'Test comment',
        ]);

    // Should create notification for task creator
    $this->assertDatabaseHas('notifications', [
        'notifiable_type' => User::class,
        'notifiable_id' => $this->user->getKey(),
    ]);
});

it('creates notifications for status changes', function () {
    $assignee = User::factory()->create();
    $this->task->update(['assigned_to_id' => $assignee->getKey()]);

    $this->actingAs($this->user)
        ->putJson("/api/tasks/{$this->task->getKey()}", [
            'status' => 'completed',
        ]);

    // Should create notification for assignee
    $this->assertDatabaseHas('notifications', [
        'notifiable_type' => User::class,
        'notifiable_id' => $assignee->getKey(),
    ]);
});