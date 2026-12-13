<link rel="stylesheet" href="{{ asset('css/app-ui.css') }}">
<div class="verify-container">
    <div class="verify-card">
        <p class="verify-brand">Microcrédito</p>
        <h2>Verificação da conta</h2>
        <p class="verify-description">Introduza o código enviado para confirmar o seu endereço de email.</p>

        @if (session('status'))
            <div class="verification-code">
                <p style="margin: 0; font-size: 14px;">{{ session('status') }}</p>
            </div>
        @endif

        <form method="POST" action="{{ route('verification.verify') }}">
            @csrf
            <div class="form-group">
                <label for="code">Insira o código de verificação:</label>
                <input type="text" name="code" id="code" required maxlength="6" autocomplete="off">
                @error('code')
                    <span class="error-message">{{ $message }}</span>
                @enderror
            </div>

            <button type="submit">Confirmar Código</button>
        </form>
    </div>
</div>

<style>
    .verify-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 100vh;
        background-color: #f3f5f7;
        color: #26313d;
        font-family: "Segoe UI", "Helvetica Neue", Arial, sans-serif;
    }
    .verify-card {
        width: 100%;
        max-width: 400px;
        padding: 32px;
        background-color: #ffffff;
        border: 1px solid #dfe4e9;
        border-radius: 10px;
        box-shadow: 0 8px 24px rgba(31, 41, 55, 0.07);
    }
    .verify-card h2 {
        font-size: 24px;
        font-weight: bold;
        text-align: center;
        color: #26313d;
        margin-bottom: 24px;
        margin-top: 0;
    }
    .verify-brand {
        margin: 0 0 24px;
        color: #315a7d;
        font-size: 14px;
        font-weight: 600;
        text-align: center;
    }
    .verify-description {
        margin: -12px 0 24px;
        color: #697586;
        font-size: 14px;
        line-height: 1.5;
        text-align: center;
    }
    .verification-code {
        margin-bottom: 20px;
        padding: 15px;
        border: 1px solid #dfe4e9;
        border-radius: 6px;
        background: #f7f8f9;
        text-align: center;
    }
    .form-group {
        margin-bottom: 24px;
    }
    .form-group label {
        display: block;
        font-size: 14px;
        font-weight: 500;
        color: #374151;
        margin-bottom: 8px;
    }
    .form-group input {
        width: 100%;
        padding: 10px 16px;
        border: 1px solid #d1d5db;
        border-radius: 6px;
        outline: none;
        font-size: 18px;
        text-align: center;
        letter-spacing: 0.2em;
        box-sizing: border-box;
    }
    .form-group input:focus {
        border-color: #6685a0;
        box-shadow: 0 0 0 3px rgba(49, 90, 125, 0.12);
    }
    .error-message {
        font-size: 14px;
        color: #dc2626;
        margin-top: 4px;
        display: block;
    }
    button[type="submit"] {
        width: 100%;
        padding: 10px 16px;
        background-color: #315a7d;
        color: #ffffff;
        font-weight: 600;
        border: none;
        border-radius: 6px;
        cursor: pointer;
    }
    button[type="submit"]:hover {
        background-color: #264968;
    }
</style>
