<?php
declare(strict_types=1);
// PHP-Testserver: vorhandene Dateien (CSS, Schriften ...) direkt ausliefern.
if (PHP_SAPI === 'cli-server') {
    $f = __DIR__ . rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if (is_file($f) && !str_ends_with($f, '.php') && !str_contains($f, '/.')) {
        return false;
    }
    $_SERVER['SCRIPT_NAME'] = '/index.php';
}
require __DIR__ . '/../app/core.php';
run();
