<?php
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['SERVER_PORT'] ?? null) == 443);

session_start([
    'cookie_httponly' => true,
    'cookie_secure'   => $isHttps,
    'cookie_samesite' => 'Lax',
]);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e($value): string
{
    if (!is_string($value) && !is_numeric($value)) {
        return '';
    }
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function post_str(string $key): string
{
    $val = $_POST[$key] ?? null;
    return is_string($val) ? trim($val) : '';
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? null;
    return is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function set_flash(string $type, string $text): void
{
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}