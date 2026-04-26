<?php

// Jelszó-visszaállítás tesztek: link küldés, e-mail enumeráció elleni védelem, token validálás
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

it('emails a reset link to existing users and succeeds', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'lib@example.com']);

    $this->postJson('/api/forgot-password', ['email' => 'lib@example.com'])
        ->assertOk();

    Notification::assertSentTo($user, ResetPasswordNotification::class);
});

it('returns a generic 200 for unknown emails (no enumeration)', function () {
    Notification::fake();

    $this->postJson('/api/forgot-password', ['email' => 'ghost@example.com'])
        ->assertOk();

    Notification::assertNothingSent();
});

it('resets the password with a valid token', function () {
    $user = User::factory()->create([
        'email' => 'lib@example.com',
        'password' => Hash::make('regi-jelszo'),
    ]);

    $token = Password::broker()->createToken($user);

    $this->postJson('/api/reset-password', [
        'token' => $token,
        'email' => 'lib@example.com',
        'password' => 'uj-jelszo-123',
        'password_confirmation' => 'uj-jelszo-123',
    ])->assertOk();

    $user->refresh();
    expect(Hash::check('uj-jelszo-123', $user->password))->toBeTrue();
});

it('rejects reset with an invalid token', function () {
    User::factory()->create(['email' => 'lib@example.com']);

    $this->postJson('/api/reset-password', [
        'token' => 'bogus-token',
        'email' => 'lib@example.com',
        'password' => 'uj-jelszo-123',
        'password_confirmation' => 'uj-jelszo-123',
    ])->assertUnprocessable()
      ->assertJsonValidationErrors('email');
});
