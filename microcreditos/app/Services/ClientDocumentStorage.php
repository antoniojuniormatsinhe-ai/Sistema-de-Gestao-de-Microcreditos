<?php

namespace App\Services;

use App\Models\Client;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ClientDocumentStorage
{
    public function __construct(private readonly DocumentImageOptimizer $imageOptimizer) {}

    public function store(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $path = 'clients/documents/'.Str::uuid().($extension === 'pdf' ? '.pdf' : '.jpg');

        if ($extension === 'pdf') {
            $contents = file_get_contents($file->getRealPath());
        } else {
            $contents = $this->imageOptimizer->compress($file);
        }

        if ($contents === false || ! Storage::disk('local')->put($path, $contents)) {
            throw new \RuntimeException('Não foi possível guardar o documento no armazenamento privado.');
        }

        return $path;
    }

    public function resolvePath(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (preg_match('#^clients/documents/[^/\\\\]+\\.(?:jpg|pdf)$#i', $path)
            && Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->path($path);
        }

        $legacyPath = $this->legacyPath($path);

        return $legacyPath && is_file($legacyPath) ? $legacyPath : null;
    }

    public function delete(?string $path): void
    {
        if (! $path) {
            return;
        }

        if (preg_match('#^clients/documents/[^/\\\\]+\\.(?:jpg|pdf)$#i', $path)) {
            $disk = Storage::disk('local');

            if ($disk->exists($path) && ! $disk->delete($path)) {
                throw new \RuntimeException('Não foi possível apagar o documento privado substituído.');
            }

            return;
        }

        $legacyPath = $this->legacyPath($path);

        if ($legacyPath && is_file($legacyPath) && ! unlink($legacyPath)) {
            throw new \RuntimeException('Não foi possível apagar o documento substituído.');
        }
    }

    public function migrateLegacy(Client $client): bool
    {
        $legacyPath = $this->legacyPath($client->bi_document);

        if (! $legacyPath || ! is_file($legacyPath)) {
            return false;
        }

        $storedPath = $this->store(new UploadedFile($legacyPath, basename($legacyPath), null, null, true));

        try {
            DB::transaction(fn () => $client->update(['bi_document' => $storedPath]));
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($storedPath);

            throw $exception;
        }

        if (! unlink($legacyPath)) {
            throw new \RuntimeException("O documento do cliente {$client->id} foi copiado, mas o ficheiro antigo não pôde ser apagado.");
        }

        return true;
    }

    private function legacyPath(?string $path): ?string
    {
        if (! $path || ! preg_match('#^clients/[^/\\\\]+\\.(?:jpg|jpeg|png|webp|pdf)$#i', $path)) {
            return null;
        }

        $root = realpath(base_path('../clients'));

        if (! $root) {
            return null;
        }

        $resolved = realpath($root.DIRECTORY_SEPARATOR.basename($path));

        return $resolved && str_starts_with($resolved, $root.DIRECTORY_SEPARATOR) ? $resolved : null;
    }
}
