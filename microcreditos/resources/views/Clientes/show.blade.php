<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil do Cliente - {{ $cliente->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/app-ui.css') }}">
</head>

<body class="app-ui bg-gray-100 font-sans min-h-screen py-10">

    <div class="max-w-5xl mx-auto px-4">

        <!-- Botão Voltar e Ações Rápidas -->
        <div class="mb-6 flex justify-between items-center">
            <a href="{{ route('dashboard.index') }}"
                class="text-blue-600 hover:text-blue-800 font-medium flex items-center gap-1">
                <span>&larr;</span> Voltar ao Painel
            </a>

            @php
                $telefone = preg_replace('/[^0-9]/', '', $cliente->cell_number);
                $saldoTotalCents = $cliente->loans->sum(fn ($loan) => $loan->getCurrentBalanceCents());
                $mensagem = urlencode(
                    "Olá {$cliente->name}, este é um lembrete do sistema de MicroCrédito. O seu saldo pendente atual é de " .
                        \App\Models\Loan::formatCents($saldoTotalCents, ',', ' ') .
                        ' MT. Por favor, regularize o pagamento.',
                );
            @endphp

            <a href="https://wa.me/258{{ $telefone }}?text={{ $mensagem }}" target="_blank"
                class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg text-sm font-semibold shadow-sm transition-colors">
                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                    <path
                        d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z" />
                </svg>
                Cobrar por WhatsApp
            </a>
        </div>

        @if ($errors->has('whatsapp'))
            <div class="mb-6 bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-lg text-sm">
                {{ $errors->first('whatsapp') }}
            </div>
        @endif

        <form action="{{ route('whatsapp.send') }}" method="POST"
            class="report-card mb-6 bg-white border border-gray-200 rounded-lg shadow-sm p-5">
            @csrf
            <input type="hidden" name="client_id" value="{{ $cliente->id }}">
            <div class="flex flex-col lg:flex-row gap-3">
                <textarea name="message" rows="2" required maxlength="1500"
                    class="flex-1 border-gray-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500"
                    placeholder="Mensagem de cobrança para o cliente">{{ "Olá {$cliente->name}, o seu saldo pendente é de " . \App\Models\Loan::formatCents($saldoTotalCents, ',', ' ') . " MT." }}</textarea>
                <button type="submit"
                    class="self-start lg:self-auto bg-emerald-700 hover:bg-emerald-800 text-white px-5 py-2.5 rounded-lg text-sm font-semibold">
                    Enviar pela API
                </button>
            </div>
        </form>

        <div class="report-card bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-8">
            <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">Dados do cliente</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div><span class="text-gray-500 block">Nome Completo</span><span
                        class="font-semibold text-gray-900">{{ $cliente->name }}</span></div>
                <div><span class="text-gray-500 block">Número do BI</span><span
                        class="font-semibold text-gray-900">{{ $cliente->bi_number }}</span></div>
                <div><span class="text-gray-500 block">Telemóvel Principal</span><span
                        class="font-semibold text-gray-900">{{ $cliente->cell_number }}</span></div>
                <div><span class="text-gray-500 block">Segundo Telemóvel</span><span
                        class="font-semibold text-gray-900">{{ $cliente->cell_number2 ?: 'Não registado' }}</span></div>
                <div>
                        <span class="text-gray-500 block">Lembretes por WhatsApp</span>
                        <span class="font-semibold {{ $cliente->whatsapp_reminder_consent ? 'text-emerald-700' : 'text-slate-500' }}">
                            {{ $cliente->whatsapp_reminder_consent ? 'Autorizados' : 'Não autorizados' }}
                        </span>
                </div>
                <div class="md:col-span-2"><span class="text-gray-500 block">Residência</span><span
                        class="font-semibold text-gray-900">{{ $cliente->residence }}</span></div>
                <div class="md:col-span-2">
                    <span class="text-gray-500 block">Garantia / Colateral</span>
                    <span
                        class="font-semibold text-gray-900">{{ $cliente->guarantee ?: 'Nenhuma garantia registada.' }}</span>
                </div>

                @if ($cliente->bi_document)
                    <div class="md:col-span-2 mt-4 pt-4 border-t border-gray-100">
                        <span class="text-gray-500 block mb-2 font-medium">Cópia do BI / Documento Anexado</span>

                        @php
                            $extensao = pathinfo($cliente->bi_document, PATHINFO_EXTENSION);
                        @endphp

                        @if (in_array(strtolower($extensao), ['jpg', 'jpeg', 'png', 'webp']))

                            <div onclick="abrirModal('{{ route('clientes.documento', $cliente->id) }}')"
                                class="cursor-pointer inline-block group">
                                <img src="{{ route('clientes.documento', $cliente->id) }}" alt="Cópia do BI"
                                    class="w-32 h-32 object-cover rounded-lg shadow-sm border group-hover:opacity-90 transition-opacity">
                            </div>
                            <p class="text-xs text-gray-400 mt-1">Clique na imagem para ampliar no ecrã.</p>
                        @else
                            <a href="{{ route('clientes.documento', $cliente->id) }}" target="_blank"
                                class="inline-flex items-center gap-2 text-blue-600 hover:text-blue-800 font-medium text-sm bg-blue-50 px-3 py-2 rounded-lg border border-blue-100">
                                Ver documento PDF
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        @if (session('success'))
            <div id="alert-box"
                class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-lg shadow-sm flex items-center justify-between">
                <span class="font-medium text-sm">{{ session('success') }}</span>
                <button onclick="this.parentElement.remove()"
                    class="text-emerald-500 font-bold text-lg">&times;</button>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg shadow-sm">
                <ul class="list-disc pl-5 text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif


        <div class="report-card bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-8">
            <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">Empréstimos do cliente</h2>

            @if ($cliente->loans->isEmpty())
                <p class="text-gray-500 text-sm">Este cliente ainda não tem histórico de empréstimos.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead>
                            <tr>
                                <th class="text-left py-2 font-medium text-gray-500">Criado em</th>
                                <th class="text-left py-2 font-medium text-gray-500">Valor Inicial</th>
                                <th class="text-left py-2 font-medium text-gray-500">Total a Pagar</th>
                                <th class="text-left py-2 font-medium text-gray-500">Saldo Atual (Dívida)</th>
                                <th class="text-right py-2 font-medium text-gray-500">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($cliente->loans as $loan)
                                <tr>
                                    <td class="py-3 text-gray-900 font-medium">
                                        {{ \Carbon\Carbon::parse($loan->created_at)->format('d/m/Y') }}</td>
                                    <td class="py-3 text-gray-500">{{ number_format($loan->principal, 2, ',', ' ') }}
                                        MT</td>
                                    <td class="py-3 text-gray-500">
                                        {{ number_format($loan->total_amount, 2, ',', ' ') }} MT</td>
                                    <td
                                        class="py-3 font-bold {{ $loan->balance > 0 ? 'text-red-600' : 'text-emerald-600' }}">
                                        {{ number_format($loan->balance, 2, ',', ' ') }} MT
                                    </td>

                                    <td class="py-3 text-right">
                                        <div class="flex justify-end items-center gap-3">

                                            <!-- Botão de Editar Empréstimo -->
                                            <a href="{{ route('emprestimos.edit', $loan->id) }}"
                                                class="text-amber-500 hover:text-amber-700 bg-amber-50 hover:bg-amber-100 p-1.5 rounded-md transition-colors border border-amber-100 hover:border-amber-300"
                                                title="Editar Contrato">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                                                    </path>
                                                </svg>
                                            </a>


                                            <form action="{{ route('emprestimos.destroy', $loan->id) }}" method="POST"
                                                class="inline"
                                                onsubmit="return confirm('ATENÇÃO: Tem a certeza que deseja apagar este empréstimo? Todos os pagamentos associados a ele também desaparecerão.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="text-rose-500 hover:text-rose-700 bg-rose-50 hover:bg-rose-100 p-1.5 rounded-md transition-colors border border-rose-100 hover:border-rose-300"
                                                    title="Apagar Empréstimo">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                        </path>
                                                    </svg>
                                                </button>
                                            </form>

                                            @if ($loan->balance > 0)
                                                <form action="{{ route('pagamentos.store') }}" method="POST"
                                                    class="flex items-center gap-2"
                                                    onsubmit="return confirm('Confirmar o registo do pagamento de ' + this.elements.amount_paid.value + ' MT?')">
                                                    @csrf
                                                    <input type="hidden" name="loan_id" value="{{ $loan->id }}">

                                                    <div class="relative rounded-md shadow-sm w-28">
                                                        <input type="number" step="0.01" name="amount_paid"
                                                            placeholder="Valor" max="{{ $loan->balance }}" required
                                                            class="w-full pl-3 pr-8 py-1.5 text-sm border-gray-300 rounded-md border focus:ring-emerald-500 focus:border-emerald-500 bg-white">
                                                        <div
                                                            class="absolute inset-y-0 right-0 pr-2 flex items-center pointer-events-none">
                                                            <span class="text-gray-400 text-xs font-semibold">MT</span>
                                                        </div>
                                                    </div>
                                                    <button type="submit"
                                                        class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-md text-sm font-medium shadow-sm transition-colors">
                                                        Pagar
                                                    </button>
                                                </form>
                                            @else
                                                <span
                                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold border border-emerald-200">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="3" d="M5 13l4 4L19 7"></path>
                                                    </svg>
                                                    Pago
                                                </span>
                                            @endif

                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">Histórico de pagamentos</h2>

            @php
                $transacoes = $cliente->loans->flatMap->transactions->sortByDesc('created_at');
            @endphp

            @if ($transacoes->isEmpty())
                <p class="text-gray-500 text-sm">Ainda não foi registado nenhum pagamento para este cliente.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead>
                            <tr class="bg-gray-50">
                                <th class="px-4 py-2 text-left font-medium text-gray-500">Data e Hora</th>
                                <th class="px-4 py-2 text-left font-medium text-gray-500">Empréstimo Ref.</th>
                                <th class="px-4 py-2 text-right font-medium text-gray-500">Valor Entregue</th>
                                <th class="px-4 py-2 text-right font-medium text-gray-500">Recibo</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($transacoes as $tx)
                                <tr>
                                    <td class="px-4 py-3 text-gray-900">
                                        {{ \Carbon\Carbon::parse($tx->created_at)->format('d/m/Y H:i') }}</td>
                                    <td class="px-4 py-3 text-gray-500">#{{ $tx->loan_id }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-emerald-600">+
                                        {{ number_format($tx->amount, 2, ',', ' ') }} MT</td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('pagamentos.receipt', $tx->id) }}"
                                            class="inline-flex rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-200">
                                            Recibo PDF
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

    </div>

    <!-- MODAL DE PREVISUALIZAÇÃO DE IMAGEM (LIGHTBOX) -->
    <div id="imageModal"
        class="fixed inset-0 bg-black/80 z-50 hidden flex items-center justify-center p-4 cursor-pointer"
        onclick="fecharModal()">
        <div class="relative max-w-3xl w-full flex justify-center" onclick="event.stopPropagation()">
            <img id="modalImage" src=""
                class="max-h-[85vh] rounded-lg shadow-2xl object-contain border-2 border-white/20">
            <button onclick="fecharModal()"
                class="absolute -top-10 right-0 text-white bg-black/60 hover:bg-red-600 rounded-full w-8 h-8 flex items-center justify-center font-bold text-lg transition-colors">&times;</button>
        </div>
    </div>

    <!-- SCRIPT DO MODAL -->
    <script>
        function abrirModal(url) {
            document.getElementById('modalImage').src = url;
            document.getElementById('imageModal').classList.remove('hidden');
        }

        function fecharModal() {
            document.getElementById('imageModal').classList.add('hidden');
        }

        // Auto-desvanecer alertas após 6 segundos
        setTimeout(() => {
            const alertBox = document.getElementById('alert-box');
            if (alertBox) {
                alertBox.style.transition = 'opacity 0.5s ease';
                alertBox.style.opacity = '0';
                setTimeout(() => alertBox.remove(), 500);
            }
        }, 6000);
    </script>

</body>

</html>
