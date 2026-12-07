<?php

namespace App\Jobs;

use App\Models\Project;
use App\Services\RenderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RenderProjectJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 3600;

    public int $tries = 1;

    public function __construct(public int $projectId, public string $profile) {}

    public function handle(RenderService $renderer): void
    {
        $project = Project::query()->findOrFail($this->projectId);
        $renderer->render($project, $this->profile);
        $project->update(['status' => 'ready', 'status_error' => null]);
    }

    public function failed(?\Throwable $exception): void
    {
        Project::query()->whereKey($this->projectId)->update([
            'status' => 'error',
            'status_error' => $exception?->getMessage() ?? 'Render failed.',
        ]);
    }
}
