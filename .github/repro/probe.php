<?php
// Duration of usleep() on two clocks; argv: label, seconds per asked duration
[, $label, $budget] = $argv;
foreach ([50, 200] as $ms) {
    $h = $m = [];
    $end = hrtime(true) + $budget * 1E9;
    while (hrtime(true) < $end) {
        usleep(random_int(0, 3000)); // random start within the clock tick
        $t = microtime(true); $s = hrtime(true);
        usleep($ms * 1000);
        $h[] = (hrtime(true) - $s) / 1E6; $m[] = (microtime(true) - $t) * 1000;
    }
    $n = count($h); $c = fn ($a, $x) => count(array_filter($a, fn ($v) => $v < $x));
    $early = [$c($h, $ms), $c($h, .8 * $ms), $c($m, .8 * $ms)];
    sort($h); sort($m);
    printf("PROBE %s asked=%d n=%d hrtime min=%.2f p10=%.2f median=%.2f max=%.2f | microtime min=%.2f | below asked=%d, below 80%%: hrtime=%d microtime=%d\n", $label, $ms, $n, $h[0], $h[intdiv($n, 10)], $h[intdiv($n, 2)], $h[$n - 1], $m[0], ...$early);
}
