<?php

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;

test('email verification screen can be rendered', function () {
    $response = $this->get('/verificar-email');

    $response->assertStatus(200);
});

test('email can be verified', function () {
    $user = User::factory()->unverified()->create([
        'verification_code' => Hash::make('123456'),
        'code_expires_at' => Carbon::now()->addMinutes(10),
    ]);

    $response = $this->withSession(['verify_user_id' => $user->id])
        ->post('/verificar-email', ['code' => '123456']);

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard.index', absolute: false));
});

test('email is not verified with invalid hash', function () {
    $user = User::factory()->unverified()->create([
        'verification_code' => Hash::make('123456'),
        'code_expires_at' => Carbon::now()->addMinutes(10),
    ]);

    $this->withSession(['verify_user_id' => $user->id])
        ->post('/verificar-email', ['code' => '654321']);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});
