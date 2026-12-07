<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Services\RenderService;
use App\Services\VersionStore;
use App\Support\Films;
use Illuminate\Console\Command;

class MakeFilmCommand extends Command
{
    protected $signature = 'stickreel:film {name : hello, mini, supermarket, or lucy} {--profile=final : draft or final}';

    protected $description = 'Build a hand-written reel and render it to an MP4';

    public function handle(VersionStore $versions, RenderService $renderer): int
    {
        $name = (string) $this->argument('name');
        $film = match ($name) {
            'hello' => Films::hello(),
            'mini' => Films::mini(),
            'supermarket' => Films::supermarket(),
            'lucy' => Films::lucy(),
            default => null,
        };
        if ($film === null) {
            $this->error('Unknown film. Use hello, mini, supermarket, or lucy.');

            return self::FAILURE;
        }

        $profile = (string) $this->option('profile');
        $project = Project::query()->create([
            'title' => $film['title'],
            'script' => $film['script'],
            'timing_mode' => 'estimated',
            'style_preset' => 'cinematic_stick',
            'status' => 'rendering',
        ]);
        $version = $versions->create($project, $film['scenes'], $film['characters'], null, 'Hand-written reel');
        $version->forceFill(['approved_at' => now()])->save();

        $report = $renderer->render($project, $profile);
        $project->update(['status' => 'ready', 'status_error' => null]);
        $this->info($report->output_path);
        $this->line(json_encode($report->report, JSON_PRETTY_PRINT));

        return self::SUCCESS;
    }
}
