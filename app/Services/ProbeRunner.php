<?php

namespace App\Services;

use Illuminate\Support\Facades\File;

class ProbeRunner
{
    public function __construct(private Binary $binary) {}

    /**
     * @param  array<string, mixed>  $document
     * @param  array<string, mixed>  $scene
     * @return array{ok: bool, error: ?string, frames: list<array<string, mixed>>}
     */
    public function run(array $document, array $scene): array
    {
        $dir = storage_path('app/private/probes');
        File::ensureDirectoryExists($dir);
        $docPath = $dir.DIRECTORY_SEPARATOR.'doc-'.uniqid().'.json';
        $outPath = $dir.DIRECTORY_SEPARATOR.'out-'.uniqid().'.json';
        file_put_contents($docPath, json_encode($document, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        try {
            $this->binary->run([
                config('stickreel.node'),
                base_path('renderer/probe.mjs'),
                '--document', $docPath,
                '--scene', $scene['id'],
                '--out', $outPath,
                '--runtime', resource_path('js/runtime/componentApi.js'),
            ], 180);
        } catch (\RuntimeException $exception) {
            @unlink($docPath);

            return ['ok' => false, 'error' => $exception->getMessage(), 'frames' => []];
        }

        $payload = json_decode((string) file_get_contents($outPath), true);
        @unlink($docPath);
        @unlink($outPath);
        if (! is_array($payload)) {
            return ['ok' => false, 'error' => 'Probe returned nothing.', 'frames' => []];
        }

        return [
            'ok' => (bool) ($payload['ok'] ?? false),
            'error' => $payload['error'] ?? null,
            'frames' => $payload['frames'] ?? [],
        ];
    }
}
