<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectVersion;

class GenerationService
{
    public function __construct(
        private PhraseSplitter $splitter,
        private TimingService $timing,
        private VersionStore $versions,
        private SkillBuilder $skills,
        private GeminiClient $gemini,
        private ApiCatalog $catalog,
        private ContractChecker $contract,
        private ProbeRunner $probe,
        private SfxLibrary $sfx,
    ) {}

    public function generate(Project $project): ProjectVersion
    {
        $current = $project->latestVersion();
        if (! $current) {
            throw new \RuntimeException('The project has no timed scenes to generate.');
        }

        $document = $current->document;
        $chunks = $this->timing->chunks($document['scenes']);
        $story = [
            'place' => null,
            'time' => null,
            'present' => [],
            'just_happened' => 'The film has not started.',
        ];
        $previousCode = null;
        $characters = $document['characters'] ?? [];
        $conflicts = [];
        $byId = [];

        foreach ($chunks as $chunkIndex => $chunkScenes) {
            $payload = $this->requestChunk($project, $chunkIndex, $chunkScenes, $characters, $story, $previousCode, $current->id);
            $characters = $this->mergeCharacters($characters, $payload['characters'] ?? [], $conflicts);
            if (isset($payload['story_state']) && is_array($payload['story_state'])) {
                $story = $payload['story_state'];
            }
            $returned = [];
            foreach ($payload['scenes'] ?? [] as $scene) {
                if (isset($scene['id'])) {
                    $returned[$scene['id']] = $scene;
                }
            }

            foreach ($chunkScenes as $scene) {
                $incoming = $returned[$scene['id']] ?? null;
                if (! is_array($incoming) || ! is_string($incoming['code'] ?? null)) {
                    $scene['code'] = is_string($incoming['code'] ?? null) ? $incoming['code'] : ($scene['code'] ?? '');
                    $scene['error'] = 'The chunk response did not include code for '.$scene['id'].'.';
                } else {
                    $scene['code'] = $incoming['code'];
                    $scene['sfx'] = is_array($incoming['sfx'] ?? null) ? $incoming['sfx'] : [];
                    $scene['overlay'] = $incoming['overlay'] ?? null;
                    $scene['transition_in'] = $incoming['transition_in'] ?? ($scene['transition_in'] ?? 'crossfade');
                    $scene['error'] = null;
                }
                $scene['chunk'] = $chunkIndex;
                $scene = $this->repairUntilStable($project, $characters, $scene, $current->id, $chunkIndex);
                $byId[$scene['id']] = $scene;
                if (! empty($scene['code'])) {
                    $previousCode = $scene['code'];
                }
            }
        }

        $scenes = [];
        foreach ($document['scenes'] as $scene) {
            $scenes[] = $byId[$scene['id']] ?? $scene;
        }
        $document['scenes'] = $scenes;
        $document['characters'] = $characters;
        if ($conflicts !== []) {
            $story['declaration_conflicts'] = $conflicts;
        }

        return $this->versions->fork($project, $document, $story, 'Generated');
    }

