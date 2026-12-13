<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class LoginCodeService
{
    public function __construct(private readonly OneTimeCodeDelivery $delivery) {}

    public function start(Request $request, User $user): void
    {
        $key = $this->sendRateLimitKey($user, $request);

        if (RateLimiter::tooManyAttempts($key, 3)) {
            abort(429, 'Foram enviados demasiados códigos. Aguarde alguns minutos e tente novamente.');
        }

        RateLimiter::hit($key, 600);

        $code = (string) random_int(100000, 999999);

        $user->forceFill([
            'login_code_hash' => Hash::make($code),
            'login_code_expires_at' => now()->addMinutes(10),
        ])->save();

        $request->session()->regenerate();
        $request->session()->put('pending_login_user_id', $user->id);

        try {
            $this->delivery->send($user, $code, 'login');
        } catch (TransportExceptionInterface $exception) {
            $user->forceFill([
                'login_code_hash' => null,
                'login_code_expires_at' => null,
            ])->save();
            $request->session()->forget('pending_login_user_id');

            throw $exception;
        }
    }

    public function sendRateLimitKey(User $user, Request $request): string
    {
        return 'login-code-send:'.$user->id.'|'.$request->ip();
    }
}
