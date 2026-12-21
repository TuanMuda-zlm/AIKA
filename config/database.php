<?php
declare(strict_types=1);

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'aika_albarokah');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

if (!function_exists('db')) {
    function db(): PDO
    {
        static $pdo = null;
        if ($pdo instanceof PDO) {
            return $pdo;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            DB_HOST,
            DB_PORT,
            DB_NAME
        );

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die(
                '<div style="font-family:sans-serif;max-width:640px;margin:48px auto;padding:24px;border:1px solid #e2e8e5;border-radius:12px;background:#fff;">'
                . '<h2 style="color:#0F382C;margin-top:0;">Koneksi Database Gagal</h2>'
                . '<p style="color:#1E2925;">Pastikan MySQL Laragon aktif dan database <code>' . htmlspecialchars(DB_NAME) . '</code> sudah di-import dari <code>database/schema.sql</code>.</p>'
                . '<pre style="background:#f8faf9;padding:12px;border-radius:8px;overflow:auto;font-size:12px;color:#ba2525;">'
                . htmlspecialchars($e->getMessage())
                . '</pre></div>'
            );
        }

        return $pdo;
    }
}
