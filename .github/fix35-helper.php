<?php
// fix-35 repro helper (not for upstream): stands for a test of another suite calling tempnam('sf_…').
// For each target name read on STDIN, call tempnam() until it hands out that name (keep that file) or 5 s pass.
while (false !== $target = fgets(\STDIN)) {
    $target = trim($target);
    $start = microtime(true);
    $calls = 0;
    do {
        ++$calls;
        $name = tempnam(sys_get_temp_dir(), 'sf_other_');
        if ($name === $target) {
            break;
        }
        unlink($name);
    } while (microtime(true) - $start < 5);
    printf("%s %s %d %.3f\n", $name === $target ? 'GOT' : 'MISS', $name, $calls, microtime(true) - $start);
}
