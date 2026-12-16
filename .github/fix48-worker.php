<?php
// fix-48 stress worker (not for upstream): stands for a test of another suite using tempnam('sf_…') in a loop.
$end = time() + 3000;
while (time() < $end && !file_exists(__DIR__.'/fix48-stop')) {
    if ($f = @tempnam(sys_get_temp_dir(), 'sf_other_')) {
        @unlink($f);
    }
}
