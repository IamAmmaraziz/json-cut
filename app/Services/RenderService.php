<?php

namespace App\Services;

use App\Models\Project;
use App\Models\RenderReport;
use Illuminate\Support\Facades\File;

class RenderService
{
    public function __construct(
        private ApiCatalog $catalog,
        private Binary $binary,
        private AssemblyService $assembly,
    ) {}

    public function render(Project $project, string $profile): RenderReport
    {
        if (! in_array($profile, ['draft', 'final'], true)) {
            throw new \RuntimeException('Unknown render profile: '.$profile);
        }

        $version = $project->latestVersion();
        if (! $version) {
            throw new \RuntimeException('Nothing to render.');
        }
        if ($version->approved_at === null) {
            throw new \RuntimeException('Approve the storyboard before rendering.');
        }

        $document = $version->document;
        $library = $this->catalog->load()['library_version'];
        $cacheRoot = storage_path('app/private/render-cache');
        File::ensureDirectoryExists($cacheRoot);
        $sceneReport = [];
        $clips = [];

        $pending = [];
        foreach ($document['scenes'] as $scene) {
            $hash = hash('sha256', implode('|', [
                $library,
                (string) ($scene['code'] ?? ''),
                json_encode($document['characters']),
            ]));
            $clip = $cacheRoot.DIRECTORY_SEPARATOR.$hash.DIRECTORY_SEPARATOR.'clip.mp4';
            $cached = is_file($clip);
            $sceneReport[] = [
                'id' => $scene['id'],
                'hash' => $hash,
                'source' => $cached ? 'cache' : 'fresh',
                'status' => $scene['status'] ?? 'pending',
            ];
            $clips[$scene['id']] = $clip;
            if (! $cached) {
                $pending[] = ['id' => $scene['id'], 'hash' => $hash];
            }
        }

        if ($pending !== []) {
            $dir = storage_path('app/private/render-jobs');
            File::ensureDirectoryExists($dir);
            $docPath = $dir.DIRECTORY_SEPARATOR.'doc-'.$project->id.'-'.uniqid().'.json';
            $mapPath = $dir.DIRECTORY_SEPARATOR.'map-'.uniqid().'.json';
            file_put_contents($docPath, json_encode($document, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            file_put_contents($mapPath, json_encode($pending));
            try {
                $this->binary->run([
                    config('stickreel.node'),
                    base_path('renderer/render-film.mjs'),
                    '--document', $docPath,
                    '--map', $mapPath,
                    '--cache', $cacheRoot,
                    '--runtime', resource_path('js/runtime/componentApi.js'),
                    '--ffmpeg', config('stickreel.ffmpeg'),
                    '--fps', (string) config('stickreel.capture_fps'),
                ], 3600);
            } finally {
                @unlink($docPath);
                @unlink($mapPath);
            }
        }

        foreach ($clips as $id => $clip) {
            if (! is_file($clip)) {
                throw new \RuntimeException('Scene '.$id.' produced no clip. Rendering stopped.');
            }
        }

        $outputDir = storage_path('app/private/renders/'.$project->id);
        File::ensureDirectoryExists($outputDir);
        $output = $outputDir.DIRECTORY_SEPARATOR.'v'.$version->number.'-'.$profile.'.mp4';
        $assembly = $this->assembly->assemble($project, $document, $clips, $output, $profile);
        $assembly['scenes'] = $sceneReport;
        $assembly['library_version'] = $library;

        return $project->reports()->create([
            'project_version_id' => $version->id,
            'profile' => $profile,
            'status' => 'ok',
            'output_path' => $output,
            'report' => $assembly,
        ]);
    }
}
