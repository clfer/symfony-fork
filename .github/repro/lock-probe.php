<?php
// Times PdoStore::putOffExpiration() on SQLite, per durability setting, while the real test suite runs beside it.
require getcwd().'/vendor/autoload.php';

use Symfony\Component\Lock\Key;
use Symfony\Component\Lock\Store\PdoStore;

[, $stopFile, $maxSeconds] = $argv;
$variants = [
    'file-default' => [],
    'file-sync-off' => ['PRAGMA synchronous = OFF'],
    'file-sync-off-journal-memory' => ['PRAGMA synchronous = OFF', 'PRAGMA journal_mode = MEMORY'],
    'memory' => null,
];
$files = $times = [];
foreach ($variants as $name => $pragmas) {
    $files[$name] = null === $pragmas ? ':memory:' : tempnam(sys_get_temp_dir(), 'sf_sqlite_lock');
    $times[$name] = [];
}
$end = microtime(true) + (int) $maxSeconds;
$i = 0;
while (microtime(true) < $end && !is_file($stopFile)) {
    $names = array_keys($variants);
    shuffle($names);
    foreach ($names as $name) {
        $pdo = new PDO('sqlite:'.$files[$name]);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        foreach ($variants[$name] ?? [] as $sql) {
            $pdo->exec($sql);
        }
        $store = new PdoStore($pdo);
        $key = new Key('probe'.$i);
        $store->save($key);
        $start = hrtime(true);
        $store->putOffExpiration($key, 300);
        $ms = (hrtime(true) - $start) / 1e6;
        $times[$name][] = $ms;
        if ($ms > 500) {
            printf("SLOW %s %s %.0f ms\n", date('H:i:s'), $name, $ms);
        }
        $store->delete($key);
        $pdo = $store = null;
        usleep(5000);
    }
    ++$i;
}
foreach ($times as $name => $t) {
    sort($t);
    $n = count($t);
    printf("PROBE %-30s n=%d p50=%.2f p99=%.2f p99.9=%.2f max=%.0f ms over500=%d over1000=%d over2000=%d\n", $name, $n, $t[intdiv($n, 2)], $t[(int) ($n * .99)], $t[(int) ($n * .999)], $t[$n - 1], count(array_filter($t, fn ($v) => $v > 500)), count(array_filter($t, fn ($v) => $v > 1000)), count(array_filter($t, fn ($v) => $v > 2000)));
}
