<?php

namespace App\Jobs;

use App\Models\Project;
use App\Services\GenerationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateProjectJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 3600;

    public int $tries = 1;

    public function __construct(public int $projectId) {}

    public function handle(GenerationService $generation): void
    {
        $project = Project::query()->findOrFail($this->projectId);
        $generation->generate($project);
        $project->update(['status' => 'ready', 'status_error' => null]);
    }

    public function failed(?\Throwable $exception): void
    {
        Project::query()->whereKey($this->projectId)->update([
            'status' => 'error',
            'status_error' => $exception?->getMessage() ?? 'Generation failed.',
        ]);
    }
}
