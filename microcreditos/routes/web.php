<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\PagamentoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\WhatsAppController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Facades\Socialite;

// Carrega as rotas de autenticação padrão do Breeze (login, password reset, etc.)
require __DIR__.'/auth.php';

// ==========================================
// ROTAS PÚBLICAS DE VERIFICAÇÃO DE EMAIL (OTP)
// ==========================================
Route::get('/verificar-email', [VerificationController::class, 'notice'])->name('verification.notice');
Route::post('/verificar-email', [VerificationController::class, 'verify'])->name('verification.verify');

// ==========================================
// ROTAS PROTEGIDAS (Apenas para utilizadores autenticados e verificados)
// ==========================================
Route::middleware(['auth', 'verified'])->group(function () {

    // 1. Painel Principal / Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard.index');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 2. Gestão de Clientes
    Route::get('/clientes/criar', [ClientController::class, 'create'])->name('clientes.create');
    Route::post('/clientes', [ClientController::class, 'store'])->name('clientes.store');
    Route::get('/clientes/{id}', [ClientController::class, 'show'])->name('clientes.show');
    Route::get('/clientes/{id}/editar', [ClientController::class, 'edit'])->name('clientes.edit');
    Route::get('/clientes/{id}/documento', [ClientController::class, 'document'])->name('clientes.documento');
    Route::put('/clientes/{id}', [ClientController::class, 'update'])->name('clientes.update');
    Route::delete('/clientes/{id}', [ClientController::class, 'destroy'])->name('clientes.destroy');
    Route::get('/clientes/{id}/imprimir', [ClientController::class, 'print'])->name('clientes.print');

    // 3. Gestão de Empréstimos
    Route::get('/emprestimos/criar', [LoanController::class, 'create'])->name('emprestimos.create');
    Route::post('/emprestimos', [LoanController::class, 'store'])->name('emprestimos.store');
    Route::get('/emprestimos/{id}/editar', [LoanController::class, 'edit'])->name('emprestimos.edit');
    Route::put('/emprestimos/{id}', [LoanController::class, 'update'])->name('emprestimos.update');
    Route::delete('/emprestimos/{emprestimo}', [LoanController::class, 'destroy'])->name('emprestimos.destroy');

    // 4. Registo de Pagamentos (A usar o PagamentoController consolidado)
    Route::post('/pagamentos', [PagamentoController::class, 'store'])->name('pagamentos.store');

    // 5. Relatórios
    Route::get('/relatorio-geral', [ReportController::class, 'geral'])->name('relatorio.geral');
    Route::get('/relatorio-geral/pdf', [ReportController::class, 'pdf'])->name('relatorio.pdf');
    Route::get('/relatorio-geral/csv', [ReportController::class, 'csv'])->name('relatorio.csv');
    Route::get('/historico-pagamentos', [ReportController::class, 'history'])->name('pagamentos.history');
    Route::get('/pagamentos/{transaction}/recibo', [ReportController::class, 'receipt'])->name('pagamentos.receipt');
    Route::post('/whatsapp/enviar', [WhatsAppController::class, 'send'])->name('whatsapp.send');

    // 6. Perfil do Utilizador
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
Route::middleware('auth')->group(function () {
    Route::post('/email/verification-notification', function (Request $request) {
        return back();
    })->name('verification.send');
});

Route::get('/auth/google', function () {
    return Socialite::driver('google')->redirect();
})->name('google.login');
Route::get('/auth/google/callback', function (Request $request) {
    // @pest-ignore-next-line
    $googleUser = Socialite::driver('google')->stateless()->user();

    $user = User::updateOrCreate([
        'email' => $googleUser->getEmail(),
    ], [
        'name' => $googleUser->getName(),
        'google_id' => $googleUser->getId(),
        'password' => bcrypt(str()->random(24)),
        'email_verified_at' => now(),
    ]);

    Auth::login($user);
    $request->session()->forget('pending_login_user_id');
    $request->session()->regenerate();

    return redirect()->intended(route('dashboard.index', absolute: false));
});
