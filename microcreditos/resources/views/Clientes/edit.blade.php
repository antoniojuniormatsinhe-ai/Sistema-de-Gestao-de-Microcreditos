@extends('layouts.app')

@section('title', 'Editar Cliente - ' . $cliente->name)

@section('content')
<main class="form-page max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

    <div class="form-card bg-white p-8 rounded-xl shadow-sm border border-slate-200 w-full">

        <div class="mb-8 border-b border-slate-100 pb-5">
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Editar Cliente</h1>
            <p class="text-sm text-slate-500 mt-1">Altere os dados do cliente <span class="font-semibold text-slate-700">{{ $cliente->name }}</span>.</p>
        </div>

        @if($errors->any())
            <div class="mb-6 bg-rose-50 border border-rose-200 text-rose-700 p-4 rounded-lg text-sm shadow-sm">
                <div class="flex items-center gap-2 mb-2 font-semibold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    Por favor, corrija os seguintes erros:
                </div>
                <ul class="list-disc pl-7 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('clientes.update', $cliente->id) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-sm font-semibold text-slate-700 mb-1">Nome Completo</label>
                <input type="text" name="name" id="name" value="{{ old('name', $cliente->name) }}" required
                    class="w-full border border-slate-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all bg-slate-50 focus:bg-white shadow-sm">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="bi_number" class="block text-sm font-semibold text-slate-700 mb-1">Número do BI</label>
                    <input type="text" name="bi_number" id="bi_number" value="{{ old('bi_number', $cliente->bi_number) }}" required
                        class="w-full border border-slate-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all bg-slate-50 focus:bg-white shadow-sm">
                        @error('bi_number')
                        <span class="text-sm text-rose-600 mt-1">{{ $message }}</span>
                        @enderror
                </div>

                <div>
                    <label for="cell_number" class="block text-sm font-semibold text-slate-700 mb-1">Celular Principal</label>
                    <input type="text" name="cell_number" id="cell_number" value="{{ old('cell_number', $cliente->cell_number) }}" required
                        class="w-full border border-slate-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all bg-slate-50 focus:bg-white shadow-sm">
                         @error('cell_number')
                        <span class="text-sm text-rose-600 mt-1">{{ $message }}</span>
                        @enderror
                </div>

                <div class="md:col-span-2">
                    <label for="cell_number2" class="block text-sm font-semibold text-slate-700 mb-1">Segundo Celular <span class="font-normal text-slate-400">(Opcional)</span></label>
                    <input type="text" name="cell_number2" id="cell_number2" value="{{ old('cell_number2', $cliente->cell_number2) }}"
                        class="w-full border border-slate-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all bg-slate-50 focus:bg-white shadow-sm">
                </div>
            </div>

            <div>
                <label for="residence" class="block text-sm font-semibold text-slate-700 mb-1">Residência</label>
                <input type="text" name="residence" id="residence" value="{{ old('residence', $cliente->residence) }}" required
                    class="w-full border border-slate-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all bg-slate-50 focus:bg-white shadow-sm">
            </div>

            <div class="p-5 bg-slate-50 rounded-xl border border-slate-200 shadow-sm">
                <label class="block text-sm font-semibold text-slate-700 mb-3">Cópia do BI / Documento</label>

                @if($cliente->bi_document)
                    <div class="mb-4 p-3 bg-white border border-slate-200 rounded-lg inline-block w-full">
                        <span class="text-xs text-slate-500 font-medium block mb-2">Documento atual registado:</span>

                        @php
                            $extensao = pathinfo($cliente->bi_document, PATHINFO_EXTENSION);
                        @endphp

                        @if(in_array(strtolower($extensao), ['jpg', 'jpeg', 'png', 'webp']))
                            <div class="flex items-start gap-4">
                                <div onclick="abrirModal('{{ route('clientes.documento', $cliente->id) }}')" class="cursor-pointer group relative">
                                    <img src="{{ route('clientes.documento', $cliente->id) }}" alt="BI Atual" class="w-24 h-24 object-cover rounded-md border border-slate-300 shadow-sm transition-all group-hover:brightness-90">
                                    <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                        <svg class="w-6 h-6 text-white drop-shadow-md" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"></path></svg>
                                    </div>
                                </div>
                                <span class="text-[11px] text-slate-400 mt-1 max-w-[150px]">Clique na imagem para ampliar no ecrã.</span>
                            </div>
                        @else
                            <a href="{{ route('clientes.documento', $cliente->id) }}" target="_blank" class="inline-flex items-center gap-2 text-blue-600 hover:text-blue-800 font-semibold text-sm bg-blue-50 hover:bg-blue-100 px-4 py-2.5 rounded-lg border border-blue-200 shadow-sm transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                Abrir Documento PDF
                            </a>
                        @endif
                    </div>
                @endif

                <label for="bi_document" class="block text-xs font-semibold text-slate-600 mb-1">Atualizar Documento <span class="font-normal text-slate-400">(Opcional)</span></label>
                <input type="file" name="bi_document" id="bi_document" accept=".jpg,.jpeg,.png,.webp,.pdf"
                    class="w-full text-sm text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-100 file:text-blue-700 hover:file:bg-blue-200 border border-slate-300 rounded-lg cursor-pointer bg-white transition-colors">
                <p class="text-xs text-slate-400 mt-2 flex items-center gap-1">
                    <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    Se enviar um novo ficheiro, este substituirá permanentemente o atual.
                </p>
                <p class="mt-1 text-xs text-slate-500">Imagens até 5 MB são redimensionadas para no máximo 1600 px e guardadas em JPEG optimizado. PDFs até 3 MB.</p>
                @error('bi_document')
                    <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="guarantee" class="block text-sm font-semibold text-slate-700 mb-1">Garantia / Colateral</label>
                <textarea name="guarantee" id="guarantee" rows="3"
                    class="w-full border border-slate-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all bg-slate-50 focus:bg-white resize-none shadow-sm">{{ old('guarantee', $cliente->guarantee) }}</textarea>
            </div>

            <label class="flex items-start gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4">
                <input type="checkbox" name="whatsapp_reminder_consent" value="1"
                    @checked(old('whatsapp_reminder_consent', $cliente->whatsapp_reminder_consent))
                    class="mt-1 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span>
                    <span class="block text-sm font-semibold text-slate-700">O cliente autorizou lembretes por WhatsApp</span>
                    <span class="block text-xs text-slate-500 mt-1">Desmarque para suspender futuros lembretes automáticos.</span>
                </span>
            </label>

            <!-- Botões -->
            <div class="flex justify-end gap-3 pt-6 mt-2 border-t border-slate-100">
                <a href="{{ route('dashboard.index') }}" class="px-5 py-2.5 bg-white border border-slate-300 rounded-lg text-slate-700 hover:bg-slate-50 font-semibold transition-colors shadow-sm">
                    Cancelar
                </a>
                <button type="submit" class="px-5 py-2.5 bg-amber-500 hover:bg-amber-600 rounded-lg text-white font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 transition-all shadow-sm">
                    Atualizar Cliente
                </button>
            </div>
        </form>
    </div>

    <div id="imageModal" class="fixed inset-0 bg-slate-900/90 z-[100] hidden flex-col items-center justify-center p-4 cursor-pointer backdrop-blur-sm transition-opacity" onclick="fecharModal()">
        <div class="relative max-w-4xl w-full flex justify-center" onclick="event.stopPropagation()">
            <img id="modalImage" src="" class="max-h-[85vh] rounded-lg shadow-2xl object-contain border border-white/10">
            <button onclick="fecharModal()" class="absolute -top-12 right-0 text-white bg-slate-800 hover:bg-rose-600 rounded-full w-10 h-10 flex items-center justify-center font-bold text-xl transition-colors border border-white/20 shadow-lg">&times;</button>
        </div>
        <p class="text-white/60 text-sm mt-4">Clique fora da imagem ou no botão para fechar</p>
    </div>

    <script>
        function abrirModal(url) {
            document.getElementById('modalImage').src = url;
            document.getElementById('imageModal').classList.remove('hidden');
            document.getElementById('imageModal').classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
        function fecharModal() {
            document.getElementById('imageModal').classList.add('hidden');
            document.getElementById('imageModal').classList.remove('flex');
            document.body.style.overflow = 'auto';
        }
    </script>
</main>
@endsection
