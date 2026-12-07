<?php
// archivo src/Helpers/AssetHelper.php para la función url() que genera la URL de un recurso público con versión basada en la fecha de modificación del archivo.
declare(strict_types=1);

namespace SisInventario\Helpers;

final class AssetHelper
{
    private function __construct()
    {
    }

    public static function url(string $asset): string
    {
        $asset = ltrim(str_replace('\\', '/', $asset), '/');
        if ($asset === '' || str_contains($asset, '..')) {
            throw new \InvalidArgumentException('La ruta del recurso no es válida.');
        }

        $documentRoot = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '\\/');
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $scriptDirectory = str_replace('\\', '/', dirname($scriptName));
        $scriptDirectory = rtrim($scriptDirectory, '/.');
        $candidates = [];

        if ($scriptDirectory !== '') {
            $candidates[] = [
                'url' => $scriptDirectory . '/' . $asset,
                'file' => $documentRoot . $scriptDirectory . '/' . $asset,
            ];
        }

        $candidates[] = [
            'url' => '/' . $asset,
            'file' => $documentRoot . '/' . $asset,
        ];

        $candidates[] = [
            'url' => '/publics/' . $asset,
            'file' => $documentRoot . '/publics/' . $asset,
        ];

        $projectPublicDirectory = dirname(__DIR__, 2) . '/publics';
        foreach ($candidates as $candidate) {
            if (is_file($candidate['file'])) {
                return self::withVersion($candidate['url'], $candidate['file']);
            }
        }

        $projectAsset = $projectPublicDirectory . '/' . $asset;
        if (is_file($projectAsset)) {
            return self::withVersion('/publics/' . $asset, $projectAsset);
        }

        error_log('No se encontró el recurso público solicitado: ' . $asset);

        return '/publics/' . $asset;
    }

    private static function withVersion(string $url, string $file): string
    {
        $modifiedAt = filemtime($file);
        if ($modifiedAt === false) {
            return $url;
        }

        return $url . '?v=' . $modifiedAt;
    }
}
