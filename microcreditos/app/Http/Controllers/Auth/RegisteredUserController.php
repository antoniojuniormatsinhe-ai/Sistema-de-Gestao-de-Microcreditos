<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OneTimeCodeDelivery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request, OneTimeCodeDelivery $delivery)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::where('email', $request->email)->first();

        if ($user && $user->email_verified_at) {
            throw ValidationException::withMessages([
                'email' => __('The email has already been taken.'),
            ]);
        }

        $code = (string) random_int(100000, 999999);

        if ($user) {
            $user->update([
                'name' => $request->name,
                'password' => Hash::make($request->password),
                'verification_code' => Hash::make($code),
                'code_expires_at' => now()->addMinutes(10),
            ]);
        } else {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'verification_code' => Hash::make($code),
                'code_expires_at' => now()->addMinutes(10),
            ]);
        }

        try {
            $delivery->send($user, $code, 'verification');
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'email' => 'Não foi possível enviar o código de verificação. Verifique a configuração do serviço de email e tente novamente.',
            ]);
        }

        session(['verify_user_id' => $user->id]);

        return redirect()->route('verification.notice');
    }
}
