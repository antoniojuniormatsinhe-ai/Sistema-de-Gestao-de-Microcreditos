<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoginCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class LoginChallengeController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        return view('auth.login-challenge', ['email' => $user->email]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login')->withErrors([
                'code' => 'O pedido de acesso expirou. Inicie sessão novamente.',
            ]);
        }

        $attemptKey = $this->attemptRateLimitKey($user, $request);

        if (RateLimiter::tooManyAttempts($attemptKey, 5)) {
            abort(429, 'Demasiadas tentativas. Aguarde 10 minutos antes de tentar novamente.');
        }

        if (
            ! $user->login_code_hash
            || ! $user->login_code_expires_at
            || now()->greaterThan($user->login_code_expires_at)
        ) {
            return back()->withErrors([
                'code' => 'O código expirou. Solicite um novo código.',
            ]);
        }

        if (! Hash::check((string) $request->string('code'), $user->login_code_hash)) {
            RateLimiter::hit($attemptKey, 600);

            return back()->withErrors([
                'code' => 'O código introduzido está incorreto.',
            ]);
        }

        RateLimiter::clear($attemptKey);
        $user->forceFill([
            'login_code_hash' => null,
            'login_code_expires_at' => null,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $request->session()->forget('pending_login_user_id');
        Auth::login($user, false);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard.index', absolute: false));
    }

    public function resend(Request $request, LoginCodeService $loginCodeService): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        $resendKey = 'login-code-resend:'.$user->id.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($resendKey, 1)) {
            return back()->withErrors([
                'code' => 'Aguarde antes de solicitar outro código.',
            ]);
        }

        RateLimiter::hit($resendKey, 60);

        try {
            $loginCodeService->start($request, $user);
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'code' => 'Não foi possível enviar o código. Verifique a configuração do serviço de email e tente novamente.',
            ]);
        }

        return back()->with('status', 'Enviámos um novo código para o seu email.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user) {
            $user->forceFill([
                'login_code_hash' => null,
                'login_code_expires_at' => null,
            ])->save();
        }

        $request->session()->forget('pending_login_user_id');

        return redirect()->route('login');
    }

    private function pendingUser(Request $request): ?User
    {
        $userId = $request->session()->get('pending_login_user_id');

        return $userId ? User::query()->find($userId) : null;
    }

    private function attemptRateLimitKey(User $user, Request $request): string
    {
        return 'login-code-attempt:'.$user->id.'|'.$request->ip();
    }
}
