<?php
// fix-35 stress (not for upstream): the Translation command tests' setUp() pattern in a loop, alone or in parallel.
// usage: php fix35-stress.php master <workers> <iterations> [<plain tempnam users>]
//        php fix35-stress.php worker|plain <iterations> <id>
require dirname(__DIR__).'/vendor/autoload.php';

use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;

$mode = $argv[1];
if ('master' === $mode) {
    [, , $workers, $n] = $argv;
    $plain = (int) ($argv[4] ?? 0);
    $procs = [];
    for ($i = 0; $i < $workers + $plain; ++$i) {
        $procs[] = proc_open([\PHP_BINARY, __FILE__, $i < $workers ? 'worker' : 'plain', $n, $i], [1 => ['pipe', 'w']], $pipes[$i]);
    }
    $fail = 0;
    $iter = 0;
    foreach ($procs as $i => $p) {
        $out = stream_get_contents($pipes[$i][1]);
        proc_close($p);
        foreach (explode("\n", trim($out)) as $line) {
            if (str_starts_with($line, 'FAIL')) {
                if (++$fail <= 10) {
                    echo "$line\n";
                }
            } elseif (str_starts_with($line, 'DONE')) {
                $iter += (int) substr($line, 5);
            }
        }
    }
    echo "STRESS RESULT ($workers workers, $plain plain tempnam users): $fail failures / $iter setUps\n";
    exit;
}

[, , $n, $id] = $argv;
$fs = new Filesystem();
$t = sys_get_temp_dir();
for ($i = 0; $i < $n; ++$i) {
    if ('plain' === $mode) {
        $f = tempnam($t, 'sf_other_');
        usleep(2000);
        @unlink($f);
        continue;
    }
    $dir = tempnam($t, 'sf_translation_');
    $fs->remove($dir);
    try {
        $fs->mkdir($dir.'/translations');
        $fs->mkdir($dir.'/templates');
    } catch (IOException $e) {
        clearstatcache();
        printf("FAIL w%s it%d: %s | after: exists=%d file=%d dir=%d\n", $id, $i, $e->getMessage(), file_exists($dir), is_file($dir), is_dir($dir));
    }
    try {
        $fs->remove($dir);
    } catch (IOException $e) {
        printf("FAIL-teardown w%s it%d: %s\n", $id, $i, $e->getMessage());
    }
}
echo "DONE $n\n";
