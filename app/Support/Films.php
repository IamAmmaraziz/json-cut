<?php

namespace App\Support;

class Films
{
    /**
     * @return array{title: string, script: string, characters: array<string, mixed>, scenes: list<array<string, mixed>>}
     */
    public static function hello(): array
    {
        return [
            'title' => 'Hello film',
            'script' => "She stands at the window while the day goes.\nThen she walks out into the dusk.",
            'characters' => [
                'maya' => ['label' => 'Maya', 'height' => 0.64, 'build' => 0.95, 'hair' => 'long', 'accent' => ['type' => 'none']],
            ],
            'scenes' => [
                self::scene('s_001', 0, 3.2, 'She stands at the window while the day goes.', <<<'JS'
function draw(ctx, t) {
  const pal = ctx.palette('amber_dawn');
  ctx.camera({ move: 'push_in', from: 1, to: 1.045, start: 0, dur: 3.2 });
  ctx.background(pal, 'interior');
  ctx.prop('window', { x: 1320, y: 780, scale: 1.45 });
  ctx.glow(1320, 560, 240, pal.glow);
  ctx.prop('desk', { x: 430, y: 920, scale: 1.15 });
  ctx.prop('chair', { x: 500, y: 910, scale: 1 });
  ctx.figure('maya', {
    x: 980,
    y: 910,
    facing: 'right',
    pose: ctx.pose(
      { head: -6, torso: 4, shoulderL: 8, elbowL: 14, shoulderR: 34, elbowR: 16, hipL: 2, kneeL: 2, hipR: -2, kneeR: 3 },
      { head: 2, torso: 6, shoulderL: 12, elbowL: 10, shoulderR: 52, elbowR: 12, hipL: 3, kneeL: 2, hipR: -1, kneeR: 3 },
      t, 0.2, 2.4, 'smooth'
    )
  });
  ctx.vignette(0.45);
}
JS, ['palette' => 'amber_dawn', 'transition_in' => 'cut']),
                self::scene('s_002', 3.2, 3.6, 'Then she walks out into the dusk.', <<<'JS'
function draw(ctx, t) {
  const pal = ctx.palette('violet_dusk');
  ctx.camera({ move: 'pan', from: 36, to: -24, start: 0, dur: 3.6 });
  ctx.background(pal, 'exterior');
  ctx.layers(pal, [
    { shapes: ctx.hills(3, 'far'), depth: 0.25 },
    { shapes: ctx.hills(8, 'mid'), depth: 0.58 }
  ]);
  ctx.prop('sun', { x: 1560, y: 340, scale: 0.9 });
  ctx.glow(1560, 300, 200, pal.glow);
  ctx.prop('acacia', { x: 1480, y: 900, scale: 1.2 });
  ctx.figure('maya', { x: 460 + t * 90, y: 915, facing: 'right', pose: 'walk', speed: 1.05 });
  ctx.prop('grass_tuft', { x: 280, y: 940, scale: 1.4 });
  ctx.prop('grass_tuft', { x: 860, y: 948, scale: 1.1 });
  ctx.vignette(0.5);
}
JS, ['palette' => 'violet_dusk', 'sfx' => [['name' => 'wind_soft', 'at_s' => 0.2]]]),
            ],
        ];
    }

    /**
     * @return array{title: string, script: string, characters: array<string, mixed>, scenes: list<array<string, mixed>>}
     */
    public static function supermarket(): array
    {
        return [
            'title' => 'Supermarket — Max',
            'script' => 'Max waits at the staff door, under the one light, shutters behind him.',
            'characters' => [
                'max' => [
                    'label' => 'Max',
                    'species' => 'dog',
                    'height' => 0.5,
                    'accent' => ['type' => 'collar', 'colour' => '#d42a2a', 'tag' => '#e8b93c'],
                ],
            ],
            'scenes' => [
                self::scene('s_001', 0, 3.4, 'Max waits at the staff door, under the one light, shutters behind him.', <<<'JS'
function draw(ctx, t) {
  const pal = ctx.palette('deep_night');
  ctx.camera({ move: 'push_in', from: 1, to: 1.04, start: 0, dur: 3.4 });
  ctx.background(pal, 'exterior');
  ctx.prop('shutter', { x: 520, y: 930, scale: 1.35 });
  ctx.prop('shutter', { x: 980, y: 930, scale: 1.35 });
  ctx.prop('shutter', { x: 1540, y: 930, scale: 1.35 });
  ctx.prop('door', { x: 1260, y: 940, scale: 1.25 });
  ctx.glow(1260, 640, 150, pal.glow);
  ctx.animal('max', {
    x: 1040,
    y: 940,
    facing: 'right',
    pose: 'stand'
  });
  ctx.caption('Max');
  ctx.vignette(0.62);
}
JS, ['palette' => 'deep_night', 'transition_in' => 'cut']),
            ],
        ];
    }

