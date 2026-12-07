<?php

namespace App\Services;

class SfxLibrary
{
    /**
     * @return list<string>
     */
    public function names(): array
    {
        $files = glob(resource_path('sfx/*.wav')) ?: [];
        $names = array_map(fn (string $path) => pathinfo($path, PATHINFO_FILENAME), $files);
        sort($names);

        return array_values($names);
    }

    public function path(string $name): string
    {
        $path = resource_path('sfx/'.$name.'.wav');
        if (! is_file($path)) {
            throw new \RuntimeException('Sound cue "'.$name.'" is not in the bundled SFX library.');
        }

        return $path;
    }
}
