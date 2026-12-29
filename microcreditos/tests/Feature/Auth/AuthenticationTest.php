<?php

use App\Mail\OneTimeCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;

test('users can authenticate with Google without a login code', function () {
    $googleUser = Mockery::mock(SocialiteUser::class);
    $googleUser->shouldReceive('getEmail')->once()->andReturn('google@example.com');
    $googleUser->shouldReceive('getName')->once()->andReturn('Google User');
    $googleUser->shouldReceive('getId')->once()->andReturn('google-user-id');

    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('stateless')->once()->andReturnSelf();
    $provider->shouldReceive('user')->once()->andReturn($googleUser);
    Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

    $response = $this->get('/auth/google/callback');

    $response->assertRedirect(route('dashboard.index', absolute: false));
    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', [
        'email' => 'google@example.com',
        'google_id' => 'google-user-id',
        'login_code_hash' => null,
        'login_code_expires_at' => null,
    ]);
});

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate using the login screen', function () {
    config(['mail.default' => 'array']);
    Mail::fake();
    $user = User::factory()->create();
    $rememberToken = $user->remember_token;

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
        'remember' => '1',
    ]);

    $response->assertRedirect(route('login.challenge', absolute: false));
    $this->assertGuest();
    $this->assertDatabaseMissing('users', [
        'id' => $user->id,
        'login_code_hash' => null,
    ]);

    Mail::assertSent(OneTimeCodeMail::class, fn ($mail) => $mail->purpose === 'login');
    $code = Mail::sent(OneTimeCodeMail::class)->first()->code;
    expect($user->fresh()->login_code_hash)->not->toBe($code);

    $this->get(route('login.challenge', absolute: false))->assertOk();
    $response = $this->post(route('login.challenge.verify', absolute: false), ['code' => $code]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard.index', absolute: false));
    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'remember_token' => $rememberToken,
        'login_code_hash' => null,
        'login_code_expires_at' => null,
    ]);
});

test('users can not authenticate with invalid password', function () {
    config(['mail.default' => 'array']);
    Mail::fake();
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
    Mail::assertNothingSent();
});

test('a login code cannot be used after it expires', function () {
    config(['mail.default' => 'array']);
    Mail::fake();
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('login.challenge', absolute: false));

    $user->forceFill(['login_code_expires_at' => now()->subSecond()])->save();
    $code = Mail::sent(OneTimeCodeMail::class)->first()->code;

    $this->post(route('login.challenge.verify', absolute: false), ['code' => $code])
        ->assertSessionHasErrors('code');

    $this->assertGuest();
});

test('login challenge limits invalid code attempts', function () {
    config(['mail.default' => 'array']);
    Mail::fake();
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('login.challenge', absolute: false));

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('login.challenge.verify', absolute: false), ['code' => '000000'])
            ->assertSessionHasErrors('code');
    }

    $this->post(route('login.challenge.verify', absolute: false), ['code' => '000000'])
        ->assertStatus(429);

    $this->assertGuest();
});

test('a login challenge can resend a fresh code', function () {
    config(['mail.default' => 'array']);
    Mail::fake();
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('login.challenge', absolute: false));

    $this->post(route('login.challenge.resend', absolute: false))
        ->assertSessionHas('status');
    $codes = Mail::sent(OneTimeCodeMail::class);
    expect($codes)->toHaveCount(2);
    $secondCode = $codes->last()->code;

    $this->post(route('login.challenge.verify', absolute: false), ['code' => $secondCode])
        ->assertRedirect(route('dashboard.index', absolute: false));
    $this->assertAuthenticatedAs($user);
});

test('login refuses to expose one-time codes through the log mailer', function () {
    config(['mail.default' => 'log']);
    Mail::fake();
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect($user->fresh()->login_code_hash)->toBeNull();
    Mail::assertNothingSent();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});
