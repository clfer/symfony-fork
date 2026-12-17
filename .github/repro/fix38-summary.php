<?php

// fix-38 CI repro (not for upstream): joins the client and server timings of testPauseReplace and the load counters.
// Usage: php fix38-summary.php fix38.jsonl [counters.csv]

$client = [];
$server = [];
$requests = 0;
foreach (file($argv[1]) ?: [] as $line) {
    if (!$r = json_decode($line, true)) {
        continue;
    }
    if ('client' === $r['side']) {
        $client[] = $r;
    } else {
        ++$requests;
        if (preg_match('/fix38=([^&]+)/', $r['uri'], $m)) {
            $server[$m[1]] = $r;
        }
    }
}

$counters = [];
if (isset($argv[2]) && is_file($argv[2])) {
    foreach (file($argv[2]) as $line) {
        $c = str_getcsv(trim($line, "\xEF\xBB\xBF\r\n"));
        if (5 === count($c) && is_numeric($c[0])) {
            $counters[] = array_map('floatval', $c);
        }
    }
}

$f = static fn ($v) => null === $v ? '   -  ' : sprintf('%6.3f', $v);

$rows = [];
$clockSkew = 0;
foreach ($client as $c) {
    $s = $server[$c['id']] ?? null;
    $open = null !== $c['open_at_s'] ? $c['t0'] + $c['open_at_s'] : null;
    $end = $c['t0'] + $c['window_wall_s'];
    $cpu = $queue = $disk = null;
    foreach ($counters as [$t, $p, $q, , $d]) {
        if ($t >= $c['t0'] - 1 && $t <= $end + 1) {
            $cpu = max($cpu ?? 0, $p);
            $queue = max($queue ?? 0, $q);
            $disk = max($disk ?? 0, $d);
        }
    }
    if (abs($c['window_wall_s'] - $c['window_hr_s']) > 0.05) {
        ++$clockSkew;
    }
    $rows[] = [
        'id' => $c['id'],
        'hr' => $c['window_hr_s'],
        'wall' => $c['window_wall_s'],
        'open_at' => $c['open_at_s'],
        'dns' => $c['namelookup_s'],
        'connect' => $c['connect_s'],
        'srv_recv' => $s && $open ? $s['request_time'] - $open : null,
        'srv_lag' => $s ? $s['script_start'] - $s['request_time'] : null,
        'srv_script' => $s ? $s['script_end'] - $s['script_start'] : null,
        'ttfb' => $c['starttransfer_s'],
        'total' => $c['total_s'],
        'after' => null !== $c['open_at_s'] && null !== $c['total_s'] ? $c['window_wall_s'] - $c['open_at_s'] - $c['total_s'] : null,
        'cpu' => $cpu,
        'queue' => $queue,
        'disk' => $disk,
    ];
}

usort($rows, static fn ($a, $b) => $b['hr'] <=> $a['hr']);
$n = count($rows);
$over = static fn ($x) => count(array_filter($rows, static fn ($r) => $r['hr'] > $x));

echo "Columns (s): hr/wall = measured window (hrtime/microtime), open_at = client opens the connection (after the 0.5 s pause),\n";
echo "dns/connect/ttfb/total = NativeResponse info from open, srv_recv = open -> server REQUEST_TIME_FLOAT, srv_lag = REQUEST_TIME_FLOAT -> script start,\n";
echo "srv_script = script run, after = window end - (open_at + total); cpu/queue/disk = max of the 1 s counters over the window\n";
printf("%-44s %6s %6s %6s %6s %6s %6s %6s %6s %6s %6s %6s %5s %5s %5s\n", 'id', 'hr', 'wall', 'open', 'dns', 'conn', 'srvrcv', 'srvlag', 'script', 'ttfb', 'total', 'after', 'cpu', 'queue', 'disk');
foreach (array_slice($rows, 0, 25) as $r) {
    printf("%-44s %s %s %s %s %s %s %s %s %s %s %s %5s %5s %5s\n", $r['id'], $f($r['hr']), $f($r['wall']), $f($r['open_at']), $f($r['dns']), $f($r['connect']), $f($r['srv_recv']), $f($r['srv_lag']), $f($r['srv_script']), $f($r['ttfb']), $f($r['total']), $f($r['after']), $r['cpu'] ?? '-', $r['queue'] ?? '-', $r['disk'] ?? '-');
}

$median = $n ? $rows[intdiv($n, 2)]['hr'] : 0;
printf("FIX38 RESULT: %d samples, median %.3f s, max %.3f s, >1 s: %d, >2 s: %d, >5 s: %d, wall/hr differ by >50 ms: %d, server requests logged: %d, counter samples: %d\n",
    $n, $median, $rows[0]['hr'] ?? 0, $over(1), $over(2), $over(5), $clockSkew, $requests, count($counters));
