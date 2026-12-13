<x-guest-layout>
    <div class="mb-6 text-center">
        <h1 class="text-xl font-semibold text-slate-900">Confirme o seu acesso</h1>
        <p class="mt-2 text-sm text-slate-600">
            Enviámos um código de seis dígitos para <strong>{{ $email }}</strong>. O código expira em 10 minutos.
        </p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.challenge.verify') }}" class="space-y-4">
        @csrf

        <div>
            <label for="code" class="block text-sm font-medium text-slate-700">Código de acesso</label>
            <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}"
                maxlength="6" required autofocus autocomplete="one-time-code"
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-center text-lg tracking-[0.4em] focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
            @error('code')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit"
            class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
            Confirmar e entrar
        </button>
    </form>

    <div class="mt-5 flex items-center justify-between text-sm">
        <form method="POST" action="{{ route('login.challenge.resend') }}">
            @csrf
            <button type="submit" class="font-medium text-blue-600 hover:text-blue-500">
                Reenviar código
            </button>
        </form>

        <form method="POST" action="{{ route('login.challenge.cancel') }}">
            @csrf
            <button type="submit" class="text-slate-600 underline hover:text-slate-900">
                Cancelar
            </button>
        </form>
    </div>
</x-guest-layout>
