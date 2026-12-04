<?php
// fix-35 probe (not for upstream): does tempnam() in another process hand out a name this process just freed?
$helper = proc_open([\PHP_BINARY, __DIR__.'/fix35-helper.php'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w']], $pipes);
$n = (int) ($argv[1] ?? 20);
$got = 0;
for ($i = 0; $i < $n; ++$i) {
    $a = tempnam(sys_get_temp_dir(), 'sf_translation_');
    unlink($a);
    fwrite($pipes[0], "$a\n");
    $r = trim(fgets($pipes[1]));
    echo "$a -> $r\n";
    $got += str_starts_with($r, 'GOT');
    @unlink($a);
}
echo "PROBE RESULT: other process got the freed name $got / $n\n";