    /**
     * @return array{title: string, script: string, characters: array<string, mixed>, scenes: list<array<string, mixed>>}
     */
    public static function mini(): array
    {
        $characters = [
            'amira' => ['label' => 'Amira', 'height' => 0.7, 'build' => 1, 'hair' => 'bun', 'accent' => ['type' => 'badge', 'colour' => '#e8b93c']],
            'jonah' => ['label' => 'Jonah', 'height' => 0.66, 'build' => 1.05, 'hair' => 'short', 'accent' => ['type' => 'hat', 'colour' => '#c4a574']],
            'max' => ['label' => 'Max', 'species' => 'dog', 'height' => 0.5, 'accent' => ['type' => 'collar', 'colour' => '#d42a2a', 'tag' => '#e8b93c']],
        ];

        return [
            'title' => 'Mini film',
            'script' => "They talk by the lamp.\nShe walks the open hill.\nThe street is empty.\nMax waits at the door.\nThe dig is quiet.\nThen the bone.",
            'characters' => $characters,
            'scenes' => [
                self::scene('s_001', 0, 2.8, 'They talk by the lamp.', <<<'JS'
function draw(ctx, t) {
  const pal = ctx.palette('rose_warm');
  ctx.camera({ move: 'hold' });
  ctx.background(pal, 'interior');
  ctx.prop('table', { x: 960, y: 930, scale: 1.1 });
  ctx.prop('lamp', { x: 1120, y: 910, scale: 0.95 });
  ctx.glow(1120, 760, 170, pal.glow);
  ctx.figure('amira', { x: 720, y: 910, facing: 'right', pose: ctx.pose({ head: 4, torso: 4, shoulderR: 20, elbowR: 16 }, { head: 8, torso: 6, shoulderR: 34, elbowR: 20 }, t, 0.3, 1.8, 'smooth') });
  ctx.figure('jonah', { x: 1240, y: 910, facing: 'left', pose: ctx.sway(t) });
  ctx.caption('Amira');
  ctx.vignette(0.36);
}
JS, ['palette' => 'rose_warm', 'transition_in' => 'cut', 'chunk' => 0]),
                self::scene('s_002', 2.8, 2.8, 'She walks the open hill.', <<<'JS'
function draw(ctx, t) {
  const pal = ctx.palette('golden_day');
  ctx.camera({ move: 'pan', from: 20, to: -30, start: 0, dur: 2.8 });
  ctx.background(pal, 'exterior');
  ctx.layers(pal, [{ shapes: ctx.hills(2, 'far'), depth: 0.3 }, { shapes: ctx.hills(6, 'near'), depth: 0.75 }]);
  ctx.prop('sun', { x: 1480, y: 280, scale: 1 });
  ctx.glow(1480, 240, 180, pal.glow);
  ctx.prop('tree', { x: 360, y: 900, scale: 1.1 });
  ctx.figure('amira', { x: 640 + t * 70, y: 910, facing: 'right', pose: 'walk', speed: 1.1 });
  ctx.vignette(0.28);
}
JS, ['palette' => 'golden_day', 'chunk' => 0]),
                self::scene('s_003', 5.6, 2.8, 'The street is empty.', <<<'JS'
function draw(ctx, t) {
  const pal = ctx.palette('deep_night');
  ctx.camera({ move: 'hold' });
  ctx.background(pal, 'exterior');
  ctx.layers(pal, [{ shapes: ctx.skyline(5), depth: 0.4 }]);
  ctx.prop('moon', { x: 320, y: 220, scale: 1 });
  ctx.glow(320, 180, 120, pal.glow);
  ctx.prop('car', { x: 1380, y: 900, scale: 0.9 });
  ctx.figure('jonah', { x: 860 + t * 16, y: 910, facing: 'left', pose: 'stand' });
  ctx.vignette(0.55);
}
JS, ['palette' => 'deep_night', 'chunk' => 0]),
                self::scene('s_004', 8.4, 2.8, 'Max waits at the door.', <<<'JS'
function draw(ctx, t) {
  const pal = ctx.palette('teal_tension');
  ctx.camera({ move: 'hold' });
  ctx.background(pal, 'exterior');
  ctx.prop('shutter', { x: 700, y: 930, scale: 1.4 });
  ctx.prop('door', { x: 1180, y: 940, scale: 1.15 });
  ctx.glow(1180, 640, 150, pal.glow);
  ctx.animal('max', { x: 980, y: 940, facing: 'right', pose: 'sniff' });
  ctx.vignette(0.5);
}
JS, ['palette' => 'teal_tension', 'chunk' => 1, 'transition_in' => 'crossfade']),
                self::scene('s_005', 11.2, 2.8, 'The dig is quiet.', <<<'JS'
function draw(ctx, t) {
  const pal = ctx.palette('golden_day');
  ctx.camera({ move: 'hold' });
  ctx.background(pal, 'exterior');
  ctx.layers(pal, [{ shapes: ctx.hills(9, 'far'), depth: 0.3 }]);
  ctx.prop('tent', { x: 420, y: 900, scale: 1.1 });
  ctx.prop('bones', { x: 1100, y: 930, scale: 1.2 });
  ctx.prop('shovel', { x: 1280, y: 920, scale: 1 });
  ctx.figure('amira', { x: 860, y: 910, facing: 'right', pose: 'crouch' });
  ctx.figure('jonah', { x: 1460, y: 910, facing: 'left', pose: 'stand' });
  ctx.glow(1500, 260, 160, pal.glow);
  ctx.prop('sun', { x: 1500, y: 300, scale: 0.8 });
  ctx.vignette(0.3);
}
JS, ['palette' => 'golden_day', 'chunk' => 1]),
                self::scene('s_006', 14.0, 2.4, 'Then the bone.', <<<'JS'
function draw(ctx, t) {
  const pal = ctx.palette('blood_dark');
  ctx.camera({ move: 'push_in', from: 1.02, to: 1.08, start: 0, dur: 2.4 });
  ctx.background(pal, 'exterior');
  ctx.prop('bones', { x: 1080, y: 860, scale: 2.2 });
  ctx.glow(1080, 760, 140, pal.glow);
  ctx.figure('amira', { x: 720, y: 930, facing: 'right', pose: 'reach' });
  ctx.vignette(0.7);
}
JS, ['palette' => 'blood_dark', 'chunk' => 1, 'transition_in' => 'cut']),
            ],
        ];
    }

