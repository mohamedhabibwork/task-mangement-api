<?php

use App\Models\User;

it('allows user to register', function () {
    $userData = [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ];

    $response = $this->postJson('/api/register', $userData);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'status',
            'message',
            'data' => [
                'user' => [
                    'id',
                    'name',
                    'email',
                ],
                'token',
            ],
        ])
        ->assertJson([
            'status' => 'Success',
            'message' => 'User registered successfully',
            'data' => [
                'user' => [
                    'name' => 'John Doe',
                    'email' => 'john@example.com',
                ],
            ],
        ]);

    $this->assertDatabaseHas('users', [
        'name' => 'John Doe',
        'email' => 'john@example.com',
    ]);
});

it('prevents user from registering with invalid data', function () {
    $userData = [
        'name' => '',
        'email' => 'invalid-email',
        'password' => 'short',
        'password_confirmation' => 'different',
    ];

    $response = $this->postJson('/api/register', $userData);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'email', 'password']);
});

it('prevents user from registering with existing email', function () {
    User::factory()->create(['email' => 'john@example.com']);

    $userData = [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ];

    $response = $this->postJson('/api/register', $userData);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

it('allows user to login', function () {
    $user = User::factory()->create([
        'email' => 'john@example.com',
        'password' => bcrypt('password123'),
    ]);

    $loginData = [
        'email' => 'john@example.com',
        'password' => 'password123',
    ];

    $response = $this->postJson('/api/login', $loginData);

    $response->assertStatus(200)
        ->assertJsonStructure([
            'status',
            'message',
            'data' => [
                'user' => [
                    'id',
                    'name',
                    'email',
                ],
                'token',
            ],
        ])
        ->assertJson([
            'status' => 'Success',
            'message' => 'User logged in successfully',
            'data' => [
                'user' => [
                    'email' => 'john@example.com',
                ],
            ],
        ]);
});

it('prevents user from logging in with invalid credentials', function () {
    $user = User::factory()->create([
        'email' => 'john@example.com',
        'password' => bcrypt('password123'),
    ]);

    $loginData = [
        'email' => 'john@example.com',
        'password' => 'wrongpassword',
    ];

    $response = $this->postJson('/api/login', $loginData);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

it('prevents user from logging in with missing data', function () {
    $response = $this->postJson('/api/login', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email', 'password']);
});

it('allows user to logout', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => 'Bearer ' . $token,
    ])->postJson('/api/logout');

    $response->assertStatus(200)
        ->assertJson([
            'status' => 'Success',
            'message' => 'User logged out successfully',
        ]);
});

it('allows user to get profile', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test-token')->plainTextToken;

    $response = $this->withHeaders([
        'Authorization' => 'Bearer ' . $token,
    ])->getJson('/api/user');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'status',
            'message',
            'data' => [
                'user' => [
                    'id',
                    'name',
                    'email',
                ],
            ],
        ])
        ->assertJson([
            'status' => 'Success',
            'message' => 'User retrieved successfully',
            'data' => [
                'user' => [
                    'id' => $user->getKey(),
                    'name' => $user->name,
                    'email' => $user->email,
                ],
            ],
        ]);
});

it('prevents unauthenticated user from accessing protected routes', function () {
    $response = $this->getJson('/api/user');

    $response->assertStatus(401);
});

it('prevents unauthenticated user from logging out', function () {
    $response = $this->postJson('/api/logout');

    $response->assertStatus(401);
});