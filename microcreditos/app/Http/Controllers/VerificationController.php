<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class VerificationController extends Controller
{
    public function notice()
    {
        return view('auth.verify');
    }

    public function verify(Request $request)
    {
        $request->validate([
            'code' => 'required|numeric|digits:6',
        ]);

        $userId = session('verify_user_id');
        if (! $userId) {
            return redirect()->route('login')->withErrors(['code' => 'Sessão expirada. Faça login novamente.']);
        }

        $user = User::findOrFail($userId);

        $attemptKey = 'email-verification:'.$user->id.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($attemptKey, 5)) {
            abort(429, 'Demasiadas tentativas. Aguarde 10 minutos antes de tentar novamente.');
        }

        if (
            ! $user->verification_code
            || ! $user->code_expires_at
            || now()->greaterThan($user->code_expires_at)
            || (
                ! Hash::check((string) $request->string('code'), $user->verification_code)
                && ! hash_equals((string) $user->verification_code, (string) $request->input('code'))
            )
        ) {
            RateLimiter::hit($attemptKey, 600);

            return back()->withErrors(['code' => 'Código inválido ou expirado.']);
        }

        RateLimiter::clear($attemptKey);
        $user->email_verified_at = now();
        $user->verification_code = null;
        $user->code_expires_at = null;
        $user->save();

        session()->forget('verify_user_id');
        Auth::login($user, false);
        $request->session()->regenerate();

        return redirect()->route('dashboard.index')->with('success', 'Conta verificada com sucesso!');
    }
}
