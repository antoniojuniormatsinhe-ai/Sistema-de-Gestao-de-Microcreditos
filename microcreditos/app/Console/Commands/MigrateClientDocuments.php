<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Services\ClientDocumentStorage;
use Illuminate\Console\Command;

class MigrateClientDocuments extends Command
{
    protected $signature = 'clients:migrate-documents';

    protected $description = 'Move legacy client documents to private storage and optimize images';

    public function handle(ClientDocumentStorage $documentStorage): int
    {
        $migrated = 0;
        $missing = 0;

        Client::withoutGlobalScopes()
            ->whereNotNull('bi_document')
            ->where('bi_document', 'like', 'clients/%')
            ->where('bi_document', 'not like', 'clients/documents/%')
            ->chunkById(100, function ($clients) use ($documentStorage, &$migrated, &$missing): void {
                foreach ($clients as $client) {
                    if ($documentStorage->migrateLegacy($client)) {
                        $migrated++;
                    } else {
                        $missing++;
                        $this->warn("Documento legado não encontrado para o cliente {$client->id}; o registo foi preservado.");
                    }
                }
            });

        $this->info("Documentos migrados: {$migrated}.");

        return $missing > 0 ? self::FAILURE : self::SUCCESS;
    }
}