    /**
     * @return array<string, mixed>
     */
    public function regenerateScene(Project $project, string $sceneId): array
    {
        $version = $this->requireVersion($project);
        $document = $version->document;
        $scene = $this->findScene($document, $sceneId);
        $prompt = $this->skills->text()."\n\n## Task\nWrite only this one scene. Return JSON {\"code\",\"sfx\",\"overlay\",\"transition_in\",\"characters\"}.\n"
            ."Keep id ".$scene['id'].", narration, start_s and duration_s exactly.\n"
            ."Narration: ".$scene['narration']."\n"
            .'Duration seconds: '.$scene['duration_s']."\n"
            .'Characters: '.json_encode($document['characters'])."\n"
            .'Story state: '.json_encode($version->story_state)."\n";

        $result = $this->gemini->complete($project, 'regenerate_scene', $prompt, $version->story_state, $scene['chunk'] ?? null, $sceneId, $version->id);
        $json = $this->gemini->decodeJson($result['text']);
        $conflicts = [];
        $characters = $this->mergeCharacters($document['characters'] ?? [], $json['characters'] ?? [], $conflicts);
        $scene['code'] = $json['code'] ?? '';
        $scene['sfx'] = $json['sfx'] ?? [];
        $scene['overlay'] = $json['overlay'] ?? $scene['overlay'];
        $scene['transition_in'] = $json['transition_in'] ?? $scene['transition_in'];
        $scene['repair_history'] = [];
        $scene = $this->repairUntilStable($project, $characters, $scene, $version->id, $scene['chunk'] ?? null);
        $document['characters'] = $characters;
        $document = $this->versions->replaceScene($document, $sceneId, fn () => $scene);
        $saved = $this->versions->fork($project, $document, $version->story_state, 'Regenerated '.$sceneId);

        return ['version' => $saved, 'scene' => $scene];
    }

    public function fixScene(Project $project, string $sceneId, string $instruction): string
    {
        $version = $this->requireVersion($project);
        $document = $version->document;
        $scene = $this->findScene($document, $sceneId);
        $prompt = $this->skills->text()."\n\n## Task\nRewrite only this scene's draw function. Return JSON {\"code\":\"function draw(ctx, t) { ... }\"}.\n"
            ."Instruction: ".$instruction."\n"
            ."Narration: ".$scene['narration']."\n"
            .'Duration seconds: '.$scene['duration_s']."\n"
            .'Characters: '.json_encode($document['characters'])."\n"
            ."Current code:\n".$scene['code']."\n";

        $result = $this->gemini->complete($project, 'fix', $prompt, $version->story_state, $scene['chunk'] ?? null, $sceneId, $version->id);
        $json = $this->gemini->decodeJson($result['text']);
        if (! is_string($json['code'] ?? null) || trim($json['code']) === '') {
            throw new \RuntimeException('Fix with AI returned no code.');
        }

        return $json['code'];
    }

    /**
     * @param  array<string, mixed>  $document
     * @param  array<string, mixed>  $scene
     * @return array<string, mixed>
     */
    public function inspect(array $document, array $scene): array
    {
        $catalog = $this->catalog->load();
        $problem = $this->contract->problem($document, $scene, $catalog, $this->sfx->names());
        if ($problem !== null) {
            return ['ok' => false, 'error' => $problem, 'palette' => $this->contract->firstPalette((string) $scene['code'])];
        }

        $probeDocument = $document;
        $probeDocument['scenes'] = [$scene];
        $probed = $this->probe->run($probeDocument, $scene);
        if (! ($probed['ok'] ?? false)) {
            return ['ok' => false, 'error' => $probed['error'] ?? 'Probe failed.', 'palette' => $this->contract->firstPalette((string) $scene['code'])];
        }

        foreach ($probed['frames'] as $frame) {
            if (! empty($frame['error'])) {
                return ['ok' => false, 'error' => $frame['error'], 'palette' => $this->contract->firstPalette((string) $scene['code'])];
            }
            $mean = (float) ($frame['mean'] ?? 0);
            $std = (float) ($frame['std'] ?? 0);
            $share = (float) ($frame['silhouetteShare'] ?? 0);
            if ($mean < 6 || $mean > 242 || $std < 7 || $share < 0.008 || $share > 0.98) {
                return [
                    'ok' => false,
                    'error' => sprintf('Visual sanity failed at t=%s (mean %.1f, std %.1f, silhouette %.3f). The scene is near-blank or flat.', $frame['t'] ?? '?', $mean, $std, $share),
                    'palette' => $this->contract->firstPalette((string) $scene['code']),
                ];
            }
        }

        return ['ok' => true, 'error' => null, 'palette' => $this->contract->firstPalette((string) $scene['code'])];
    }

