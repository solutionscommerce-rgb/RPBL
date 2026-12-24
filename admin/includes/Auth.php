<?php
/**
 * RP Beyond Limits — Auth (CMS users) + Role-based access
 *
 * - PHP native sessions with secure cookie params
 * - bcrypt password hashing (PHP password_hash)
 * - Login throttling (failed attempts → temporary lock)
 * - CSRF token generation and verification
 * - Role-based permission check
 */

namespace RPBL;

class Auth {
    public const ROLES = ['owner', 'editor', 'reviewer', 'support', 'tech'];

    private const PERMISSIONS = [
        'owner'    => ['*'], // all
        'editor'   => ['directory.*', 'content.*', 'trials.*', 'imports.read', 'analytics.read', 'support.*'],
        'reviewer' => ['directory.publish', 'directory.archive', 'content.publish', 'content.archive', 'analytics.read'],
        'support'  => ['support.*', 'users.read'],
        'tech'     => ['imports.*', 'system.*', 'analytics.read'],
    ];

    public static function ensureSession(): void {
        if (session_status() === PHP_SESSION_ACTIVE) return;
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? 80) == 443);
        session_set_cookie_params([
            'lifetime' => Config::SESSION_LIFETIME,
            'path' => Config::SESSION_COOKIE_PATH,
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_name(Config::SESSION_NAME);
        session_start();
    }

    public static function attempt(string $email, string $password): array {
        self::ensureSession();
        $email = trim(strtolower($email));
        if ($email === '' || $password === '') return ['ok' => false, 'reason' => 'empty'];

        $user = DB::one("SELECT * FROM cms_users WHERE email = ? AND is_active=1", [$email]);
        if (!$user) return ['ok' => false, 'reason' => 'no_user'];

        // Lock check
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            return ['ok' => false, 'reason' => 'locked', 'until' => $user['locked_until']];
        }

        if (!password_verify($password, $user['password_hash'])) {
            // Increment failures
            $attempts = $user['failed_attempts'] + 1;
            $lock = null;
            if ($attempts >= Config::LOGIN_MAX_ATTEMPTS) {
                $lock = date('Y-m-d H:i:s', time() + Config::LOGIN_LOCK_MINUTES * 60);
            }
            DB::pdo()->prepare("UPDATE cms_users SET failed_attempts=?, locked_until=? WHERE id=?")
                ->execute([$attempts, $lock, $user['id']]);
            self::audit($user['id'], 'login_failed', 'cms_user', (string)$user['id']);
            return ['ok' => false, 'reason' => 'bad_password', 'attempts_remaining' => max(0, Config::LOGIN_MAX_ATTEMPTS - $attempts)];
        }

        // Success — reset counters
        DB::pdo()->prepare("UPDATE cms_users SET failed_attempts=0, locked_until=NULL, last_login_at=NOW() WHERE id=?")
            ->execute([$user['id']]);

        // Regenerate session ID to prevent fixation
        session_regenerate_id(true);
        $_SESSION['cms_user_id'] = (int)$user['id'];
        $_SESSION['cms_user_email'] = $user['email'];
        $_SESSION['cms_role'] = $user['role'];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));

        self::audit($user['id'], 'login_success', 'cms_user', (string)$user['id']);
        return ['ok' => true, 'user' => $user];
    }

    public static function logout(): void {
        self::ensureSession();
        $uid = $_SESSION['cms_user_id'] ?? null;
        if ($uid) self::audit($uid, 'logout', 'cms_user', (string)$uid);
        $_SESSION = [];
        session_destroy();
    }

    public static function check(): bool {
        self::ensureSession();
        return !empty($_SESSION['cms_user_id']);
    }

    public static function user(): ?array {
        if (!self::check()) return null;
        return DB::one("SELECT id, email, name, role, last_login_at FROM cms_users WHERE id=?", [$_SESSION['cms_user_id']]);
    }

    public static function role(): ?string {
        self::ensureSession();
        return $_SESSION['cms_role'] ?? null;
    }

    public static function can(string $permission): bool {
        $role = self::role();
        if (!$role) return false;
        $allowed = self::PERMISSIONS[$role] ?? [];
        if (in_array('*', $allowed, true)) return true;
        // Wildcard match: e.g. "directory.*" matches "directory.publish"
        foreach ($allowed as $p) {
            if ($p === $permission) return true;
            if (str_ends_with($p, '.*')) {
                $prefix = substr($p, 0, -1); // "directory."
                if (str_starts_with($permission, $prefix)) return true;
            }
        }
        return false;
    }

    public static function requireRole(array $roles): void {
        if (!in_array(self::role(), $roles, true)) {
            http_response_code(403);
            include __DIR__ . '/../views/403.php';
            exit;
        }
    }

    public static function requirePermission(string $permission): void {
        if (!self::can($permission)) {
            http_response_code(403);
            include __DIR__ . '/../views/403.php';
            exit;
        }
    }

    public static function csrfToken(): string {
        self::ensureSession();
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function verifyCsrf(?string $token = null): bool {
        self::ensureSession();
        $token = $token ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? null));
        if (!$token || empty($_SESSION['csrf'])) return false;
        return hash_equals($_SESSION['csrf'], $token);
    }

    public static function requireCsrf(): void {
        if (!self::verifyCsrf()) {
            http_response_code(419);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'CSRF token mismatch']);
            exit;
        }
    }

    public static function audit(?int $userId, string $action, string $recordType = '', string $recordId = '', ?string $before = null, ?string $after = null): void {
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            DB::pdo()->prepare(
                "INSERT INTO audit_log (user_id, user_email, action, record_type, record_id, before_value, after_value, ip) "
                . "VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            )->execute([
                $userId, $_SESSION['cms_user_email'] ?? null, $action, $recordType, $recordId,
                $before, $after, $ip
            ]);
        } catch (\Throwable $e) { /* audit failures must not break the request */ }
    }
}
