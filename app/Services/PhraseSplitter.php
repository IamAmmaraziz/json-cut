<?php

namespace App\Services;

class PhraseSplitter
{
    /**
     * @return list<string>
     */
    public function split(string $script): array
    {
        $script = trim(str_replace(["\r\n", "\r"], "\n", $script));
        $script = preg_replace("/[ \t]+/", ' ', $script) ?? $script;
        $paragraphs = preg_split("/\n+/", $script) ?: [];
        $phrases = [];

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }
            foreach ($this->sentences($paragraph) as $sentence) {
                foreach ($this->clauses($sentence) as $clause) {
                    foreach ($this->byLength($clause) as $piece) {
                        $piece = trim($piece);
                        if ($piece !== '') {
                            $phrases[] = $piece;
                        }
                    }
                }
            }
        }

        return array_values($this->mergeTiny($phrases));
    }

    public function words(string $text): int
    {
        preg_match_all("/[A-Za-z0-9']+/", $text, $matches);

        return count($matches[0]);
    }

    /**
     * @return list<string>
     */
    private function sentences(string $paragraph): array
    {
        preg_match_all('/[^.!?\n]+[.!?]?/u', $paragraph, $matches);
        $sentences = array_map('trim', $matches[0] ?? []);

        return array_values(array_filter($sentences, fn ($sentence) => $sentence !== ''));
    }

    /**
     * @return list<string>
     */
    private function clauses(string $sentence): array
    {
        if ($this->words($sentence) <= 18 || ! str_contains($sentence, ',')) {
            return [$sentence];
        }

        $parts = preg_split('/,\s*/', $sentence) ?: [$sentence];
        $clauses = [];
        $buffer = '';
        foreach ($parts as $index => $part) {
            $piece = trim($part);
            if ($piece === '') {
                continue;
            }
            $buffer = $buffer === '' ? $piece : $buffer.', '.$piece;
            $last = $index === count($parts) - 1;
            if ($this->words($buffer) >= 8 || $last) {
                $clauses[] = $buffer;
                $buffer = '';
            }
        }

        return $clauses === [] ? [$sentence] : $clauses;
    }

    /**
     * @return list<string>
     */
    private function byLength(string $clause): array
    {
        $words = preg_split("/\s+/", trim($clause)) ?: [];
        if (count($words) <= 22) {
            return [$clause];
        }

        $pieces = [];
        for ($i = 0; $i < count($words); $i += 12) {
            $pieces[] = implode(' ', array_slice($words, $i, 12));
        }

        return $pieces;
    }

    /**
     * @param  list<string>  $phrases
     * @return list<string>
     */
    private function mergeTiny(array $phrases): array
    {
        $merged = [];
        foreach ($phrases as $phrase) {
            if ($merged !== [] && $this->words($phrase) < 3) {
                $merged[count($merged) - 1] .= ' '.$phrase;
                continue;
            }
            if ($merged === [] && $this->words($phrase) < 3) {
                $merged[] = $phrase;
                continue;
            }
            $merged[] = $phrase;
        }

        if (count($merged) >= 2 && $this->words($merged[0]) < 3) {
            $merged[1] = $merged[0].' '.$merged[1];
            array_shift($merged);
        }

        return $merged;
    }
}