    /**
     * @param  array<string, mixed>  $characters
     * @param  array<string, mixed>  $scene
     * @return array<string, mixed>
     */
    private function repairUntilStable(Project $project, array $characters, array $scene, ?int $versionId, ?int $chunk): array
    {
        $document = ['schema' => 'stickreel.scene/1.0', 'characters' => $characters, 'scenes' => [$scene]];
        $history = $scene['repair_history'] ?? [];
        $repairs = 0;

        while (true) {
            $inspection = $this->inspect($document, $scene);
            $scene['palette'] = $inspection['palette'];
            if ($inspection['ok']) {
                $scene['status'] = $repairs > 0 ? 'repaired' : 'ok';
                $scene['error'] = null;
                $scene['repair_history'] = $history;
                break;
            }
            if ($repairs >= (int) config('stickreel.max_repairs')) {
                $scene['status'] = 'error';
                $scene['error'] = $inspection['error'];
                $scene['repair_history'] = $history;
                break;
            }
            $history[] = ['error' => $inspection['error'], 'code' => $scene['code']];
            $repairs++;
            try {
                $scene['code'] = $this->repairCode($project, $scene, $characters, (string) $inspection['error'], $versionId, $chunk);
            } catch (\Throwable $exception) {
                $scene['status'] = 'error';
                $scene['error'] = $exception->getMessage();
                $scene['repair_history'] = $history;
                break;
            }
            $document['scenes'] = [$scene];
        }

        return $scene;
    }

    /**
     * @param  array<string, mixed>  $scene
     * @param  array<string, mixed>  $characters
     */
    private function repairCode(Project $project, array $scene, array $characters, string $error, ?int $versionId, ?int $chunk): string
    {
        $prompt = $this->skills->text()."\n\n## Repair\nThe scene failed. Return JSON {\"code\":\"function draw(ctx, t) { ... }\"} and nothing else.\n"
            .'Narration: '.$scene['narration']."\n"
            .'Duration seconds: '.$scene['duration_s']."\n"
            .'Characters: '.json_encode($characters)."\n"
            ."Error:\n".$error."\n"
            ."Code:\n".$scene['code']."\n";
        $result = $this->gemini->complete($project, 'repair', $prompt, null, $chunk, $scene['id'], $versionId);
        $json = $this->gemini->decodeJson($result['text']);
        if (! is_string($json['code'] ?? null) || trim($json['code']) === '') {
            throw new \RuntimeException('Repair returned no code.');
        }

        return $json['code'];
    }

