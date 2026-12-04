<?php
// fix-35 stress (not for upstream): the Translation command tests' setUp() pattern in a loop, alone or in parallel.
// usage: php fix35-stress.php master <old workers> <fixed workers> <iterations> <plain tempnam users>
//        php fix35-stress.php worker|fixed|plain <iterations> <id>
require dirname(__DIR__).'/vendor/autoload.php';

use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;

$mode = $argv[1];
if ('master' === $mode) {
    [, , $old, $fixed, $n, $plain] = $argv;
    $procs = $modes = [];
    foreach (['worker' => $old, 'fixed' => $fixed, 'plain' => $plain] as $m => $count) {
        for ($i = 0; $i < $count; ++$i) {
            $k = \count($procs);
            $modes[$k] = $m;
            $procs[$k] = proc_open([\PHP_BINARY, __FILE__, $m, $n, $k], [1 => ['pipe', 'w']], $pipes[$k]);
        }
    }
    $fail = ['worker' => 0, 'fixed' => 0];
    $iter = ['worker' => 0, 'fixed' => 0];
    foreach ($procs as $k => $p) {
        $out = stream_get_contents($pipes[$k][1]);
        proc_close($p);
        if ('plain' === $modes[$k]) {
            continue;
        }
        foreach (explode("\n", trim($out)) as $line) {
            if (str_starts_with($line, 'FAIL')) {
                if (++$fail[$modes[$k]] <= 3) {
                    echo "{$modes[$k]} $line\n";
                }
            } elseif (str_starts_with($line, 'DONE')) {
                $iter[$modes[$k]] += (int) substr($line, 5);
            }
        }
    }
    echo "STRESS RESULT old pattern (tempnam+remove+mkdir, $old workers): {$fail['worker']} failures / {$iter['worker']} setUps\n";
    echo "STRESS RESULT fixed pattern (stable dir per test file, $fixed workers): {$fail['fixed']} failures / {$iter['fixed']} setUps\n";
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
    $dir = 'fixed' === $mode ? $t.'/sf_translation_'.hash('xxh32', __FILE__.$id) : tempnam($t, 'sf_translation_');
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
