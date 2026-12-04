<?php
// fix-35 probe (not for upstream): does tempnam() in another process hand out a name this process just freed?
$t = sys_get_temp_dir();
$n = (int) ($argv[1] ?? 200);
$helper = proc_open([\PHP_BINARY, '-r', 'while (false !== fgets(STDIN)) { echo tempnam(sys_get_temp_dir(), "sf_other_"), "\n"; }'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w']], $pipes);
foreach (['same process' => false, 'other process' => true] as $label => $cross) {
    $same = 0;
    for ($i = 0; $i < $n; ++$i) {
        usleep(20000); // like a test suite: calls spaced by more than one clock tick
        $a = tempnam($t, 'sf_translation_');
        unlink($a);
        if ($cross) {
            fwrite($pipes[0], "go\n");
            $b = trim(fgets($pipes[1]));
        } else {
            $b = tempnam($t, 'sf_other_');
        }
        if ($a === $b) {
            ++$same;
        }
        @unlink($b);
    }
    echo "sample ($label): $a $b\n";
    echo "PROBE RESULT ($label): same name $same / $n\n";
}