    /**
     * @return array{title: string, script: string, characters: array<string, mixed>, scenes: list<array<string, mixed>>}
     */
    public static function lucy(): array
    {
        return [
            'title' => 'Lucy reel',
            'script' => "Dawn lifts over the valley and a small curly-haired figure crosses it.\nEthiopia, 1974. The dig site holds three scientists.\nA bone catches the light and they go still.",
            'characters' => [
                'lucy' => ['label' => 'Lucy', 'height' => 0.5, 'build' => 0.86, 'hair' => 'curly_short', 'accent' => ['type' => 'none']],
                'amira' => ['label' => 'Amira', 'height' => 0.7, 'build' => 0.95, 'hair' => 'bun', 'accent' => ['type' => 'badge', 'colour' => '#e8b93c']],
                'jonah' => ['label' => 'Jonah', 'height' => 0.66, 'build' => 1.05, 'hair' => 'short', 'accent' => ['type' => 'hat', 'colour' => '#d8c4a0']],
                'leila' => ['label' => 'Leila', 'height' => 0.63, 'build' => 0.9, 'hair' => 'long', 'accent' => ['type' => 'scarf', 'colour' => '#c4564a']],
            ],
            'scenes' => [
                self::scene('s_001', 0, 4.2, 'Dawn lifts over the valley and a small curly-haired figure crosses it.', <<<'JS'
function draw(ctx, t) {
  const pal = ctx.palette('amber_dawn');
  ctx.camera({ move: 'pan', from: 20, to: -16, start: 0, dur: 4.2 });
  ctx.background(pal, 'exterior');
  ctx.layers(pal, [
    { shapes: ctx.hills(4, 'far'), depth: 0.22 },
    { shapes: ctx.hills(12, 'mid'), depth: 0.55 }
  ]);
  ctx.prop('sun', { x: 1580, y: 300, scale: 1.05 });
  ctx.glow(1580, 260, 230, pal.glow);
  ctx.prop('acacia', { x: 360, y: 900, scale: 1.35 });
  ctx.prop('grass_tuft', { x: 700, y: 950, scale: 1.5 });
  ctx.figure('lucy', { x: 820 + t * 55, y: 930, scale: 0.92, facing: 'right', pose: 'walk', speed: 1.05 });
  ctx.caption('Lucy');
  ctx.overlay('ETHIOPIA, 1974');
  ctx.vignette(0.38);
}
JS, ['palette' => 'amber_dawn', 'overlay' => 'ETHIOPIA, 1974', 'transition_in' => 'cut', 'chunk' => 0]),
                self::scene('s_002', 4.2, 3.6, 'The dig site holds three scientists.', <<<'JS'
function draw(ctx, t) {
  const pal = ctx.palette('golden_day');
  ctx.camera({ move: 'hold' });
  ctx.background(pal, 'exterior');
  ctx.layers(pal, [{ shapes: ctx.hills(6, 'far'), depth: 0.28 }]);
  ctx.prop('tent', { x: 340, y: 900, scale: 1.15 });
  ctx.prop('crate', { x: 560, y: 920, scale: 0.9 });
  ctx.prop('bones', { x: 1180, y: 940, scale: 1.1 });
  ctx.prop('shovel', { x: 1360, y: 920, scale: 1 });
  ctx.figure('amira', { x: 860, y: 910, facing: 'right', pose: 'crouch' });
  ctx.figure('jonah', { x: 1280, y: 900, facing: 'left', pose: ctx.sway(t) });
  ctx.figure('leila', { x: 1560, y: 905, facing: 'left', pose: 'stand' });
  ctx.caption('Amira');
  ctx.prop('sun', { x: 220, y: 240, scale: 0.7 });
  ctx.glow(220, 200, 140, pal.glow);
  ctx.vignette(0.28);
}
JS, ['palette' => 'golden_day', 'chunk' => 0]),
                self::scene('s_003', 7.8, 2.6, 'A bone catches the light and they go still.', <<<'JS'
function draw(ctx, t) {
  const pal = ctx.palette('amber_dawn');
  ctx.camera({ move: 'push_in', from: 1.03, to: 1.08, start: 0, dur: 2.6 });
  ctx.background(pal, 'exterior');
  ctx.prop('bones', { x: 1120, y: 820, scale: 2.4 });
  ctx.glow(1120, 720, 150, pal.glow);
  ctx.figure('amira', { x: 760, y: 940, facing: 'right', pose: 'reach' });
  ctx.vignette(0.48);
}
JS, ['palette' => 'amber_dawn', 'chunk' => 1, 'transition_in' => 'cut']),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private static function scene(string $id, float $start, float $duration, string $narration, string $code, array $extra = []): array
    {
        return array_merge([
            'id' => $id,
            'start_s' => $start,
            'duration_s' => $duration,
            'narration' => $narration,
            'code' => $code,
            'sfx' => [],
            'overlay' => null,
            'transition_in' => 'crossfade',
            'chunk' => 0,
            'status' => 'ok',
            'error' => null,
            'palette' => null,
            'repair_history' => [],
        ], $extra);
    }
}
