<?php

namespace App\Services;

class ContractChecker
{
    /**
     * @param  array<string, mixed>  $document
     * @param  array<string, mixed>  $scene
     */
    public function problem(array $document, array $scene, array $catalog, array $sfxNames): ?string
    {
        $code = (string) ($scene['code'] ?? '');
        if (trim($code) === '') {
            return 'Scene code is empty.';
        }
        if (! preg_match('/function\s+draw\s*\(\s*ctx\s*,\s*t\s*\)/', $code)) {
            return 'Scene code must define function draw(ctx, t).';
        }

        $banned = [
            '/\bMath\s*\.\s*random\s*\(/' => 'Math.random is not allowed. Use ctx.rand(seed).',
            '/\bfetch\s*\(/' => 'External calls are not allowed.',
            '/\beval\s*\(/' => 'eval is not allowed.',
            '/\bFunction\s*\(/' => 'Function is not allowed.',
            '/\bimport\s*\(/' => 'import is not allowed.',
            '/\bXMLHttpRequest\b/' => 'External calls are not allowed.',
            '/\bWebSocket\b/' => 'External calls are not allowed.',
        ];
        foreach ($banned as $pattern => $message) {
            if (preg_match($pattern, $code)) {
                return $message;
            }
        }

        if ((float) $scene['duration_s'] > 4 && preg_match_all('/\bt\b/', $code) < 2) {
            return 'Scene is longer than 4s and the code never uses t. Animation must be a function of t.';
        }

        preg_match_all('/ctx\.([A-Za-z_][A-Za-z0-9_]*)\s*\(/', $code, $calls);
        foreach (array_unique($calls[1] ?? []) as $name) {
            if (! in_array($name, $catalog['functions'], true)) {
                return 'Unknown component function: ctx.'.$name.'().';
            }
        }

        preg_match_all("/ctx\.palette\(\s*['\"]([a-z0-9_]+)['\"]\s*\)/", $code, $palettes);
        foreach ($palettes[1] as $name) {
            if (! in_array($name, $catalog['palettes'], true)) {
                return 'Unknown palette: '.$name.'.';
            }
        }

        preg_match_all("/ctx\.prop\(\s*['\"]([a-z0-9_]+)['\"]\s*\)/", $code, $props);
        foreach ($props[1] as $name) {
            if (! in_array($name, $catalog['props'], true)) {
                return 'Unknown prop: '.$name.'.';
            }
        }

        preg_match_all("/ctx\.figure\(\s*['\"]([A-Za-z0-9_]+)['\"]/", $code, $figures);
        preg_match_all("/ctx\.animal\(\s*['\"]([A-Za-z0-9_]+)['\"]/", $code, $animals);
        $characters = $document['characters'] ?? [];
        foreach ($figures[1] as $key) {
            if (! isset($characters[$key])) {
                return 'Undeclared character: '.$key.'.';
            }
            if (! empty($characters[$key]['species'])) {
                return $key.' is declared as '.$characters[$key]['species'].' and must be drawn with ctx.animal().';
            }
        }
        foreach ($animals[1] as $key) {
            if (! isset($characters[$key])) {
                return 'Undeclared character: '.$key.'.';
            }
        }

        preg_match_all("/pose:\s*['\"]([a-z_]+)['\"]/", $code, $poses);
        foreach ($poses[1] as $pose) {
            $known = array_merge($catalog['poses'], $catalog['animal_poses']);
            if (! in_array($pose, $known, true)) {
                return 'Unknown pose: '.$pose.'.';
            }
        }

        if (! in_array($scene['transition_in'] ?? 'crossfade', ['crossfade', 'cut'], true)) {
            return 'transition_in must be crossfade or cut.';
        }

        foreach ($scene['sfx'] ?? [] as $cue) {
            $name = $cue['name'] ?? '';
            if (! in_array($name, $sfxNames, true)) {
                return 'Unknown sound cue: '.$name.'.';
            }
            if (! isset($cue['at_s']) || ! is_numeric($cue['at_s'])) {
                return 'Sound cue '.$name.' is missing at_s.';
            }
        }

        if (is_string($scene['overlay'] ?? null) && $scene['overlay'] !== '' && ! str_contains($code, $scene['overlay'])) {
            return 'Overlay is set to "'.$scene['overlay'].'" but the scene code never draws it.';
        }

        return null;
    }

    public function firstPalette(string $code): ?string
    {
        if (preg_match("/ctx\.palette\(\s*['\"]([a-z0-9_]+)['\"]\s*\)/", $code, $match)) {
            return $match[1];
        }

        return null;
    }
}
