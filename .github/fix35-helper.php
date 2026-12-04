<?php
// fix-35 repro helper (not for upstream): stands for tests of other suites calling tempnam('sf_…') in parallel.
// For each target path read on STDIN, call tempnam() and keep every file it creates, so that each call must
// hand out a new name: it reaches the target in at most 65535 calls if the target name is free.
while (false !== $target = fgets(\STDIN)) {
    $target = trim($target);
    $start = microtime(true);
    $kept = [];
    $name = null;
    for ($calls = 1; $calls <= 70000; ++$calls) {
        $name = @tempnam(sys_get_temp_dir(), 'sf_other_');
        if (false === $name || $name === $target || !str_starts_with(basename($name), 'sf_')) {
            break;
        }
        $kept[] = $name;
    }
    foreach ($kept as $f) {
        @unlink($f);
    }
    printf("%s %s after %d calls in %.1fs\n", $name === $target ? 'GOT' : 'MISS', $name, $calls, microtime(true) - $start);
}
