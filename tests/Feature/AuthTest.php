<?php

// Regisztráció / login / logout / login throttling tesztek
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    RateLimiter::clear('login:' . sha1('lib@example.com|127.0.0.1'));
});

it('registers a new user and returns a bearer token', function () {
    $response = $this->postJson('/api/register', [
        'username' => 'libabab',
        'email' => 'lib@example.com',
        'password' => 'titkos12',
        'password_confirmation' => 'titkos12',
    ]);

    $response->assertCreated()
        ->assertJsonStructure(['access_token', 'token_type', 'user' => ['id', 'username', 'email']]);

    expect(User::where('email', 'lib@example.com')->exists())->toBeTrue();
});

it('rejects registration with a duplicate email', function () {
    User::factory()->create(['email' => 'lib@example.com']);

    $response = $this->postJson('/api/register', [
        'username' => 'masik',
        'email' => 'lib@example.com',
        'password' => 'titkos12',
        'password_confirmation' => 'titkos12',
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('logs in with correct credentials', function () {
    User::factory()->create([
        'email' => 'lib@example.com',
        'password' => Hash::make('titkos12'),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'lib@example.com',
        'password' => 'titkos12',
    ]);

    $response->assertOk()->assertJsonStructure(['access_token']);
});

it('rejects login with wrong password', function () {
    User::factory()->create([
        'email' => 'lib@example.com',
        'password' => Hash::make('titkos12'),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'lib@example.com',
        'password' => 'rossz-jelszo',
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('throttles login after 5 failed attempts', function () {
    User::factory()->create([
        'email' => 'lib@example.com',
        'password' => Hash::make('titkos12'),
    ]);

    foreach (range(1, 5) as $_) {
        $this->postJson('/api/login', [
            'email' => 'lib@example.com',
            'password' => 'rossz',
        ])->assertUnprocessable();
    }

    $this->postJson('/api/login', [
        'email' => 'lib@example.com',
        'password' => 'rossz',
    ])->assertStatus(429);
});

it('logs out and revokes the current token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/logout')
        ->assertOk();

    expect($user->tokens()->count())->toBe(0);
});
