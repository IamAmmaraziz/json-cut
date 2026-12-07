<?php

namespace Tests\Unit;

use App\Services\ContractChecker;
use App\Services\PhraseSplitter;
use App\Services\TimingService;
use Tests\TestCase;

class TimingAndContractTest extends TestCase
{
    public function test_phrase_split_is_deterministic_and_audio_timing_matches_duration(): void
    {
        $splitter = new PhraseSplitter;
        $script = "Dawn lifts over the valley.\nA small figure crosses the grass.";
        $phrases = $splitter->split($script);
        $this->assertSame($phrases, $splitter->split($script));
        $this->assertCount(2, $phrases);

        $scenes = (new TimingService($splitter))->scenes($phrases, 10.0, false);
        $last = $scenes[array_key_last($scenes)];
        $this->assertEqualsWithDelta(10.0, $last['start_s'] + $last['duration_s'], 0.001);
        $this->assertSame('s_001', $scenes[0]['id']);
    }

    public function test_estimated_timing_uses_one_hundred_fifty_words_per_minute(): void
    {
        $splitter = new PhraseSplitter;
        $scenes = (new TimingService($splitter))->scenes(['one two three four five'], null, true);
        $this->assertEqualsWithDelta(2.0, $scenes[0]['duration_s'], 0.001);
    }

    public function test_unknown_palette_is_a_contract_error(): void
    {
        $checker = new ContractChecker;
        $problem = $checker->problem([
            'characters' => ['maya' => ['label' => 'Maya']],
        ], [
            'duration_s' => 2,
            'code' => "function draw(ctx, t) { const pal = ctx.palette('neon_city'); }",
            'transition_in' => 'crossfade',
            'sfx' => [],
            'overlay' => null,
        ], [
            'functions' => ['palette'],
            'palettes' => ['amber_dawn'],
            'props' => [],
            'poses' => ['stand'],
            'animal_poses' => ['stand'],
        ], []);

        $this->assertSame('Unknown palette: neon_city.', $problem);
    }
}
