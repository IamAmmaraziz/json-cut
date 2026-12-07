<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Support\Facades\File;

class AssemblyService
{
    public function __construct(private Binary $binary, private SfxLibrary $sfx) {}

    /**
     * @param  array<string, mixed>  $document
     * @param  array<string, string>  $clips
     * @return array<string, mixed>
     */
    public function assemble(Project $project, array $document, array $clips, string $output, string $profile): array
    {
        $scenes = $document['scenes'];
        if ($scenes === []) {
            throw new \RuntimeException('The scene document is empty.');
        }

        $work = storage_path('app/private/assembly-'.uniqid());
        File::ensureDirectoryExists($work);
        $last = $scenes[count($scenes) - 1];
        $total = (float) $last['start_s'] + (float) $last['duration_s'];
        $fps = (int) config('stickreel.capture_fps');
        $filters = ["color=c=black:s=1920x1080:r={$fps}:d=".number_format($total, 3, '.', '')."[base]"];
        $inputs = [];
        $previous = 'base';

        foreach ($scenes as $index => $scene) {
            $inputs[] = $clips[$scene['id']];
            $start = (float) $scene['start_s'];
            $duration = max(0.05, (float) $scene['duration_s']);
            $fadeIn = 0.0;
            $fadeOut = 0.0;
            $next = $scenes[$index + 1] ?? null;
            $prev = $scenes[$index - 1] ?? null;
            $cross = (float) config('stickreel.crossfade_s');
            $chunkFade = (float) config('stickreel.chunk_fade_s');

            if ($prev && ($scene['transition_in'] ?? 'crossfade') === 'crossfade') {
                $fadeIn = ($prev['chunk'] ?? null) !== ($scene['chunk'] ?? null) ? $chunkFade / 2 : $cross / 2;
            }
            if ($next) {
                $boundary = ($next['transition_in'] ?? 'crossfade') === 'cut'
                    ? 0.0
                    : ((($next['chunk'] ?? null) !== ($scene['chunk'] ?? null)) ? $chunkFade / 2 : $cross / 2);
                $fadeOut = $boundary;
            }

            $label = 's'.$index;
            $fade = '';
            if ($fadeIn > 0) {
                $fade .= ",fade=t=in:st=0:d=".number_format($fadeIn, 3, '.', '').":alpha=1";
            }
            if ($fadeOut > 0) {
                $outStart = max(0, $duration - $fadeOut);
                $fade .= ",fade=t=out:st=".number_format($outStart, 3, '.', '').":d=".number_format($fadeOut, 3, '.', '').":alpha=1";
            }
            $begin = number_format($start, 3, '.', '');
            $filters[] = "[{$index}:v]scale=1920:1080:flags=lanczos,fps={$fps},format=rgba{$fade},setpts=PTS-STARTPTS+{$begin}/TB[{$label}]";
            $filters[] = "[{$previous}][{$label}]overlay=eof_action=pass:repeatlast=1[o{$index}]";
            $previous = 'o'.$index;
        }

        $subs = $this->subtitles($scenes, $work);
        $filters[] = "[{$previous}]ass=".$this->escapeFilter($subs).'[burned]';
        $videoLabel = 'burned';
        if ($profile === 'draft') {
            $filters[] = "[{$videoLabel}]scale=1280:720:flags=lanczos[draft]";
            $videoLabel = 'draft';
        }
        $filters[] = "[{$videoLabel}]format=yuv420p[vout]";

        $command = [config('stickreel.ffmpeg'), '-y'];
        foreach ($inputs as $clip) {
            $command[] = '-i';
            $command[] = $clip;
        }

        $audioIndex = count($inputs);
        $audioFilters = [];
        $audioInputs = 0;
        if ($project->audio_path) {
            $audio = storage_path('app/private/'.$project->audio_path);
            if (! is_file($audio)) {
                throw new \RuntimeException('The narration audio file is missing: '.$project->audio_path);
            }
            $command[] = '-i';
            $command[] = $audio;
            $audioFilters[] = "[{$audioIndex}:a]aformat=sample_rates=48000:channel_layouts=stereo,volume=1[voice]";
            $audioInputs++;
            $audioIndex++;
        }

        $sfxLabels = [];
        foreach ($scenes as $scene) {
            foreach ($scene['sfx'] ?? [] as $cue) {
                $path = $this->sfx->path($cue['name']);
                $command[] = '-i';
                $command[] = $path;
                $at = (int) round(((float) $scene['start_s'] + (float) $cue['at_s']) * 1000);
                $tag = 'sfx'.$audioInputs;
                $audioFilters[] = "[{$audioIndex}:a]aformat=sample_rates=48000:channel_layouts=stereo,adelay={$at}|{$at},volume=0.7[{$tag}]";
                $sfxLabels[] = "[$tag]";
                $audioInputs++;
                $audioIndex++;
            }
        }

        $maps = ['-map', '[vout]'];
        if ($audioInputs > 0) {
            $mix = [];
            if ($project->audio_path) {
                $mix[] = '[voice]';
            }
            $mix = array_merge($mix, $sfxLabels);
            if (count($mix) === 1) {
                $audioFilters[] = $mix[0].'anull[aout]';
            } else {
                $duration = $project->audio_path ? 'first' : 'longest';
                $audioFilters[] = implode('', $mix).'amix=inputs='.count($mix).":duration={$duration}:dropout_transition=0:normalize=0[aout]";
            }
            $filters = array_merge($filters, $audioFilters);
            $maps[] = '-map';
            $maps[] = '[aout]';
        }

        $preset = $profile === 'draft' ? 'veryfast' : 'medium';
        $crf = $profile === 'draft' ? '28' : '18';
        $minterpolate = 'not used on draft';
        if ($profile === 'final') {
            $minterpolate = $this->minterpolateTest();
            if ($minterpolate === 'passed') {
                foreach ($filters as $index => $filter) {
                    if (str_ends_with($filter, '[vout]')) {
                        $filters[$index] = substr($filter, 0, -6).'[pre30]';
                        break;
                    }
                }
                $filters[] = '[pre30]minterpolate=fps=30:mi_mode=blend[vout]';
                $minterpolate = 'used';
            }
        }

        $command = array_merge($command, [
            '-filter_complex', implode(';', $filters),
            ...$maps,
            '-c:v', 'libx264',
            '-pix_fmt', 'yuv420p',
            '-preset', $preset,
            '-crf', $crf,
            '-t', number_format($total, 3, '.', ''),
            '-movflags', '+faststart',
            $output,
        ]);
        if ($audioInputs > 0) {
            array_splice($command, count($command) - 3, 0, ['-c:a', 'aac', '-b:a', '192k']);
        }

        try {
            $this->binary->run($command, 3600, $work);
        } catch (\RuntimeException $exception) {
            if ($profile === 'final' && $minterpolate === 'used') {
                throw new \RuntimeException("Final assembly failed after minterpolate tested clean. The failure is visible and was not replaced with a silent 15fps export.\n".$exception->getMessage());
            }
            throw $exception;
        }

        File::deleteDirectory($work);

        return [
            'profile' => $profile,
            'duration_s' => $total,
            'minterpolate' => $minterpolate,
            'output' => $output,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $scenes
     */
    private function subtitles(array $scenes, string $work): string
    {
        $events = [];
        foreach ($scenes as $scene) {
            $text = $this->assEscape((string) $scene['narration']);
            $events[] = 'Dialogue: 0,'.$this->assTime((float) $scene['start_s']).','.$this->assTime((float) $scene['start_s'] + (float) $scene['duration_s']).',Narr,,0,0,0,,'.$text;
        }
        $ass = "[Script Info]\nScriptType: v4.00+\nPlayResX: 1920\nPlayResY: 1080\nWrapStyle: 0\n\n"
            ."[V4+ Styles]\nFormat: Name, Fontname, Fontsize, PrimaryColour, SecondaryColour, OutlineColour, BackColour, Bold, Italic, Underline, StrikeOut, ScaleX, ScaleY, Spacing, Angle, BorderStyle, Outline, Shadow, Alignment, MarginL, MarginR, MarginV, Encoding\n"
            ."Style: Narr,Segoe UI,52,&H00E8F0F4,&H000000FF,&H00000000,&H64000000,0,0,0,0,100,100,0,0,1,1,1,2,90,90,72,1\n\n"
            ."[Events]\nFormat: Layer, Start, End, Style, Name, MarginL, MarginR, MarginV, Effect, Text\n"
            .implode("\n", $events)."\n";
        $path = $work.DIRECTORY_SEPARATOR.'subs.ass';
        file_put_contents($path, $ass);

        return 'subs.ass';
    }

    private function assTime(float $seconds): string
    {
        $seconds = max(0, $seconds);
        $hours = (int) floor($seconds / 3600);
        $minutes = (int) floor(fmod($seconds, 3600) / 60);
        $remain = fmod($seconds, 60);

        return sprintf('%d:%02d:%05.2f', $hours, $minutes, $remain);
    }

    private function assEscape(string $text): string
    {
        return str_replace(["\n", '{', '}'], [' ', '\\{', '\\}'], $text);
    }

    private function escapeFilter(string $filename): string
    {
        return str_replace('\\', '/', $filename);
    }

    private function minterpolateTest(): string
    {
        try {
            $this->binary->run([
                config('stickreel.ffmpeg'),
                '-y',
                '-f', 'lavfi',
                '-i', 'testsrc=duration=0.4:size=320x180:rate=15',
                '-vf', 'minterpolate=fps=30:mi_mode=blend',
                '-f', 'null',
                '-',
            ], 120);

            return 'passed';
        } catch (\RuntimeException $exception) {
            return 'failed: '.$exception->getMessage();
        }
    }
}
