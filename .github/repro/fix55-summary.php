<?php

// fix-55 CI repro (not for upstream)
$c = $s = [];
foreach (file($argv[1]) ?: [] as $line) {
    if ($r = json_decode($line, true)) {
        'client' === $r['side'] ? $c[] = $r : $s[] = $r;
    }
}
usort($c, static fn ($a, $b) => $b['total'] <=> $a['total']);
foreach (array_slice($c, 0, 12) as $r) {
    printf("%s total %.3f read %d error %s\n", $r['path'], $r['total'], $r['length'], $r['error'] ?? '-');
    foreach ($r['fopen'] as [$u, $a, $b]) {
        printf("   fopen %s at +%.3f took %.3f\n", $u, $a - $r['t0'], $b - $a);
    }
    foreach ($s as $q) {
        if ($q['end'] >= $r['t0'] - 1 && $q['recv'] <= $r['t0'] + $r['total'] + 31) {
            printf("   server %s recv %+.3f start %+.3f end %+.3f aborted %d\n", $q['uri'], $q['recv'] - $r['t0'], $q['start'] - $r['t0'], $q['end'] - $r['t0'], $q['aborted']);
        }
    }
    if ($r['error']) {
        printf("   running %d retry %s in %.3f\n%s\n", $r['server_running'], $r['retry'], $r['retry_s'], $r['server_log']);
    }
}
$over = static fn ($p, $x) => count(array_filter($c, static fn ($r) => $r['path'] === $p && $r['total'] > $x));
foreach (['/body', '/chunked'] as $p) {
    $n = count(array_filter($c, static fn ($r) => $r['path'] === $p));
    printf("FIX55 RESULT %s: %d samples, >0.1 s: %d, >0.5 s: %d, >1 s: %d, >2 s: %d, errors: %d\n", $p, $n, $over($p, .1), $over($p, .5), $over($p, 1), $over($p, 2), count(array_filter($c, static fn ($r) => $r['path'] === $p && $r['error'])));
}
