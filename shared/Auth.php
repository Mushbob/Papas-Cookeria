<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

class Auth
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        session_name('cookeria_mfa_session');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => getenv('ENV_MODE') !== 'LOCAL',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        session_start();
    }

    public static function login(
        string $email,
        string $password
    ): bool {
        self::start();

        $pdo = Database::connect();

        $stmt = $pdo->prepare(
            "SELECT id, username, password_hash
             FROM users
             WHERE email = :email
             AND is_active = TRUE"
        );

        $stmt->execute([
            'email' => strtolower(trim($email))
        ]);

        $user = $stmt->fetch();

        if (!$user || !password_verify(
            $password,
            $user['password_hash']
        )) {
            return false;
        }

        session_regenerate_id(true);

        $_SESSION = ['pending_id' => $user['id'], 'pending_until' => time()+300];

        return true;
    }

    public static function user(): ?array
    {
        self::start();

        if (empty($_SESSION['user_id']) || empty($_SESSION['mfa_verified'])) {
            return null;
        }

        $pdo = Database::connect();

        $stmt = $pdo->prepare(
            "SELECT id, username, email, role,
                    xp, chef_coins, email_verified
             FROM users
             WHERE id = :id
             AND is_active = TRUE"
        );

        $stmt->execute([
            'id' => $_SESSION['user_id']
        ]);

        $user = $stmt->fetch();

        return $user ?: null;
    }

    public static function requireLogin(): array
    {
        $user = self::user();

        if (!$user) {
            header('Location: /login.php');
            exit;
        }

        return $user;
    }

    public static function requireAdmin(): array
    {
        $user = self::requireLogin();

        if ($user['role'] !== 'admin') {
            http_response_code(403);
            exit('Access denied.');
        }

        return $user;
    }

    public static function csrfToken(): string
    {
        self::start();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] =
                bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrf(
        string $token
    ): bool {
        self::start();

        return isset($_SESSION['csrf_token'])
            && hash_equals(
                $_SESSION['csrf_token'],
                $token
            );
    }

    public static function logout(): void
    {
        self::start();

        $_SESSION = [];

        $params = session_get_cookie_params();

        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => 'Lax'
        ]);

        session_destroy();
    }
}