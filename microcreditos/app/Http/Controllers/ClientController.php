<?php

namespace App\Http\Controllers;

use App\Exceptions\ImageProcessingUnavailableException;
use App\Models\Client;
use App\Services\ClientDocumentStorage;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ClientController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('Clientes.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, ClientDocumentStorage $documentStorage)
    {
        // 1. Validação dos dados com verificação de duplicados e mensagens amigáveis
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'bi_number' => ['required', 'string', 'max:255', 'unique:clients,bi_number'],
            'cell_number' => ['required', 'string', 'max:20', 'unique:clients,cell_number'],
            'cell_number2' => ['nullable', 'string', 'max:20', 'unique:clients,cell_number2'],
            'residence' => 'required|string',
            'guarantee' => 'nullable|string',
            'bi_document' => $this->documentRules(),
            'whatsapp_reminder_consent' => 'nullable|boolean',
        ], [
            // Mensagens personalizadas para o utilizador
            'bi_number.unique' => 'Este número de BI já está registado no sistema.',
            'bi_number.required' => 'O número de BI é obrigatório.',
            'cell_number.unique' => 'Este número de telefone principal já pertence a outro cliente.',
            'cell_number.required' => 'O número de telefone principal é obrigatório.',
        ]);

        $storedDocument = $this->storeDocument($request->file('bi_document'), $documentStorage);
        if ($storedDocument) {
            $validatedData['bi_document'] = $storedDocument;
        }

        // 3. Injeta o ID do utilizador logado
        $validatedData['user_id'] = Auth::id();
        $validatedData['whatsapp_reminder_consent'] = $request->boolean('whatsapp_reminder_consent');
        $validatedData['whatsapp_reminder_consent_at'] = $validatedData['whatsapp_reminder_consent'] ? now() : null;

        // 4. Cria o cliente
        try {
            Client::create($validatedData);
        } catch (\Throwable $exception) {
            $documentStorage->delete($storedDocument);

            throw $exception;
        }

        return redirect()->route('dashboard.index')->with('success', 'Cliente e documento registados com sucesso!');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        // Vai buscar o cliente pelo ID e traz também todo o histórico de empréstimos dele
        $cliente = Client::with([
            'loans' => fn ($query) => $query
                ->select(['id', 'client_id', 'principal', 'total_amount', 'balance', 'due_date', 'created_at', 'status'])
                ->with('transactions:id,loan_id,amount,created_at'),
        ])->findOrFail($id);

        return view('Clientes.show', ['cliente' => $cliente]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $cliente = Client::findOrFail($id);

        return view('Clientes.edit', ['cliente' => $cliente]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id, ClientDocumentStorage $documentStorage)
    {
        // 1. Validação dos dados de edição
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'bi_number' => ['required', 'string', 'max:255', Rule::unique('clients', 'bi_number')->ignore($id)],
            'cell_number' => ['required', 'string', 'max:20', Rule::unique('clients', 'cell_number')->ignore($id)],
            'cell_number2' => ['nullable', 'string', 'max:20', Rule::unique('clients', 'cell_number2')->ignore($id)],
            'residence' => 'required|string',
            'guarantee' => 'nullable|string',
            'bi_document' => $this->documentRules(),
            'whatsapp_reminder_consent' => 'nullable|boolean',
        ]);

        $cliente = Client::findOrFail($id);
        $consentimentoAtivo = $request->boolean('whatsapp_reminder_consent');
        $validatedData['whatsapp_reminder_consent'] = $consentimentoAtivo;
        $validatedData['whatsapp_reminder_consent_at'] = $consentimentoAtivo
            ? ($cliente->whatsapp_reminder_consent_at ?? now())
            : null;

        $oldDocument = $cliente->bi_document;
        $storedDocument = $this->storeDocument($request->file('bi_document'), $documentStorage);
        if ($storedDocument) {
            $validatedData['bi_document'] = $storedDocument;
        }

        // 3. Atualiza os dados do cliente
        try {
            $cliente->update($validatedData);
        } catch (\Throwable $exception) {
            $documentStorage->delete($storedDocument);

            throw $exception;
        }

        if ($storedDocument) {
            $documentStorage->delete($oldDocument);
        }

        return redirect()->route('dashboard.index')->with('success', 'Os dados do cliente foram atualizados!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id, ClientDocumentStorage $documentStorage)
    {
        $cliente = Client::findOrFail($id);

        // Apaga todos os empréstimos associados a este cliente
        $cliente->loans()->delete();

        // Apaga o cliente
        $cliente->delete();
        $documentStorage->delete($cliente->bi_document);

        return redirect()->route('dashboard.index')->with('success', 'Cliente excluído com sucesso.');
    }

    /**
     * Gera a página otimizada para impressão.
     */
    public function print(string $id)
    {
        $cliente = Client::with([
            'loans:id,client_id,principal,total_amount,balance,due_date,status,created_at',
        ])->findOrFail($id);

        return view('Clientes.print', ['cliente' => $cliente]);
    }

    public function document(string $id, ClientDocumentStorage $documentStorage): BinaryFileResponse
    {
        $cliente = Client::findOrFail($id);
        $path = $documentStorage->resolvePath($cliente->bi_document);

        abort_unless($path, 404);

        $mimeType = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg', 'png', 'webp' => mime_content_type($path) ?: 'application/octet-stream',
            default => 'application/octet-stream',
        };

        abort_unless(in_array($mimeType, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true), 404);

        return response()->file($path, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function documentRules(): array
    {
        return [
            'nullable',
            'file',
            'mimes:jpg,jpeg,png,webp,pdf',
            'max:5120',
            function (string $attribute, mixed $file, \Closure $fail): void {
                if ($file instanceof UploadedFile
                    && strtolower($file->getClientOriginalExtension()) === 'pdf'
                    && $file->getSize() > 3 * 1024 * 1024) {
                    $fail('Os ficheiros PDF não podem exceder 3 MB.');
                }
            },
        ];
    }

    private function storeDocument(?UploadedFile $file, ClientDocumentStorage $documentStorage): ?string
    {
        if (! $file) {
            return null;
        }

        try {
            return $documentStorage->store($file);
        } catch (ImageProcessingUnavailableException $exception) {
            throw ValidationException::withMessages(['bi_document' => $exception->getMessage()]);
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['bi_document' => $exception->getMessage()]);
        }
    }
}
