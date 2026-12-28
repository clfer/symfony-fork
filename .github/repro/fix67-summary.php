<?php

// fix-67 CI repro (not for upstream): splits the measured window of testDestruct into its phases.
// Usage: php fix67-summary.php fix67.jsonl [counters.csv]

$client = $server = [];
foreach (file($argv[1]) ?: [] as $line) {
    if (!$r = json_decode($line, true)) {
        continue;
    }
    if ('client' === $r['side']) {
        $client[] = $r;
    } else {
        $server[] = $r;
    }
}
$counters = [];
if (isset($argv[2]) && is_file($argv[2])) {
    foreach (file($argv[2]) as $line) {
        $c = str_getcsv(trim($line, "\xEF\xBB\xBF\r\n"), ',', '"', '');
        if (5 === count($c) && is_numeric($c[0])) {
            $counters[] = array_map('floatval', $c);
        }
    }
}
$f = static fn ($v) => null === $v ? '   -  ' : sprintf('%6.3f', $v);
$rows = [];
foreach ($client as $c) {
    $s = null;
    foreach ($server as $r) {
        if (isset($r['first_byte']) && str_contains($r['uri'], $c['id'])) {
            $s = $r;
        }
    }
    $cpu = $queue = null;
    foreach ($counters as [$t, $p, $q]) {
        if ($t >= $c['t0'] - 1 && $t <= $c['end'] + 1) {
            $cpu = max($cpu ?? 0, $p);
            $queue = max($queue ?? 0, $q);
        }
    }
    $rows[] = [$c['id'], $c['hr'], $c['wall'], $c['dns'], $c['connect'], $s ? $s['request_time'] - $c['t0'] : null, $s ? $s['first_byte'] - $s['request_time'] - 1 : null, $s ? $c['end'] - $s['first_byte'] : null, $cpu, $queue];
}
usort($rows, static fn ($a, $b) => $b[1] <=> $a[1]);
echo "hr/wall = measured window, dns/connect = client info, to_srv = window start -> request received by the server,\n";
echo "srv_late = server time over its sleep(1) before the first byte, to_cli = first byte -> window end; cpu/queue = max over the window\n";
printf("%-42s %6s %6s %6s %6s %6s %6s %6s %5s %5s\n", 'id', 'hr', 'wall', 'dns', 'conn', 'to_srv', 'srvlat', 'to_cli', 'cpu', 'queue');
foreach (array_slice($rows, 0, 30) as $r) {
    printf("%-42s %s %s %s %s %s %s %s %5s %5s\n", $r[0], $f($r[1]), $f($r[2]), $f($r[3]), $f($r[4]), $f($r[5]), $f($r[6]), $f($r[7]), $r[8] ?? '-', $r[9] ?? '-');
}
$by = [];
foreach ($rows as $r) {
    $by[strtok($r[0], '-')][] = $r[1];
}
foreach ($by as $class => $v) {
    sort($v);
    printf("FIX67 RESULT %s: %d samples, median %.3f, max %.3f, >2 s: %d, >4 s: %d, >10 s: %d, counter samples: %d\n", $class, count($v), $v[intdiv(count($v), 2)], end($v), count(array_filter($v, static fn ($x) => $x > 2)), count(array_filter($v, static fn ($x) => $x > 4)), count(array_filter($v, static fn ($x) => $x > 10)), count($counters));
}
