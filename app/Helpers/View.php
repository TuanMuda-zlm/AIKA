<?php
declare(strict_types=1);

if (!function_exists('e')) {
    function e(mixed $val): string
    {
        return htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('view')) {
    function view(string $template, array $data = [], ?string $layout = null): void
    {
        $viewPath = APP_ROOT . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $template) . '.php';
        if (!file_exists($viewPath)) {
            http_response_code(500);
            die('View not found: ' . e($template));
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewPath;
        $content = ob_get_clean();

        if ($layout !== null) {
            $layoutPath = APP_ROOT . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'layouts' . DIRECTORY_SEPARATOR . $layout . '.php';
            if (!file_exists($layoutPath)) {
                http_response_code(500);
                die('Layout not found: ' . e($layout));
            }
            require $layoutPath;
            return;
        }

        echo $content;
    }
}

if (!function_exists('component')) {
    function component(string $name, array $props = []): void
    {
        $compPath = APP_ROOT . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'components' . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $name) . '.php';
        if (!file_exists($compPath)) {
            return;
        }
        extract($props, EXTR_SKIP);
        require $compPath;
    }
}

if (!function_exists('rupiah')) {
    function rupiah(mixed $amount): string
    {
        if ($amount === null || $amount === '') {
            return '— (Kosong)';
        }
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }
}

if (!function_exists('tgl_indo')) {
    function tgl_indo(?string $dateStr): string
    {
        if (empty($dateStr)) {
            return '—';
        }
        $ts = strtotime($dateStr);
        if ($ts === false) {
            return $dateStr;
        }
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $d = date('d', $ts);
        $m = $months[(int) date('n', $ts)] ?? date('M', $ts);
        $y = date('Y', $ts);
        return "{$d} {$m} {$y}";
    }
}

if (!function_exists('waktu_wib')) {
    function waktu_wib(?string $dateTime): string
    {
        if (empty($dateTime)) {
            return '-';
        }
        $ts = strtotime($dateTime);
        if ($ts === false) {
            return $dateTime;
        }
        return date('d M H:i', $ts) . ' WIB';
    }
}

if (!function_exists('initials')) {
    function initials(string $name): string
    {
        $clean = preg_replace('/^(Ust\.|Ustzh\.|KH\.)\s*/i', '', trim($name)) ?? $name;
        $parts = preg_split('/\s+/', trim($clean)) ?: [];
        if (count($parts) >= 2) {
            return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
        }
        return strtoupper(substr($clean, 0, 2));
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path): never
    {
        header('Location: ' . url($path));
        exit;
    }
}