    /**
     * @param  list<array<string, mixed>>  $chunkScenes
     * @param  array<string, mixed>  $characters
     * @return array<string, mixed>
     */
    private function requestChunk(Project $project, int $chunkIndex, array $chunkScenes, array $characters, array $story, ?string $previousCode, ?int $versionId): array
    {
        $lines = [];
        foreach ($chunkScenes as $scene) {
            $lines[] = $scene['id'].' | start '.$scene['start_s'].' | duration '.$scene['duration_s'].' | '.$scene['narration'];
        }
        $prompt = $this->skills->text()
            ."\n\n## Chunk ".$chunkIndex."\n"
            ."Timings are fixed. Copy id, start_s, duration_s and narration exactly. Scene count must match.\n"
            .implode("\n", $lines)."\n\n"
            ."## Characters declared so far\n".json_encode($characters)."\n\n"
            ."## Story state\n".json_encode($story)."\n\n"
            ."## Previous scene code\n".($previousCode ?: '(none — this is the opening)')."\n\n"
            ."## Output\nReturn one JSON object: {\"characters\":{},\"story_state\":{\"place\":null,\"time\":null,\"present\":[],\"just_happened\":\"\"},\"scenes\":[{\"id\":\"\",\"start_s\":0,\"duration_s\":0,\"narration\":\"\",\"code\":\"function draw(ctx, t) { }\",\"sfx\":[],\"overlay\":null,\"transition_in\":\"crossfade\"}]}\n";

        $lastError = null;
        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                $sent = $attempt === 0 ? $prompt : $prompt."\n\nThe previous reply was unusable: ".$lastError."\nReturn the JSON object again.";
                $result = $this->gemini->complete($project, $attempt === 0 ? 'generate' : 'repair', $sent, $story, $chunkIndex, null, $versionId);

                return $this->gemini->decodeJson($result['text']);
            } catch (\Throwable $exception) {
                $lastError = $exception->getMessage();
                if (str_contains($lastError, 'GEMINI_API_KEY') || str_contains($lastError, 'Lite tier')) {
                    throw $exception;
                }
            }
        }

        return ['characters' => [], 'scenes' => [], 'error' => $lastError];
    }

    /**
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $incoming
     * @param  list<string>  $conflicts
     * @return array<string, mixed>
     */
    private function mergeCharacters(array $current, array $incoming, array &$conflicts): array
    {
        foreach ($incoming as $key => $spec) {
            if (! is_array($spec)) {
                continue;
            }
            if (! isset($current[$key])) {
                $current[$key] = $spec;
                continue;
            }
            if (json_encode($current[$key]) !== json_encode($spec)) {
                $conflicts[] = $key.' was already declared. The first declaration stands.';
            }
        }

        return $current;
    }

    private function requireVersion(Project $project): ProjectVersion
    {
        $version = $project->latestVersion();
        if (! $version) {
            throw new \RuntimeException('This project has no scene document.');
        }

        return $version;
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    private function findScene(array $document, string $sceneId): array
    {
        foreach ($document['scenes'] as $scene) {
            if ($scene['id'] === $sceneId) {
                return $scene;
            }
        }
        throw new \RuntimeException('Scene not found: '.$sceneId);
    }

    public function regenerateChunk(Project $project, int $chunk): ProjectVersion
    {
        $version = $this->requireVersion($project);
        $document = $version->document;
        $selected = array_values(array_filter($document['scenes'], fn ($scene) => (int) ($scene['chunk'] ?? -1) === $chunk));
        if ($selected === []) {
            throw new \RuntimeException('Chunk '.$chunk.' has no scenes.');
        }
        $previous = null;
        foreach ($document['scenes'] as $scene) {
            if (($scene['chunk'] ?? null) === $chunk) {
                break;
            }
            if (! empty($scene['code'])) {
                $previous = $scene['code'];
            }
        }
        $conflicts = [];
        $payload = $this->requestChunk($project, $chunk, $selected, $document['characters'] ?? [], $version->story_state ?? [], $previous, $version->id);
        $characters = $this->mergeCharacters($document['characters'] ?? [], $payload['characters'] ?? [], $conflicts);
        $returned = [];
        foreach ($payload['scenes'] ?? [] as $scene) {
            if (isset($scene['id'])) {
                $returned[$scene['id']] = $scene;
            }
        }
        foreach ($document['scenes'] as $index => $scene) {
            if ((int) ($scene['chunk'] ?? -1) !== $chunk) {
                continue;
            }
            $incoming = $returned[$scene['id']] ?? null;
            if (is_array($incoming) && is_string($incoming['code'] ?? null)) {
                $scene['code'] = $incoming['code'];
                $scene['sfx'] = $incoming['sfx'] ?? [];
                $scene['overlay'] = $incoming['overlay'] ?? null;
                $scene['transition_in'] = $incoming['transition_in'] ?? $scene['transition_in'];
            } else {
                $scene['error'] = 'Chunk regenerate omitted '.$scene['id'].'.';
            }
            $document['scenes'][$index] = $this->repairUntilStable($project, $characters, $scene, $version->id, $chunk);
        }
        $document['characters'] = $characters;
        $story = $version->story_state ?? [];
        if (isset($payload['story_state']) && is_array($payload['story_state'])) {
            $story = $payload['story_state'];
        }
        if ($conflicts !== []) {
            $story['declaration_conflicts'] = $conflicts;
        }

        return $this->versions->fork($project, $document, $story, 'Regenerated chunk '.$chunk);
    }
}
