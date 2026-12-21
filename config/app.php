<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';

define('APP_NAME', 'AIKA Al Barokah');
define('APP_FULL_NAME', 'Asisten Informasi Kepesantrenan Al Barokah');
define('APP_VERSION', 'v2.4-ilmiah');
define('APP_PERIOD', 'T.A. 2026/2027 • Semester Ganjil');
define('APP_ROOT', dirname(__DIR__));
define('STORAGE_CORPUS_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'corpus');

date_default_timezone_set('Asia/Jakarta');

if (!function_exists('base_url')) {
    function base_url(): string
    {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        return $dir === '' ? '' : $dir;
    }
}

if (!function_exists('url')) {
    function url(string $path = '/'): string
    {
        $path = '/' . ltrim($path, '/');
        return base_url() . $path;
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        $prefix = (getenv('RAILWAY_ENVIRONMENT') || getenv('DB_HOST')) ? '/assets/' : '/public/assets/';
        return base_url() . $prefix . ltrim($path, '/');
    }
}
