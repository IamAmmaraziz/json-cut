<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Support\Facades\Storage;

class ProjectFactory
{
    public function __construct(
        private PhraseSplitter $splitter,
        private TimingService $timing,
        private VersionStore $versions,
        private Binary $binary,
    ) {}

    public function create(string $title, string $script, ?string $audioPath = null, ?float $audioDuration = null): Project
    {
        $phrases = $this->splitter->split($script);
        if ($phrases === []) {
            throw new \RuntimeException('The script produced no narration phrases.');
        }

        $estimated = $audioDuration === null;
        $project = Project::query()->create([
            'title' => $title,
            'script' => $script,
            'audio_path' => $audioPath,
            'audio_duration_s' => $audioDuration,
            'timing_mode' => $estimated ? 'estimated' : 'audio',
            'style_preset' => 'cinematic_stick',
            'status' => 'draft',
        ]);
        $this->versions->create($project, $this->timing->scenes($phrases, $audioDuration, $estimated), [], [
            'place' => null,
            'time' => null,
            'present' => [],
            'just_happened' => 'The film has not started.',
        ], 'Split');

        return $project;
    }

    public function duration(string $absolutePath): float
    {
        $output = $this->binary->run([
            config('stickreel.ffprobe'),
            '-v', 'error',
            '-show_entries', 'format=duration',
            '-of', 'default=noprint_wrappers=1:nokey=1',
            $absolutePath,
        ]);
        $duration = (float) trim($output);
        if ($duration <= 0) {
            throw new \RuntimeException('ffprobe could not read a duration from that audio file.');
        }

        return $duration;
    }

    public function storeAudio(\Illuminate\Http\UploadedFile $file): string
    {
        return $file->store('narration', 'local');
    }

    public function audioAbsolute(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return Storage::disk('local')->path($path);
    }
}
