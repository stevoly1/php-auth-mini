<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Mailer.php';

/**
 * Authentication & Account flows:
 * - Register (name, email, password)
 * - Login (email, password) with optional "remember me" token
 * - Logout
 * - Password reset (initiate + complete)
 */
final class Auth
{
    /** Attempt to register a user */
    public static function register(string $name, string $email, string $password): bool {
        $name = trim($name);
        $email = strtolower(trim($email));
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            throw new InvalidArgumentException('Invalid input.');
        }

        $pdo = Database::pdo();

        // Ensure unique email
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            throw new RuntimeException('Email already in use.');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())');
        $stmt->execute([$name, $email, $hash]);
        return true;
    }

    /** Attempt login */
    public static function login(string $email, string $password, bool $remember = false): bool {
        $email = strtolower(trim($email));
        $pdo = Database::pdo();

        $stmt = $pdo->prepare('SELECT id, name, email, password_hash FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }

        // Rotate session ID to prevent fixation
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$user['id'], 'name' => $user['name'], 'email' => $user['email']];

        if ($remember) {
            self::issueRememberToken((int)$user['id']);
        } else {
            self::forgetRememberToken();
        }

        return true;
    }

    /** Log out the user */
    public static function logout(): void {
        self::forgetRememberToken();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    /** Ensure the user is logged in */
    public static function requireLogin(): void {
        if (!self::check()) {
            // Try auto-login via remember me
            if (!self::attemptRememberLogin()) {
                flash('error', 'Please log in to continue.');
                redirect('/index.php');
            }
        }
    }

    /** Is a user logged in? */
    public static function check(): bool {
        return !empty($_SESSION['user']);
    }

    /** Current user row (fresh) */
    public static function user(): ?array {
        if (empty($_SESSION['user'])) return null;
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT id, name, email FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user']['id']]);
        return $stmt->fetch() ?: null;
    }

    /** Initiate password reset, emailing a token link */
    public static function initiatePasswordReset(string $email): void {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return;

        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT id, name FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user) return;

        $selector = bin2hex(random_bytes(8));
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expires = (new DateTimeImmutable('+1 hour'))->format('Y-m-d H:i:s');

        // Upsert reset token (one active per user)
        $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$user['id']]);
        $pdo->prepare('INSERT INTO password_resets (user_id, selector, token_hash, expires_at, created_at) VALUES (?, ?, ?, ?, NOW())')
            ->execute([$user['id'], $selector, $tokenHash, $expires]);

        $url = rtrim(env('APP_URL', ''), '/') . '/reset_password.php?selector=' . $selector . '&token=' . $token . '&email=' . urlencode($email);
        $subject = 'Password Reset Instructions';
        $body = "Hello {$user['name']},\n\nWe received a password reset request for your account.\n" .
                "Click the link to reset your password (valid for 1 hour):\n{$url}\n\n" .
                "If you did not request this, you can ignore this email.";
        Mailer::send($email, $subject, $body);
    }

    /** Complete password reset */
    public static function resetPassword(string $email, string $selector, string $token, string $newPassword): bool {
        if (strlen($newPassword) < 8) return false;
        $email = strtolower(trim($email));

        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT u.id as user_id, pr.token_hash, pr.expires_at FROM users u JOIN password_resets pr ON pr.user_id = u.id WHERE u.email = ? AND pr.selector = ?');
        $stmt->execute([$email, $selector]);
        $row = $stmt->fetch();
        if (!$row) return false;

        if (new DateTimeImmutable() > new DateTimeImmutable($row['expires_at'])) {
            // expired
            $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$row['user_id']]);
            return false;
        }

        if (!hash_equals($row['token_hash'], hash('sha256', $token))) {
            return false;
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?')->execute([$hash, $row['user_id']]);
        $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$row['user_id']]);

        return true;
    }

    // --------------- Remember Me ---------------

    private static function issueRememberToken(int $userId): void {
        $pdo = Database::pdo();

        $selector = bin2hex(random_bytes(8));      // public part
        $validator = bin2hex(random_bytes(32));    // secret part
        $validatorHash = hash('sha256', $validator);
        $expires = (new DateTimeImmutable('+30 days'))->format('Y-m-d H:i:s');

        // One active token per user (simpler). For multiple devices, store many per user.
        $pdo->prepare('DELETE FROM remember_tokens WHERE user_id = ?')->execute([$userId]);
        $pdo->prepare('INSERT INTO remember_tokens (user_id, selector, validator_hash, expires_at, created_at) VALUES (?, ?, ?, ?, NOW())')
            ->execute([$userId, $selector, $validatorHash, $expires]);

        $cookieVal = $selector . ':' . $validator;
        setcookie('remember', $cookieVal, [
            'expires' => time() + 60*60*24*30,
            'path' => '/',
            'domain' => '',
            'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }

    private static function forgetRememberToken(): void {
        $pdo = Database::pdo();
        if (!empty($_SESSION['user']['id'])) {
            $pdo->prepare('DELETE FROM remember_tokens WHERE user_id = ?')->execute([$_SESSION['user']['id']]);
        }
        if (isset($_COOKIE['remember'])) {
            setcookie('remember', '', time() - 3600, '/');
            unset($_COOKIE['remember']);
        }
    }

    private static function attemptRememberLogin(): bool {
        if (self::check()) return true;
        if (empty($_COOKIE['remember'])) return false;

        $parts = explode(':', $_COOKIE['remember'], 2);
        if (count($parts) !== 2) return false;
        [$selector, $validator] = $parts;

        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT rt.user_id, rt.validator_hash, rt.expires_at, u.name, u.email FROM remember_tokens rt JOIN users u ON u.id = rt.user_id WHERE rt.selector = ?');
        $stmt->execute([$selector]);
        $row = $stmt->fetch();
        if (!$row) return false;

        if (new DateTimeImmutable() > new DateTimeImmutable($row['expires_at'])) {
            $pdo->prepare('DELETE FROM remember_tokens WHERE selector = ?')->execute([$selector]);
            return false;
        }

        if (!hash_equals($row['validator_hash'], hash('sha256', $validator))) {
            // possible theft; invalidate
            $pdo->prepare('DELETE FROM remember_tokens WHERE selector = ?')->execute([$selector]);
            return false;
        }

        // Success: rotate session, log user in, and re-issue new remember token
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$row['user_id'], 'name' => $row['name'], 'email' => $row['email']];
        self::issueRememberToken((int)$row['user_id']);
        return true;
    }
}
