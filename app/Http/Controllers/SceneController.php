<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\GenerationService;
use App\Services\PhraseSplitter;
use App\Services\VersionStore;
use Illuminate\Http\Request;

class SceneController extends Controller
{
    public function __construct(
        private VersionStore $versions,
        private GenerationService $generation,
        private PhraseSplitter $splitter,
    ) {}

    public function update(Request $request, Project $project, string $scene)
    {
        $data = $request->validate([
            'narration' => ['sometimes', 'string', 'max:2000'],
            'duration_s' => ['sometimes', 'numeric', 'min:0.3', 'max:30'],
            'code' => ['sometimes', 'nullable', 'string', 'max:100000'],
            'transition_in' => ['sometimes', 'in:crossfade,cut'],
        ]);

        $version = $this->latest($project);
        $document = $this->versions->replaceScene($version->document, $scene, function (array $current) use ($data, $project) {
            if (array_key_exists('narration', $data) && $data['narration'] !== $current['narration']) {
                $current['duration_s'] = $this->retime($project, $current, $data['narration']);
                $current['narration'] = $data['narration'];
            }
            if (array_key_exists('duration_s', $data)) {
                $current['duration_s'] = round((float) $data['duration_s'], 3);
            }
            if (array_key_exists('transition_in', $data)) {
                $current['transition_in'] = $data['transition_in'];
            }
            if (array_key_exists('code', $data)) {
                $current['code'] = $data['code'];
                $current['repair_history'] = $current['repair_history'] ?? [];
            }

            return $current;
        });

        if (array_key_exists('code', $data)) {
            $document = $this->versions->replaceScene($document, $scene, function (array $current) use ($document) {
                $inspection = $this->generation->inspect($document, $current);
                $current['status'] = $inspection['ok'] ? 'ok' : 'error';
                $current['error'] = $inspection['error'];
                $current['palette'] = $inspection['palette'];

                return $current;
            });
        }

        $this->versions->fork($project, $document, $version->story_state, 'Edited '.$scene);

        return back()->with('status', 'Scene saved as a new version.');
    }

    public function fix(Request $request, Project $project, string $scene)
    {
        $instruction = $request->validate(['instruction' => ['required', 'string', 'max:2000']])['instruction'];
        $code = $this->generation->fixScene($project, $scene, $instruction);

        return back()->with('proposal', [
            'scene_id' => $scene,
            'code' => $code,
        ]);
    }

    public function regenerate(Project $project, string $scene)
    {
        set_time_limit(0);
        $this->generation->regenerateScene($project, $scene);

        return back()->with('status', 'Scene regenerated.');
    }

    public function regenerateChunk(Project $project, int $chunk)
    {
        set_time_limit(0);
        $this->generation->regenerateChunk($project, $chunk);

        return back()->with('status', 'Chunk regenerated.');
    }

    private function latest(Project $project): \App\Models\ProjectVersion
    {
        $version = $project->latestVersion();
        if (! $version) {
            throw new \RuntimeException('This project has no scene document.');
        }

        return $version;
    }

    /**
     * @param  array<string, mixed>  $scene
     */
    private function retime(Project $project, array $scene, string $narration): float
    {
        $words = max(1, $this->splitter->words($narration));
        if ($project->timing_mode === 'estimated') {
            return round(($words / (float) config('stickreel.words_per_minute')) * 60, 3);
        }
        $oldWords = max(1, $this->splitter->words((string) $scene['narration']));

        return round(((float) $scene['duration_s']) * ($words / $oldWords), 3);
    }
}
