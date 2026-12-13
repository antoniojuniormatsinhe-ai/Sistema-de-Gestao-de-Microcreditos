<?php

namespace App\Services;

use App\Mail\OneTimeCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

class OneTimeCodeDelivery
{
    public function send(User $user, string $code, string $purpose): void
    {
        if (config('services.resend.key')) {
            $mailer = Mail::mailer('resend');
        } else {
            if (config('mail.default') === 'log') {
                throw new TransportException(
                    'Configure um transporte de email real; o transporte log exporia códigos de acesso nos logs.'
                );
            }

            $mailer = Mail::mailer();
        }

        $mailer->to($user->email)->send(new OneTimeCodeMail($code, $purpose));
    }
}
