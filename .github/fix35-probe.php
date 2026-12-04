<?php
// fix-35 probe (not for upstream): does tempnam() hand out a name that was just freed?
$t = sys_get_temp_dir();
$n = (int) ($argv[1] ?? 2000);
$same = 0;
for ($i = 0; $i < $n; ++$i) {
    $a = tempnam($t, 'sf_translation_');
    unlink($a);
    $b = tempnam($t, 'sf_other_');
    if ($a === $b) {
        ++$same;
    }
    unlink($b);
}
echo 'sample: ', $a, ' ', $b, "\n";
echo "PROBE RESULT: same name after unlink $same / $n\n";
