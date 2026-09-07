<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function normalize_identifier(string $value): string
{
    return strtolower(trim($value));
}

//para local
function get_client_ip(): string{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    return filter_var($ip, FILTER_VALIDATE_IP)
        ?: 'unknown';
}

/*//para cloudflare (futuro)
function get_client_ip(): string
{
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        $ip = $_SERVER['HTTP_CF_CONNECTING_IP'];

        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
    }

    return filter_var(
        $_SERVER['REMOTE_ADDR'] ?? '',
        FILTER_VALIDATE_IP
    ) ?: 'unknown';
}
*/

function can_attempt_login(string $identifier, int $maxAttempts = 5, int $lockSeconds = 300): bool
{
    $key = 'login_attempt_' . md5(normalize_identifier($identifier));
    $attempts = $_SESSION[$key]['count'] ?? 0;
    $firstAttempt = $_SESSION[$key]['time'] ?? 0;

    if ($firstAttempt && (time() - $firstAttempt) > $lockSeconds) {
        unset($_SESSION[$key]);
        return true;
    }

    return $attempts < $maxAttempts;
}

function register_failed_login(string $identifier, int $maxAttempts = 5, int $lockSeconds = 300): void
{
    $key = 'login_attempt_' . md5(normalize_identifier($identifier));
    $now = time();
    $attempts = $_SESSION[$key]['count'] ?? 0;

    $_SESSION[$key] = [
        'count' => $attempts + 1,
        'time' => $_SESSION[$key]['time'] ?? $now,
    ];

    if (($_SESSION[$key]['count'] ?? 0) >= $maxAttempts) {
        $_SESSION[$key]['time'] = $now;
    }
}

function clear_failed_login(string $identifier): void
{
    $key = 'login_attempt_' . md5(normalize_identifier($identifier));
    unset($_SESSION[$key]);
}

function generate_csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf_token($token)
{
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function require_post()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Método não permitido.');
    }
}
?>