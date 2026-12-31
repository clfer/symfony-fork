<?php
// Splits the duration that testPauseBeforeTheRequestIsSent() measures: sending late, then waiting for the server.
require getcwd().'/vendor/autoload.php';
use Symfony\Component\HttpClient\NativeHttpClient;
use Symfony\Contracts\HttpClient\Test\TestHttpServer;
[, $label, $seconds] = $argv;
TestHttpServer::start(8957);
$c = new NativeHttpClient();
$rows = []; $end = hrtime(true) / 1E9 + $seconds; $start = hrtime(true) / 1E9;
while (hrtime(true) / 1E9 < $end) {
    $group = [];
    for ($i = 0; $i < 5; ++$i) {
        $GLOBALS['sleeps'] = [];
        $w = microtime(true); $t = hrtime(true);
        try {
            $r = $c->request('GET', 'http://localhost:8957/');
            $r->getInfo('pause_handler')(0.1);
            $r->getStatusCode();
        } catch (\Throwable $e) { echo "$label error ", $e->getMessage(), "\n"; continue; }
        $total = (hrtime(true) - $t) / 1E9;
        $sent = $r->getInfo('start_time') - $w;
        $a = hrtime(true); $s = stream_socket_client('tcp://127.0.0.1:8957'); $connect = (hrtime(true) - $a) / 1E9;
        $a = hrtime(true); fwrite($s, "GET / HTTP/1.0\r\nHost: localhost\r\n\r\n"); fgets($s); $answer = (hrtime(true) - $a) / 1E9; fclose($s);
        if ($sent > 0.3) {
            printf("$label LATE sent %.4f sleeps asked>got: %s\n", $sent, implode(' ', array_map(fn ($x) => sprintf('%.5f>%.4f', ...$x), array_slice($GLOBALS['sleeps'], -6))));
        }
        $group[] = $row = [$total, $sent, $r->getInfo('pretransfer_time'), $connect, $answer, hrtime(true) / 1E9 - $start];
        $rows[] = $row;
    }
    if ($group && min(array_column($group, 0)) > 0.4) {
        foreach ($group as $g) { vprintf("$label SLOW total %.3f sent %.3f open %.3f | raw connect %.3f answer %.3f at %.0f s\n", $g); }
        echo "$label ---\n";
    }
}
foreach (['total', 'sent', 'open', 'connect', 'answer'] as $k => $name) {
    $v = array_column($rows, $k); sort($v); $n = count($v);
    printf("$label RESULT %-7s n=%d min %.4f med %.4f p90 %.4f p99 %.4f max %.4f\n", $name, $n, $v[0], $v[$n >> 1], $v[(int) ($n * .9)], $v[(int) ($n * .99)], $v[$n - 1]);
}
printf("$label RESULT sent more than 0.9 s late: %d; 0.1 s late: %d\n", count(array_filter($rows, fn ($r) => $r[1] > 1.0)), count(array_filter($rows, fn ($r) => $r[1] > 0.2)));
