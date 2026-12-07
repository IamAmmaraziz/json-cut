<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;

class Binary
{
    public function mustExist(string $path, string $label): void
    {
        if ($path === 'node' || $path === 'php') {
            return;
        }
        if (! is_file($path)) {
            throw new \RuntimeException($label.' was not found at '.$path);
        }
    }

    /**
     * @param  list<string>  $command
     */
    public function run(array $command, int $timeout = 120, ?string $cwd = null): string
    {
        $pending = Process::timeout($timeout);
        if ($cwd !== null) {
            $pending = $pending->path($cwd);
        }
        $result = $pending->run($command);
        if (! $result->successful()) {
            throw new \RuntimeException(
                "Command failed (".$result->exitCode()."): ".implode(' ', $command)."\n".$result->errorOutput().$result->output()
            );
        }

        return $result->output();
    }

    public function versionLine(string $binary, array $args = ['-version']): string
    {
        $output = $this->run([$binary, ...$args], 30);

        return trim(strtok($output, "\n") ?: $output);
    }
}
