<?php

require __DIR__.'/../vendor/autoload.php';

use Symfony\Component\Process\Process;

$node = 'node';
$script = dirname(__DIR__).DIRECTORY_SEPARATOR.'renderer'.DIRECTORY_SEPARATOR.'render-film.mjs';

function report(string $label, Process $process): void
{
    echo $label.'_exit='.$process->getExitCode()."\n";
    $out = trim($process->getOutput());
    $err = trim($process->getErrorOutput());
    echo $label.'_out='.($out === '' ? '' : strtok($out, "\n"))."\n";
    echo $label.'_err='.($err === '' ? '' : strtok($err, "\n"))."\n";
}

$plain = new Process([$node, '-e', 'process.stdout.write("ok")']);
$plain->setTimeout(20);
$plain->run();
report('plain', $plain);

$stripped = new Process(
    [$node, '-e', 'process.stdout.write(process.env.SystemRoot || "root-missing")'],
    null,
    ['SystemRoot' => '', 'SYSTEMROOT' => '', 'WINDIR' => '']
);
$stripped->setTimeout(20);
$stripped->run();
report('stripped', $stripped);

$film = new Process([
    $node,
    $script,
    '--document', 'D:\\JSON CUT\\stickreel-studio\\storage\\app\\private\\render-jobs\\missing.json',
    '--map', 'D:\\JSON CUT\\stickreel-studio\\storage\\app\\private\\render-jobs\\missing-map.json',
    '--cache', 'D:\\JSON CUT\\stickreel-studio\\storage\\app\\private\\render-cache',
    '--runtime', 'D:\\JSON CUT\\stickreel-studio\\resources\\js\\runtime\\componentApi.js',
    '--ffmpeg', 'C:\\ffmpeg\\ffmpeg-9.0.2-essentials_build\\bin\\ffmpeg.exe',
    '--fps', '15',
]);
$film->setTimeout(20);
$film->run();
report('film', $film);
