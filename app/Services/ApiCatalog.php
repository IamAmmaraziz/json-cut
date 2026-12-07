<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;

class ApiCatalog
{
    /**
     * @return array{functions: list<string>, palettes: list<string>, props: list<string>, poses: list<string>, animal_poses: list<string>, catalog: list<array<string, string>>, library_version: string}
     */
    public function load(): array
    {
        $runtime = resource_path('js/runtime/componentApi.js');
        $stamp = md5_file($runtime);
        $cache = storage_path('framework/cache/stickreel-api-'.$stamp.'.json');
        if (is_file($cache)) {
            $decoded = json_decode((string) file_get_contents($cache), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        $script = base_path('renderer/dump-api.mjs');
        $result = Process::timeout(60)->run([
            config('stickreel.node'),
            $script,
        ]);

        if (! $result->successful()) {
            throw new \RuntimeException("Component API catalog could not be read.\n".$result->errorOutput().$result->output());
        }

        $decoded = json_decode($result->output(), true);
        if (! is_array($decoded) || empty($decoded['library_version'])) {
            throw new \RuntimeException('Component API catalog returned an unreadable payload.');
        }

        if (! is_dir(dirname($cache))) {
            mkdir(dirname($cache), 0777, true);
        }
        file_put_contents($cache, json_encode($decoded));

        return $decoded;
    }
}
