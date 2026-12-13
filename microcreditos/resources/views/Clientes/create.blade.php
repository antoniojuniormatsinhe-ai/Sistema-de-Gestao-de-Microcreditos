@extends('layouts.app')

@section('title', 'Novo Cliente - Gestão Microcrédito')

@section('content')
<main class="form-page max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10">


    <div class="form-card bg-white p-8 rounded-xl shadow-sm border border-slate-200 w-full">

        <div class="mb-8 border-b border-slate-100 pb-5">
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Registar Cliente</h1>
            <p class="text-sm text-slate-500 mt-1">Preencha os dados para adicionar um novo cliente ao sistema.</p>
        </div>
        @if(session('success'))
            <div class="alert-dismissible mb-6 bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-lg shadow-sm flex items-center justify-between">
                <span class="font-medium text-sm">{{ session('success') }}</span>
                <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800 font-bold text-lg">&times;</button>
            </div>
        @endif
        @if($errors->any())
            <div class="mb-6 bg-rose-50 border border-rose-200 text-rose-700 p-4 rounded-lg text-sm shadow-sm">
                <div class="flex items-center gap-2 mb-2 font-semibold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <ul class="list-disc pl-7 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('clientes.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <!-- Nome -->
            <div>
                <label for="name" class="block text-sm font-semibold text-slate-700 mb-1">Nome Completo</label>
                <input type="text" name="name" id="name" value="{{ old('name') }}" placeholder="Ex: Ataídes Rodrigues" required
                    class="w-full border border-slate-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all bg-slate-50 focus:bg-white shadow-sm">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- Número do BI -->
                <div>
                    <label for="bi_number" class="block text-sm font-semibold text-slate-700 mb-1">Número do BI</label>
                    <input type="text" name="bi_number" id="bi_number" value="{{ old('bi_number') }}" placeholder="Ex: 123456789M" required
                        class="w-full border border-slate-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all bg-slate-50 focus:bg-white shadow-sm">
                </div>

                <!-- Celular -->
                <div>
                    <label for="cell_number" class="block text-sm font-semibold text-slate-700 mb-1">Número de Celular</label>
                    <input type="text" name="cell_number" id="cell_number" value="{{ old('cell_number') }}" placeholder="Ex: 84 123 4567" required
                        class="w-full border border-slate-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all bg-slate-50 focus:bg-white shadow-sm">
                        @error('cell_number')
                        <span class="text-sm text-rose-600 mt-1">{{ $message }}</span>

                        @enderror
                </div>

                <div class="md:col-span-2">
                    <label for="cell_number2" class="block text-sm font-semibold text-slate-700 mb-1">Segundo Número de Celular <span class="font-normal text-slate-400">(Opcional)</span></label>
                    <input type="text" name="cell_number2" id="cell_number2" value="{{ old('cell_number2') }}" placeholder="Ex: 84 123 4567"
                        class="w-full border border-slate-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all bg-slate-50 focus:bg-white shadow-sm">
                </div>
            </div>

            <!-- Residência -->
            <div>
                <label for="residence" class="block text-sm font-semibold text-slate-700 mb-1">Residência</label>
                <input type="text" name="residence" id="residence" value="{{ old('residence') }}" placeholder="Ex: Bairro Central..." required
                    class="w-full border border-slate-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all bg-slate-50 focus:bg-white shadow-sm">
            </div>

            <!-- Campo para Cópia do BI / Capturar Foto -->
            <div class="p-5 bg-slate-50 rounded-xl border border-slate-200 shadow-sm">
                <label for="bi_document" class="block text-sm font-semibold text-slate-700 mb-2">Cópia do BI / Documento <span class="font-normal text-slate-400">(Opcional)</span></label>
                <input type="file" name="bi_document" id="bi_document" accept=".jpg,.jpeg,.png,.webp,.pdf"
                    class="w-full text-sm text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-100 file:text-blue-700 hover:file:bg-blue-200 border border-slate-300 rounded-lg cursor-pointer bg-white transition-colors">

                @error('bi_document')
                    <span class="text-sm text-rose-600 mt-1">{{ $message }}</span>
                @enderror
                <p class="text-xs text-slate-500 mt-2 flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    Tire uma foto direta com a câmara, escolha uma imagem da galeria ou um PDF.
                </p>
                <p class="mt-1 text-xs text-slate-500">Imagens até 5 MB são redimensionadas para no máximo 1600 px e guardadas em JPEG optimizado. PDFs até 3 MB.</p>
            </div>

            <div>
                <label for="guarantee" class="block text-sm font-semibold text-slate-700 mb-1">Garantia / Colateral <span class="font-normal text-slate-400">(Opcional)</span></label>
                <textarea name="guarantee" id="guarantee" rows="3" placeholder="Ex: televisão, sofá, celular...."
                    class="w-full border border-slate-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all bg-slate-50 focus:bg-white resize-none shadow-sm">{{ old('guarantee') }}</textarea>
            </div>

            <label class="flex items-start gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4">
                <input type="checkbox" name="whatsapp_reminder_consent" value="1"
                    @checked(old('whatsapp_reminder_consent'))
                    class="mt-1 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span>
                    <span class="block text-sm font-semibold text-slate-700">O cliente autorizou lembretes por WhatsApp</span>
                    <span class="block text-xs text-slate-500 mt-1">Só serão enviados lembretes automáticos a clientes que deram consentimento.</span>
                </span>
            </label>

            <div class="flex justify-end gap-3 pt-6 mt-2 border-t border-slate-100">
                <a href="{{ route('dashboard.index') }}" class="px-5 py-2.5 bg-white border border-slate-300 rounded-lg text-slate-700 hover:bg-slate-50 font-semibold transition-colors shadow-sm">
                    Cancelar
                </a>
                <button type="submit" class="px-5 py-2.5 bg-blue-600 rounded-lg text-white font-semibold hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-all shadow-sm">
                    Guardar Cliente
                </button>
            </div>

        </form>
    </div>

</main>
@endsection

