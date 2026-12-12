<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function normalize_identifier(string $value): string
{
    return strtolower(trim($value));
}

function security_env(string $name): string
{
    $value = getenv($name);
    if ($value !== false) {
        return $value;
    }

    return is_string($_ENV[$name] ?? null) ? $_ENV[$name] : '';
}

function security_ip_range(string $range): array
{
    $parts = explode('/', trim($range), 2);
    $network = inet_pton($parts[0]);
    if ($network === false) {
        throw new RuntimeException('TRUSTED_PROXY_IPS contém um endereço IP inválido.');
    }

    $maxPrefix = strlen($network) * 8;
    $prefix = isset($parts[1])
        ? filter_var($parts[1], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => $maxPrefix],
        ])
        : $maxPrefix;

    if ($prefix === false) {
        throw new RuntimeException('TRUSTED_PROXY_IPS contém uma faixa CIDR inválida.');
    }

    return [$network, $prefix];
}

function security_ip_matches_range(string $ip, string $range): bool
{
    $address = inet_pton($ip);
    [$network, $prefix] = security_ip_range($range);
    if ($address === false || strlen($address) !== strlen($network)) {
        return false;
    }

    $fullBytes = intdiv($prefix, 8);
    for ($index = 0; $index < $fullBytes; $index++) {
        if ($address[$index] !== $network[$index]) {
            return false;
        }
    }

    $remainingBits = $prefix % 8;
    if ($remainingBits === 0) {
        return true;
    }

    $mask = (0xff << (8 - $remainingBits)) & 0xff;
    return (ord($address[$fullBytes]) & $mask) === (ord($network[$fullBytes]) & $mask);
}

function trusted_proxy_ranges(): array
{
    $configured = trim(security_env('TRUSTED_PROXY_IPS'));
    if ($configured === '') {
        return [];
    }

    $ranges = array_filter(array_map('trim', explode(',', $configured)));
    foreach ($ranges as $range) {
        security_ip_range($range);
    }

    return array_values($ranges);
}

function security_is_trusted_proxy(string $ip, array $ranges): bool
{
    foreach ($ranges as $range) {
        if (security_ip_matches_range($ip, $range)) {
            return true;
        }
    }

    return false;
}

function get_client_ip(): string
{
    if (security_env('RAILWAY_PUBLIC_DOMAIN') !== '') {
        $railwayClientIp = filter_var(
            $_SERVER['HTTP_X_REAL_IP'] ?? '',
            FILTER_VALIDATE_IP
        );
        if ($railwayClientIp === false) {
            throw new RuntimeException('A Railway não forneceu um cabeçalho X-Real-IP válido.');
        }
        return $railwayClientIp;
    }

    $remoteAddress = filter_var(
        $_SERVER['REMOTE_ADDR'] ?? '',
        FILTER_VALIDATE_IP
    );
    if ($remoteAddress === false) {
        return 'unknown';
    }

    $trustedRanges = trusted_proxy_ranges();
    if ($trustedRanges === [] || !security_is_trusted_proxy($remoteAddress, $trustedRanges)) {
        return $remoteAddress;
    }

    $forwardedFor = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
    if (!is_string($forwardedFor) || trim($forwardedFor) === '') {
        return $remoteAddress;
    }

    $chain = explode(',', $forwardedFor);
    $chain[] = $remoteAddress;
    foreach (array_reverse($chain) as $candidate) {
        $candidate = trim($candidate);
        if (filter_var($candidate, FILTER_VALIDATE_IP) === false) {
            continue;
        }
        if (!security_is_trusted_proxy($candidate, $trustedRanges)) {
            return $candidate;
        }
    }

    return $remoteAddress;
}

function consume_login_rate_limit(string $clientIp): int
{
    $maxAttemptsValue = trim(security_env('LOGIN_RATE_LIMIT_MAX'));
    $windowSecondsValue = trim(security_env('LOGIN_RATE_LIMIT_WINDOW'));
    $maxAttempts = $maxAttemptsValue === ''
        ? 30
        : filter_var($maxAttemptsValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $windowSeconds = $windowSecondsValue === ''
        ? 600
        : filter_var($windowSecondsValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($maxAttempts === false || $windowSeconds === false) {
        throw new RuntimeException('LOGIN_RATE_LIMIT_MAX e LOGIN_RATE_LIMIT_WINDOW precisam ser inteiros positivos.');
    }

    $secret = security_env('LOGIN_RATE_LIMIT_KEY');
    if ($secret === '') {
        $secret = security_env('DB_PASS');
    }
    if ($secret === '') {
        throw new RuntimeException('Configure LOGIN_RATE_LIMIT_KEY ou DB_PASS para proteger as chaves do limitador.');
    }

    if (filter_var($clientIp, FILTER_VALIDATE_IP) === false) {
        $clientIp = 'unknown';
    }
    $bucketHash = hash_hmac('sha256', 'marketplace-login-ip-v1:' . $clientIp, $secret);
    $now = time();
    $windowStart = $now - $windowSeconds;

    $conn = require __DIR__ . '/conecta.php';
    try {
        if (!$conn->begin_transaction()) {
            throw new RuntimeException('Não foi possível iniciar a transação do limitador de login.');
        }

        $stmt = $conn->prepare(
            'INSERT INTO login_rate_limits (bucket_hash, window_started_at, attempts, updated_at)
             VALUES (?, ?, 1, UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE
                attempts = IF(window_started_at <= ?, 1, LEAST(attempts + 1, 2147483647)),
                window_started_at = IF(window_started_at <= ?, ?, window_started_at),
                updated_at = UTC_TIMESTAMP()'
        );
        if (!$stmt) {
            throw new RuntimeException('Não foi possível preparar o limitador de login.');
        }
        $stmt->bind_param('siiii', $bucketHash, $now, $windowStart, $windowStart, $now);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível atualizar o limitador de login.');
        }
        $stmt->close();

        $stmt = $conn->prepare(
            'SELECT attempts, window_started_at
             FROM login_rate_limits
             WHERE bucket_hash = ?
             FOR UPDATE'
        );
        if (!$stmt) {
            throw new RuntimeException('Não foi possível consultar o limitador de login.');
        }
        $stmt->bind_param('s', $bucketHash);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Não foi possível consultar o limitador de login.');
        }
        $result = $stmt->get_result();
        $bucket = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        if (!$bucket) {
            throw new RuntimeException('O limitador de login não retornou o contador atualizado.');
        }

        $retryAfter = (int)$bucket['attempts'] > $maxAttempts
            ? max(1, (int)$bucket['window_started_at'] + $windowSeconds - $now)
            : 0;

        $cleanup = $conn->prepare(
            'DELETE FROM login_rate_limits
             WHERE updated_at < UTC_TIMESTAMP() - INTERVAL 1 DAY
             ORDER BY updated_at
             LIMIT 100'
        );
        if (!$cleanup || !$cleanup->execute()) {
            if ($cleanup) {
                $cleanup->close();
            }
            throw new RuntimeException('Não foi possível limpar os contadores antigos do limitador.');
        }
        $cleanup->close();

        if (!$conn->commit()) {
            throw new RuntimeException('Não foi possível salvar o limitador de login.');
        }

        return $retryAfter;
    } catch (Throwable $error) {
        $conn->rollback();
        error_log('Falha no limitador de login: ' . $error->getMessage());
        throw $error;
    } finally {
        $conn->close();
    }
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