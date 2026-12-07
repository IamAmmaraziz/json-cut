<?php

namespace App\Services;

use App\Models\GenerationLog;
use App\Models\Project;
use Illuminate\Support\Facades\Http;

class GeminiClient
{
    public function __construct() {}

    /**
     * @param  array<string, mixed>|null  $story
     * @return array{text: string, raw: array<string, mixed>, input_tokens: int, output_tokens: int, estimated_usd: float, model: string}
     */
    public function complete(Project $project, string $kind, string $prompt, ?array $story, ?int $chunk, ?string $sceneId, ?int $versionId): array
    {
        $key = (string) config('stickreel.gemini_api_key');
        if ($key === '') {
            throw new \RuntimeException('GEMINI_API_KEY is not set. Generation cannot run, and nothing will be substituted.');
        }

        $model = (string) config('stickreel.gemini_model');
        if (str_contains(strtolower($model), 'lite')) {
            throw new \RuntimeException('The configured model is a Lite tier. StickReel requires the full Gemini Flash model.');
        }

        $body = [
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => $prompt]]],
            ],
            'generationConfig' => [
                'temperature' => (float) config('stickreel.temperature'),
                'responseMimeType' => 'application/json',
            ],
        ];

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($model).':generateContent';
        $response = Http::timeout(180)
            ->acceptJson()
            ->withQueryParameters(['key' => $key])
            ->post($url, $body);

        $raw = $response->json();
        if (! is_array($raw)) {
            $raw = ['status' => $response->status(), 'body' => $response->body()];
        }

        $input = (int) ($raw['usageMetadata']['promptTokenCount'] ?? 0);
        $output = (int) ($raw['usageMetadata']['candidatesTokenCount'] ?? 0);
        $usd = ($input / 1_000_000) * (float) config('stickreel.input_usd_per_million')
            + ($output / 1_000_000) * (float) config('stickreel.output_usd_per_million');

        $log = GenerationLog::query()->create([
            'project_id' => $project->id,
            'project_version_id' => $versionId,
            'chunk_index' => $chunk,
            'scene_id' => $sceneId,
            'kind' => $kind,
            'model' => $model,
            'story_state' => $story,
            'request' => json_encode(['model' => $model, 'body' => $body], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'response' => json_encode($raw, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'input_tokens' => $input,
            'output_tokens' => $output,
            'estimated_usd' => $usd,
        ]);

        $this->writeFile($project->id, $log->id, $kind, $chunk, $sceneId, $log->request, $log->response);

        if (! $response->successful()) {
            $message = $raw['error']['message'] ?? ('Gemini HTTP '.$response->status());
            throw new \RuntimeException('Gemini request failed: '.$message);
        }

        $text = $this->textFrom($raw);
        if ($text === '') {
            $reason = $raw['promptFeedback']['blockReason'] ?? ($raw['candidates'][0]['finishReason'] ?? 'empty response');
            throw new \RuntimeException('Gemini returned no scene text ('.$reason.').');
        }

        return [
            'text' => $text,
            'raw' => $raw,
            'input_tokens' => $input,
            'output_tokens' => $output,
            'estimated_usd' => $usd,
            'model' => $model,
        ];
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    private function textFrom(array $raw): string
    {
        $parts = $raw['candidates'][0]['content']['parts'] ?? [];
        $text = '';
        foreach ($parts as $part) {
            if (! empty($part['thought'])) {
                continue;
            }
            if (isset($part['text'])) {
                $text .= $part['text'];
            }
        }

        return trim($text);
    }

    public function decodeJson(string $text): array
    {
        $clean = trim($text);
        $clean = preg_replace('/^```(?:json)?\s*/i', '', $clean) ?? $clean;
        $clean = preg_replace('/\s*```$/', '', $clean) ?? $clean;
        $start = strpos($clean, '{');
        $end = strrpos($clean, '}');
        if ($start === false || $end === false || $end < $start) {
            throw new \RuntimeException('Gemini returned no JSON object.');
        }
        $decoded = json_decode(substr($clean, $start, $end - $start + 1), true);
        if (! is_array($decoded)) {
            throw new \RuntimeException('Gemini JSON did not parse: '.json_last_error_msg());
        }

        return $decoded;
    }

    private function writeFile(int $projectId, int $logId, string $kind, ?int $chunk, ?string $sceneId, string $request, string $response): void
    {
        $dir = storage_path('logs/video/'.$projectId);
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $name = sprintf('%s_%s_chunk%s_%s.json', now()->format('Ymd_His'), $kind, $chunk ?? 'x', $sceneId ?? ('log'.$logId));
        file_put_contents($dir.DIRECTORY_SEPARATOR.$name, json_encode([
            'model' => config('stickreel.gemini_model'),
            'kind' => $kind,
            'chunk' => $chunk,
            'scene_id' => $sceneId,
            'request' => json_decode($request, true),
            'response' => json_decode($response, true),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
