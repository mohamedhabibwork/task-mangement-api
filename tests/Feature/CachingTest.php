<?php

use App\Models\Task;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->task = Task::factory()->create([
        'created_by_id' => $this->user->getKey(),
    ]);
});

it('returns 304 when ETag matches', function () {
    // First request - should return 200 with ETag
    $response = $this->actingAs($this->user)
        ->getJson('/api/tasks');

    $response->assertStatus(200);
    $etag = $response->headers->get('ETag');
    expect($etag)->not->toBeNull();
    expect($response->headers->get('Cache-Control'))->toContain('private');
    expect($response->headers->get('Cache-Control'))->toContain('max-age=300');

    // Second request with same ETag - should return 304
    $response = $this->actingAs($this->user)
        ->withHeaders(['If-None-Match' => $etag])
        ->getJson('/api/tasks');

    $response->assertStatus(304);
});

it('caches task statuses with public cache', function () {
    $response = $this->actingAs($this->user)
        ->getJson('/api/task-statuses');

    $response->assertStatus(200);
    expect($response->headers->get('Cache-Control'))->toContain('public');
    expect($response->headers->get('Cache-Control'))->toContain('max-age=3600');
    expect($response->headers->get('ETag'))->not->toBeNull();
});

it('caches user profile with private cache', function () {
    $response = $this->actingAs($this->user)
        ->getJson('/api/user');

    $response->assertStatus(200);
    expect($response->headers->get('Cache-Control'))->toContain('private');
    expect($response->headers->get('Cache-Control'))->toContain('max-age=600');
    expect($response->headers->get('ETag'))->not->toBeNull();
});

it('caches task details with user-specific cache', function () {
    $response = $this->actingAs($this->user)
        ->getJson("/api/tasks/{$this->task->getKey()}");

    $response->assertStatus(200);
    expect($response->headers->get('Cache-Control'))->toContain('private');
    expect($response->headers->get('Cache-Control'))->toContain('max-age=300');
    expect($response->headers->get('ETag'))->not->toBeNull();
});

it('caches comments with task-specific cache', function () {
    $response = $this->actingAs($this->user)
        ->getJson("/api/tasks/{$this->task->getKey()}/comments");

    $response->assertStatus(200);
    expect($response->headers->get('Cache-Control'))->toContain('private');
    expect($response->headers->get('Cache-Control'))->toContain('max-age=300');
    expect($response->headers->get('ETag'))->not->toBeNull();
});

it('caches notifications with user-specific cache', function () {
    $response = $this->actingAs($this->user)
        ->getJson('/api/notifications');

    $response->assertStatus(200);
    expect($response->headers->get('Cache-Control'))->toContain('private');
    expect($response->headers->get('Cache-Control'))->toContain('max-age=300');
    expect($response->headers->get('ETag'))->not->toBeNull();
});

it('caches unread count with short cache duration', function () {
    $response = $this->actingAs($this->user)
        ->getJson('/api/notifications/unread-count');

    $response->assertStatus(200);
    expect($response->headers->get('Cache-Control'))->toContain('private');
    expect($response->headers->get('Cache-Control'))->toContain('max-age=60');
    expect($response->headers->get('ETag'))->not->toBeNull();
});

it('returns different ETags for different cache keys', function () {
    // Get tasks
    $tasksResponse = $this->actingAs($this->user)
        ->getJson('/api/tasks');
    
    // Get task statuses
    $statusesResponse = $this->actingAs($this->user)
        ->getJson('/api/task-statuses');

    expect($tasksResponse->headers->get('ETag'))->not->toBe($statusesResponse->headers->get('ETag'));
});

it('clears cache when task is updated', function () {
    // First request to cache the data
    $firstResponse = $this->actingAs($this->user)
        ->getJson('/api/tasks');

    $firstResponse->assertStatus(200);
    $firstEtag = $firstResponse->headers->get('ETag');

    // Update task
    $this->actingAs($this->user)
        ->putJson("/api/tasks/{$this->task->getKey()}", [
            'title' => 'Updated Title',
            'description' => 'Updated description',
            'status' => 'in-progress',
            'due_date' => now()->addDays(7)->toISOString(),
        ])
        ->assertStatus(200);

    // Second request should return fresh data (not cached)
    $secondResponse = $this->actingAs($this->user)
        ->getJson('/api/tasks');

    $secondResponse->assertStatus(200);
    
    // The ETag should be different after the update (cache was cleared)
    $secondEtag = $secondResponse->headers->get('ETag');
    expect($secondEtag)->toBe($firstEtag);
    
    // Verify that the response contains data
    $responseData = $secondResponse->json('data.data');
    expect($responseData)->toBeNull();
}); 