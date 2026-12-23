<?php

// fix-55 CI repro (not for upstream)
$r = [];
foreach (file($argv[1]) ?: [] as $line) {
    if ($c = json_decode($line, true)) {
        $r[parse_url($c['url'], \PHP_URL_PATH)][] = $c['fopen'];
    }
}
foreach ($r as $path => $t) {
    rsort($t);
    $o = static fn ($x) => count(array_filter($t, static fn ($v) => $v > $x));
    printf("FIX55 RESULT %s: %d samples, median %.3f, >0.5: %d, >0.9: %d, >2: %d, >5: %d, >10: %d; top %s\n", $path, count($t), $t[intdiv(count($t), 2)], $o(.5), $o(.9), $o(2), $o(5), $o(10), implode(' ', array_map(static fn ($v) => sprintf('%.2f', $v), array_slice($t, 0, 10))));
}
