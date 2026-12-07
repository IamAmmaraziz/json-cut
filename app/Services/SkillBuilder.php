<?php

namespace App\Services;

class SkillBuilder
{
    public function __construct(private ApiCatalog $catalog) {}

    public function text(): string
    {
        $path = resource_path('skill/cinematic_stick.md');
        $skill = file_get_contents($path);
        if ($skill === false) {
            throw new \RuntimeException('The Skill file is missing: resources/skill/cinematic_stick.md');
        }

        $catalog = $this->catalog->load();
        $lines = ["The Component API below is generated from the runtime (library ".$catalog['library_version']."). Do not call anything that is not listed.", ''];
        foreach ($catalog['catalog'] as $entry) {
            $lines[] = '- `'.$entry['signature'].'`';
            $lines[] = '  Example: `'.$entry['example'].'`';
        }
        $lines[] = '';
        $lines[] = 'Palettes: '.implode(', ', $catalog['palettes']);
        $lines[] = 'Props: '.implode(', ', $catalog['props']);
        $lines[] = 'Figure poses: '.implode(', ', $catalog['poses']);
        $lines[] = 'Animal poses: '.implode(', ', $catalog['animal_poses']);
        $lines[] = 'Joint angles are degrees. 0 hangs straight down. Positive swings toward the direction the figure faces. `root` is an optional fraction of height to drop a sitting or kneeling body. `ctx.bob(t)` is a pixel offset. `ctx.rand(seed)` returns one seeded number in [0, 1].';

        $block = implode("\n", $lines);
        if (! str_contains($skill, '{{COMPONENT_API}}')) {
            throw new \RuntimeException('The Skill file has no {{COMPONENT_API}} marker, so the API reference cannot be generated.');
        }

        return str_replace('{{COMPONENT_API}}', $block, $skill);
    }
}
