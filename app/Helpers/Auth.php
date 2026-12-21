<?php
declare(strict_types=1);

class Auth
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
            session_name('AIKA_SESSID');
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => $isHttps,
            ]);
            session_start();
        }
    }

    public static function isDemoSwitchEnabled(): bool
    {
        return strtolower((string) env('ALLOW_DEMO_SWITCH', 'false')) === 'true';
    }

    public static function user(): ?array
    {
        self::start();
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            return null;
        }

        static $cached = null;
        if ($cached !== null && (int) $cached['id'] === (int) $userId) {
            return $cached;
        }

        $stmt = db()->prepare('SELECT * FROM users WHERE id = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([(int) $userId]);
        $user = $stmt->fetch();

        if (!$user) {
            unset($_SESSION['user_id']);
            return null;
        }

        $cached = $user;
        return $user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function loginByUserId(int $userId, string $reason = 'LOGIN_SSO'): bool
    {
        self::start();
        $stmt = db()->prepare('SELECT * FROM users WHERE id = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if (!$user) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        self::audit(
            (int) $user['id'],
            $reason,
            'session',
            (string) $user['code_id'],
            'success',
            sprintf('%s (%s) mengaktifkan sesi pada peran %s.', $user['name'], $user['code_id'], strtoupper((string) $user['role']))
        );
        return true;
    }

    public static function checkLoginRateLimit(string $username): ?string
    {
        self::start();
        $key = 'login_attempts_' . hash('sha256', strtolower(trim($username)) . '|' . ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'));
        $entry = $_SESSION[$key] ?? ['count' => 0, 'lock_until' => 0];
        if ((int) $entry['lock_until'] > time()) {
            $remaining = (int) ceil(((int) $entry['lock_until'] - time()) / 60);
            return "Terlalu banyak percobaan login gagal. Coba lagi dalam {$remaining} menit.";
        }
        return null;
    }

    public static function recordLoginFailure(string $username): void
    {
        self::start();
        $key = 'login_attempts_' . hash('sha256', strtolower(trim($username)) . '|' . ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'));
        $entry = $_SESSION[$key] ?? ['count' => 0, 'lock_until' => 0];
        $entry['count'] = (int) $entry['count'] + 1;
        if ($entry['count'] >= 5) {
            $entry['lock_until'] = time() + 300; // 5 minutes lockout
            $entry['count'] = 0;
        }
        $_SESSION[$key] = $entry;
    }

    public static function clearLoginFailures(string $username): void
    {
        self::start();
        $key = 'login_attempts_' . hash('sha256', strtolower(trim($username)) . '|' . ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'));
        unset($_SESSION[$key]);
    }

    public static function attempt(string $username, string $password): ?array
    {
        $stmt = db()->prepare('SELECT * FROM users WHERE (username = ? OR code_id = ?) AND is_active = 1 LIMIT 1');
        $stmt->execute([trim($username), trim($username)]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            self::recordLoginFailure($username);
            self::audit(
                null,
                'LOGIN_FAILED',
                'session',
                mb_substr(trim($username), 0, 50),
                'warning',
                'Percobaan login gagal untuk akun: ' . mb_substr(trim($username), 0, 50)
            );
            return null;
        }

        self::clearLoginFailures($username);
        self::loginByUserId((int) $user['id'], 'LOGIN_CREDENTIALS');
        return $user;
    }

    public static function logout(): void
    {
        self::start();
        $user = self::user();
        if ($user) {
            self::audit(
                (int) $user['id'],
                'LOGOUT',
                'session',
                (string) $user['code_id'],
                'info',
                sprintf('%s mengakhiri sesi AIKA.', $user['name'])
            );
        }
        $_SESSION = [];
        session_destroy();
    }

    public static function requireAuth(): array
    {
        $user = self::user();
        if (!$user) {
            self::flash('Silakan masuk terlebih dahulu untuk mengakses portal AIKA.', '', 'warning');
            header('Location: ' . url('/login'));
            exit;
        }
        return $user;
    }

    public static function requirePengurus(): array
    {
        $user = self::requireAuth();
        if ($user['role'] === 'santri') {
            self::audit(
                (int) $user['id'],
                '403_BLOCKED',
                'route',
                $_SERVER['REQUEST_URI'] ?? '/dashboard',
                'critical',
                sprintf('Akun santri %s mencoba mengakses portal pengurus. Dialihkan ke SCR-01.', $user['name'])
            );
            self::flash('Akses Dibatasi', 'Akun Santri hanya dapat menggunakan antarmuka Chatbot AIKA (SCR-01).', 'warning');
            header('Location: ' . url('/santri'));
            exit;
        }
        return $user;
    }

    public static function canAccessModule(string $role, string $moduleKey): string
    {
        $stmt = db()->prepare('SELECT access_level FROM role_permissions WHERE role = ? AND module_key = ? LIMIT 1');
        $stmt->execute([$role, $moduleKey]);
        $row = $stmt->fetch();
        return $row['access_level'] ?? 'none';
    }

    public static function csrfToken(): string
    {
        self::start();
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(24));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(self::csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function verifyCsrf(): void
    {
        self::start();
        $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($token) || empty($_SESSION['_csrf_token']) || !hash_equals($_SESSION['_csrf_token'], $token)) {
            http_response_code(419);
            $isAjax = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
                || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => false, 'error' => 'Sesi formulir kedaluwarsa (CSRF token tidak valid). Silakan muat ulang halaman.']);
                exit;
            }
            die('Sesi formulir kedaluwarsa (CSRF token tidak valid). Silakan muat ulang halaman.');
        }
    }

    public static function flash(string $title, string $desc = '', string $type = 'success'): void
    {
        self::start();
        $_SESSION['_flashes'][] = [
            'title' => $title,
            'desc' => $desc,
            'type' => $type,
        ];
    }

    public static function pullFlashes(): array
    {
        self::start();
        $flashes = $_SESSION['_flashes'] ?? [];
        unset($_SESSION['_flashes']);
        return $flashes;
    }

    public static function audit(?int $actorId, string $action, string $objectType, ?string $objectId, string $severity, string $description): void
    {
        try {
            $stmt = db()->prepare(
                'INSERT INTO audit_logs (actor_user_id, action, object_type, object_id, severity, description, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $actorId,
                $action,
                $objectType,
                $objectId,
                $severity,
                $description,
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            ]);
        } catch (Throwable $e) {
            // Do not break user flow if audit logging fails
        }
    }
}
