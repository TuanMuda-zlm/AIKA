<?php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = urldecode($uri);

// Cek apakah file statis ada di root atau di dalam folder public/
$candidates = [
    __DIR__ . $uri,
    __DIR__ . '/public' . $uri,
];

foreach ($candidates as $file) {
    if ($uri !== '/' && is_file($file)) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $mimeTypes = [
            'css'  => 'text/css',
            'js'   => 'application/javascript',
            'svg'  => 'image/svg+xml',
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif'  => 'image/gif',
            'webp' => 'image/webp',
            'ico'  => 'image/x-icon',
            'woff' => 'font/woff',
            'woff2'=> 'font/woff2',
            'ttf'  => 'font/ttf',
            'json' => 'application/json',
            'pdf'  => 'application/pdf',
        ];
        if (isset($mimeTypes[$ext])) {
            header('Content-Type: ' . $mimeTypes[$ext]);
            readfile($file);
            exit;
        }
        return false;
    }
}

// Selain file statis, jalankan index.php
if (is_file(__DIR__ . '/index.php')) {
    require __DIR__ . '/index.php';
} elseif (is_file(__DIR__ . '/public/index.php')) {
    require __DIR__ . '/public/index.php';
} else {
    http_response_code(404);
    echo 'index.php tidak ditemukan.';
}
