<?php

namespace App\Services;

use App\Exceptions\ImageProcessingUnavailableException;
use Illuminate\Http\UploadedFile;
use Intervention\Image\ImageManager;

class DocumentImageOptimizer
{
    public function compress(UploadedFile $file): string
    {
        if (! extension_loaded('gd')) {
            throw new ImageProcessingUnavailableException(
                'A extensão GD do PHP precisa estar ativa para comprimir imagens de documentos.'
            );
        }

        try {
            $image = ImageManager::gd()
                ->read($file->getRealPath())
                ->orient()
                ->scaleDown(width: 1600, height: 1600)
                ->blendTransparency('#ffffff');

            return (string) $image->toJpeg(quality: 78);
        } catch (\Throwable $exception) {
            throw new \InvalidArgumentException('A imagem não pôde ser processada. Envie um JPEG, PNG ou WebP válido.', previous: $exception);
        }
    }
}
