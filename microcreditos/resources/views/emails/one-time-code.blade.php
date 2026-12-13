<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Código de segurança</title>
</head>
<body style="margin:0;background:#f3f5f7;color:#26313d;font-family:Arial,sans-serif;padding:32px 16px">
    <main style="max-width:480px;margin:0 auto;background:#fff;border:1px solid #dfe4e9;border-radius:10px;padding:32px">
        <h1 style="margin:0 0 16px;font-size:21px">Microcrédito</h1>
        <p style="line-height:1.6">
            {{ $purpose === 'login' ? 'Use este código para concluir o seu início de sessão.' : 'Use este código para confirmar o seu endereço de email.' }}
        </p>
        <p style="margin:24px 0;text-align:center;font-size:32px;font-weight:bold;letter-spacing:8px">{{ $code }}</p>
        <p style="color:#697586;line-height:1.6">O código expira em 10 minutos. Se não pediu este código, ignore esta mensagem.</p>
    </main>
</body>
</html>
