<?php

declare(strict_types=1);

use Orbiit\Router\Router;
use Orbiit\Tests\Controllers\AssetsController;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$autoload = require dirname(__DIR__) . '/vendor/autoload.php';
$mode = $argv[1] ?? 'strict';
if (!in_array($mode, ['strict', 'legacy'], true)) {
    exit("Usage: php benchmarks/router.php [strict|legacy] [reference-src]\n");
}
if (isset($argv[2])) {
    $autoload->setPsr4('Orbiit\\Router\\', $argv[2]);
}

function measure(string $label, Closure $work): void
{
    for ($i = 0; $i < 1000; ++$i) {
        $work();
    }
    $times = [];
    for ($i = 0; $i < 10000; ++$i) {
        $start = hrtime(true);
        $work();
        $times[] = (hrtime(true) - $start) / 1000;
    }
    sort($times, SORT_NUMERIC);
    printf("%-20s p50 %7.2f µs   p95 %7.2f µs\n", $label, $times[4999], $times[9499]);
}

$load = static function () use ($mode): Router {
    $router = $mode === 'strict' ? new Router(strictRouting: true) : new Router();
    $router->loadController(AssetsController::class);
    return $router;
};
$router = $load();
if ($router->dispatch('/api/assets/184', 'GET') !== 184) {
    throw new RuntimeException('Unexpected dispatch result');
}

printf("PHP %s · %s · 8 routes · 10000 samples\n", PHP_VERSION, $mode);
measure('GET static', static fn() => $router->dispatch('/api/health', 'GET'));
measure('GET dynamic', static fn() => $router->dispatch('/api/assets/184', 'GET'));
measure('load + GET dynamic', static fn() => $load()->dispatch('/api/assets/184', 'GET'));
