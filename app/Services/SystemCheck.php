<?php

namespace App\Services;

use App\Jobs\SystemProbeJob;
use App\Models\Project;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SystemCheck
{
    public function __construct(private Binary $binary, private ApiCatalog $catalog) {}

    /**
     * @return list<array{name: string, ok: bool, detail: string}>
     */
    public function run(): array
    {
        return [
            $this->check('Laravel', function () {
                return 'booted '.app()->version();
            }),
            $this->check('Database', function () {
                DB::select('select 1 as ok');
                $connection = config('database.default');

                return $connection.' connected'.($connection === 'sqlite' ? ' ('.config('database.connections.sqlite.database').')' : '');
            }),
            $this->check('Queue', function () {
                Cache::forget('stickreel.queue_probe');
                SystemProbeJob::dispatch()->onQueue('system');
                Artisan::call('queue:work', [
                    '--queue' => 'system',
                    '--once' => true,
                    '--stop-when-empty' => true,
                    '--tries' => 1,
                ]);
                if (Cache::get('stickreel.queue_probe') !== 'ok') {
                    throw new \RuntimeException('The test job did not run.');
                }

                return 'test job ran on the database queue';
            }),
            $this->check('FFmpeg', fn () => $this->binary->versionLine(config('stickreel.ffmpeg'))),
            $this->check('ffprobe', fn () => $this->binary->versionLine(config('stickreel.ffprobe'))),
            $this->check('Node', fn () => trim($this->binary->run([config('stickreel.node'), '-v']))),
            $this->check('Chromium', function () {
                $png = storage_path('app/private/system-check-blank.png');
                if (! is_dir(dirname($png))) {
                    mkdir(dirname($png), 0777, true);
                }
                $this->binary->run([
                    config('stickreel.node'),
                    base_path('renderer/blank-shot.mjs'),
                    $png,
                ], 60);
                if (! is_file($png) || filesize($png) < 500) {
                    throw new \RuntimeException('Headless Chromium did not write a screenshot.');
                }

                return 'blank page screenshot '.$png;
            }),
            $this->check('Component API', function () {
                $catalog = $this->catalog->load();

                return 'library '.$catalog['library_version'].' · '.count($catalog['functions']).' functions · '.count($catalog['props']).' props';
            }),
        ];
    }

    /**
     * @return array{name: string, ok: bool, detail: string}
     */
    private function check(string $name, callable $callback): array
    {
        try {
            return ['name' => $name, 'ok' => true, 'detail' => (string) $callback()];
        } catch (\Throwable $exception) {
            return ['name' => $name, 'ok' => false, 'detail' => $exception->getMessage()];
        }
    }

    public function projectCost(Project $project): array
    {
        $logs = $project->logs()->get(['input_tokens', 'output_tokens', 'estimated_usd']);

        return [
            'calls' => $logs->count(),
            'input_tokens' => (int) $logs->sum('input_tokens'),
            'output_tokens' => (int) $logs->sum('output_tokens'),
            'estimated_usd' => round((float) $logs->sum('estimated_usd'), 6),
        ];
    }
}
