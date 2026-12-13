<?php

use App\Mail\OneTimeCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    config(['mail.default' => 'array']);
    Mail::fake();

    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertGuest();
    $response->assertRedirect(route('verification.notice', absolute: false));
    $response->assertSessionMissing('verification_code');
    Mail::assertSent(OneTimeCodeMail::class, fn ($mail) => $mail->purpose === 'verification');

    $user = User::query()->where('email', 'test@example.com')->firstOrFail();
    $code = Mail::sent(OneTimeCodeMail::class)->first()->code;
    expect(Hash::check($code, $user->verification_code))->toBeTrue();

    $this->post(route('verification.verify'), ['code' => $code])
        ->assertRedirect(route('dashboard.index', absolute: false));
    $this->assertAuthenticatedAs($user);
});
