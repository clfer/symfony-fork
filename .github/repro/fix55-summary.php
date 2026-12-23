<?php

// fix-55-82 CI repro (not for upstream)
$c = $s = [];
foreach (file($argv[1]) ?: [] as $line) {
    if ($r = json_decode($line, true)) {
        'client' === $r['side'] ? $c[substr(strrchr($r['test'], '\\'), 1)][] = $r : $s[] = $r;
    }
}
$f = static fn ($v) => null === $v ? '-' : sprintf('%.3f', $v);
foreach ($c as $test => $rows) {
    usort($rows, static fn ($a, $b) => $b['total'] <=> $a['total']);
    $o = static fn ($x) => count(array_filter($rows, static fn ($r) => $r['total'] > $x));
    printf("FIX55 RESULT %s: %d samples, median %.3f, >1: %d, >2: %d, >5: %d, >10: %d, >20: %d, max %.3f, errors %d\n", $test, count($rows), $rows[intdiv(count($rows), 2)]['total'], $o(1), $o(2), $o(5), $o(10), $o(20), $rows[0]['total'], count(array_filter($rows, static fn ($r) => $r['error'])));
    foreach (array_slice($rows, 0, 4) as $r) {
        $recv = array_filter($s, static fn ($q) => $q['recv'] >= $r['t0'] - .05 && $q['recv'] <= $r['t0'] + $r['total'] + .05);
        printf("   total %.3f dns %s connect %s ttfb %s server received %s %s\n", $r['total'], $f($r['dns']), $f($r['connect']), $f($r['ttfb']), implode(' ', array_map(static fn ($q) => sprintf('%s@+%.3f', $q['uri'], $q['recv'] - $r['t0']), $recv)) ?: '-', $r['error']);
    }
}
