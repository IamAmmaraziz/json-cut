<?php

namespace App\Services;

class TimingService
{
    public function __construct(private PhraseSplitter $splitter) {}

    /**
     * Stored per-scene duration is the source of truth. Audio timing is
     * phrase-proportional against the real duration. Without audio, 150 wpm.
     *
     * @param  list<string>  $phrases
     * @return list<array<string, mixed>>
     */
    public function scenes(array $phrases, ?float $audioDuration, bool $estimated): array
    {
        $weights = array_map(fn (string $phrase) => max(1, $this->splitter->words($phrase)), $phrases);
        $totalWeight = array_sum($weights);
        $scenes = [];
        $cursor = 0.0;

        foreach ($phrases as $index => $phrase) {
            if ($estimated || $audioDuration === null) {
                $duration = ($weights[$index] / (float) config('stickreel.words_per_minute')) * 60;
            } else {
                $duration = $audioDuration * ($weights[$index] / $totalWeight);
            }

            $scenes[] = [
                'id' => sprintf('s_%03d', $index + 1),
                'start_s' => round($cursor, 3),
                'duration_s' => round($duration, 3),
                'narration' => $phrase,
                'code' => null,
                'sfx' => [],
                'overlay' => null,
                'transition_in' => $index === 0 ? 'cut' : 'crossfade',
                'chunk' => null,
                'status' => 'pending',
                'error' => null,
                'palette' => null,
                'repair_history' => [],
            ];
            $cursor += $duration;
        }

        if ($scenes !== [] && $audioDuration !== null && ! $estimated) {
            $last = count($scenes) - 1;
            $end = $scenes[$last]['start_s'] + $scenes[$last]['duration_s'];
            $scenes[$last]['duration_s'] = round($scenes[$last]['duration_s'] + ($audioDuration - $end), 3);
        }

        return $scenes;
    }

    /**
     * @param  list<array<string, mixed>>  $scenes
     * @return list<list<array<string, mixed>>>
     */
    public function chunks(array $scenes): array
    {
        $count = count($scenes);
        if ($count === 0) {
            return [];
        }

        $max = (int) config('stickreel.chunk_max');
        $target = (int) config('stickreel.chunk_target');
        if ($count <= $max) {
            return [$this->tag(array_values($scenes), 0)];
        }

        $chunks = [];
        $offset = 0;
        $index = 0;
        while ($offset < $count) {
            $remaining = $count - $offset;
            $size = min($target, $remaining);
            if ($remaining > $max && $remaining - $size > 0 && $remaining - $size < 1) {
                $size = $remaining;
            }
            $slice = array_slice($scenes, $offset, $size);
            $chunks[] = $this->tag($slice, $index);
            $offset += $size;
            $index++;
        }

        return $chunks;
    }

    /**
     * @param  list<array<string, mixed>>  $scenes
     * @return list<array<string, mixed>>
     */
    private function tag(array $scenes, int $chunk): array
    {
        foreach ($scenes as $index => $scene) {
            $scenes[$index]['chunk'] = $chunk;
        }

        return $scenes;
    }
}
