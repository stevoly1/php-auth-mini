<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/** HTML escape */
function e(?string $v): string {
    return htmlspecialchars($v ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Redirect and exit */
function redirect(string $path): void {
    header('Location: ' . $path);
    exit;
}

/** Flash messages */
function flash(string $key, ?string $val = null) {
    if ($val === null) {
        if (!empty($_SESSION['flash'][$key])) {
            $v = $_SESSION['flash'][$key];
            unset($_SESSION['flash'][$key]);
            return $v;
        }
        return null;
    } else {
        $_SESSION['flash'][$key] = $val;
    }
}

/** CSRF token utilities */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(string $token): bool {
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

/** Random string */
function random_str(int $len = 32): string {
    return bin2hex(random_bytes($len));
}

/** Current user helper */
function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}
