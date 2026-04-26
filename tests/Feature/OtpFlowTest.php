<?php

// OTP folyamat tesztek: regisztráció, helyes/rossz/lejárt kód, írást igénylő végpontok blokkolása
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

it('registers a user as unverified and sends an OTP notification', function () {
    Notification::fake();

    $this->postJson('/api/register', [
        'username' => 'ujember',
        'email' => 'uj@example.com',
        'password' => 'jelszo1234',
        'password_confirmation' => 'jelszo1234',
    ])->assertCreated();

    $user = User::where('email', 'uj@example.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->email_verified_at)->toBeNull()
        ->and(OtpCode::where('user_id', $user->id)->whereNull('consumed_at')->count())->toBe(1);
});

it('verifies the user with a correct OTP', function () {
    $user = User::factory()->create(['email_verified_at' => null]);
    $code = '654321';
    OtpCode::create([
        'user_id'    => $user->id,
        'code_hash'  => Hash::make($code),
        'sent_at'    => now(),
        'expires_at' => now()->addMinutes(10),
    ]);

    $this->actingAs($user)
        ->postJson('/api/auth/verify-otp', ['code' => $code])
        ->assertOk();

    expect($user->fresh()->email_verified_at)->not->toBeNull();
});

it('rejects a wrong OTP code', function () {
    $user = User::factory()->create(['email_verified_at' => null]);
    OtpCode::create([
        'user_id'    => $user->id,
        'code_hash'  => Hash::make('111111'),
        'sent_at'    => now(),
        'expires_at' => now()->addMinutes(10),
    ]);

    $this->actingAs($user)
        ->postJson('/api/auth/verify-otp', ['code' => '222222'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('code');

    expect($user->fresh()->email_verified_at)->toBeNull();
});

it('rejects an expired OTP code', function () {
    $user = User::factory()->create(['email_verified_at' => null]);
    OtpCode::create([
        'user_id'    => $user->id,
        'code_hash'  => Hash::make('111111'),
        'sent_at'    => now()->subMinutes(30),
        'expires_at' => now()->subMinutes(20),
    ]);

    $this->actingAs($user)
        ->postJson('/api/auth/verify-otp', ['code' => '111111'])
        ->assertUnprocessable();
});

it('blocks unverified users from write endpoints with 403 VERIFICATION_REQUIRED', function () {
    $user = User::factory()->create(['email_verified_at' => null]);

    $res = $this->actingAs($user)
        ->postJson('/api/recipes', [
            'title' => 'Nem kerülhet be',
            'description' => 'leírás',
            'steps' => 'lépések',
            'prep_time' => 10,
            'difficulty' => 'Könnyű',
        ]);

    $res->assertForbidden();
    expect($res->json('code'))->toBe('VERIFICATION_REQUIRED');
});

it('allows verified users through the same endpoint', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);

    $this->actingAs($user)
        ->postJson('/api/recipes', [
            'title' => 'Bekerül',
            'description' => 'leírás',
            'steps' => 'lépések',
            'prep_time' => 10,
            'difficulty' => 'Könnyű',
        ])->assertSuccessful();
});

it('allows unverified users to favorite recipes (browse-only scope)', function () {
    $owner = User::factory()->create();
    $recipe = \App\Models\Recipe::factory()->for($owner)->create();
    $unverified = User::factory()->create(['email_verified_at' => null]);

    $this->actingAs($unverified)
        ->postJson("/api/favorites/{$recipe->id}/toggle")
        ->assertOk();
});
