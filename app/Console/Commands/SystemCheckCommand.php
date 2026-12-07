<?php

namespace App\Console\Commands;

use App\Services\SystemCheck;
use Illuminate\Console\Command;

class SystemCheckCommand extends Command
{
    protected $signature = 'stickreel:check';

    protected $description = 'Prove Laravel, the database, the queue, FFmpeg, Node, and headless Chromium';

    public function handle(SystemCheck $check): int
    {
        $this->line('StickReel system check');
        $failed = false;
        foreach ($check->run() as $row) {
            $mark = $row['ok'] ? 'OK  ' : 'FAIL';
            $this->line($mark.'  '.$row['name'].' — '.$row['detail']);
            $failed = $failed || ! $row['ok'];
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
