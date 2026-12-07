<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectVersion;

class VersionStore
{
    /**
     * @param  list<array<string, mixed>>  $scenes
     */
    public function create(Project $project, array $scenes, array $characters = [], ?array $story = null, ?string $note = null): ProjectVersion
    {
        $number = ((int) $project->versions()->max('number')) + 1;

        return $project->versions()->create([
            'number' => $number,
            'document' => [
                'schema' => 'stickreel.scene/1.0',
                'characters' => $characters,
                'scenes' => array_values($scenes),
            ],
            'story_state' => $story,
            'note' => $note,
        ]);
    }

    /**
     * @param  array<string, mixed>  $document
     */
    public function fork(Project $project, array $document, ?array $story = null, ?string $note = null): ProjectVersion
    {
        $number = ((int) $project->versions()->max('number')) + 1;

        return $project->versions()->create([
            'number' => $number,
            'document' => $document,
            'story_state' => $story,
            'note' => $note,
        ]);
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    public function replaceScene(array $document, string $sceneId, callable $mutator): array
    {
        $found = false;
        foreach ($document['scenes'] as $index => $scene) {
            if ($scene['id'] !== $sceneId) {
                continue;
            }
            $before = (float) $scene['duration_s'];
            $document['scenes'][$index] = $mutator($scene);
            $delta = (float) $document['scenes'][$index]['duration_s'] - $before;
            if (abs($delta) > 0.0005) {
                for ($next = $index + 1; $next < count($document['scenes']); $next++) {
                    $document['scenes'][$next]['start_s'] = round(((float) $document['scenes'][$next]['start_s']) + $delta, 3);
                }
            }
            $found = true;
            break;
        }

        if (! $found) {
            throw new \RuntimeException('Scene not found: '.$sceneId);
        }

        return $document;
    }
}
