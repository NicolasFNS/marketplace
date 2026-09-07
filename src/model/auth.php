<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/conecta.php';

function is_logged_in()
{
    return !empty($_SESSION['user_id']);
}

function current_user_id()
{
    return !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

function current_user_name()
{
    return $_SESSION['user_name'] ?? null;
}

function current_user_email()
{
    return $_SESSION['user_email'] ?? null;
}

function get_user_roles()
{
    return $_SESSION['user_roles'] ?? [];
}

function require_auth()
{
    if (!is_logged_in()) {
        $publicPath = dirname($_SERVER['SCRIPT_NAME'] ?? '', 3);
        header('Location: ' . $publicPath . '/login.php');
        exit;
    }
}

function require_any_role(array $roles)
{
    require_auth();
    foreach ($roles as $role) {
        if (in_array($role, get_user_roles(), true)) {
            return;
        }
    }
    http_response_code(403);
    exit('Acesso negado.');
}

function login_attempt($identifier, $password)
{
    $conn = require __DIR__ . '/conecta.php';
    $stmt = $conn->prepare('SELECT id, nome, email, senha_hash FROM usuarios WHERE email = ? OR nome = ? LIMIT 1');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('ss', $identifier, $identifier);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    $conn->close();

    if (!$user || !password_verify($password, $user['senha_hash'])) {
        return false;
    }

    $roles = load_user_roles((int)$user['id']);
    if (empty($roles)) {
        return false;
    }

    do_login((int)$user['id'], $user['nome'], $roles, $user['email']);
    return true;
}

function load_user_roles(int $userId): array
{
    $conn = require __DIR__ . '/conecta.php';
    $stmt = $conn->prepare(
        'SELECT r.nome FROM roles r
         JOIN usuario_roles ur ON ur.role_id = r.id
         WHERE ur.usuario_id = ?'
    );
    if (!$stmt) {
        $conn->close();
        return [];
    }
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $roles = [];
    while ($row = $result->fetch_assoc()) {
        $roles[] = $row['nome'];
    }
    $stmt->close();
    $conn->close();
    return $roles;
}

function do_login(int $userId, string $username, array $roles, string $email)
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_name'] = $username;
    $_SESSION['user_roles'] = $roles;
    $_SESSION['user_email'] = $email;
}

function do_logout()
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'], $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

function save_user_address(int $userId, array $addressData, mysqli $conn, bool $isSeller = false): bool
{
    $logradouro = trim((string)($addressData['logradouro'] ?? ''));
    $numero = trim((string)($addressData['numero'] ?? ''));
    $bairro = trim((string)($addressData['bairro'] ?? ''));
    $complemento = trim((string)($addressData['complemento'] ?? ''));
    $cidade = trim((string)($addressData['cidade'] ?? ''));
    $estado = strtoupper(trim((string)($addressData['estado'] ?? '')));
    $cep = preg_replace('/\D/', '', (string)($addressData['cep'] ?? ''));

    // Vendedor: campos opcionais (pode descrever área de entrega)
    // Comprador: todos obrigatórios
    if ($isSeller) {
        if ($cidade === '' || $estado === '') {
            return false;
        }
    } else {
        if ($logradouro === '' || $numero === '' || $bairro === '' || $cidade === '' || $estado === '' || strlen($cep) !== 8) {
            return false;
        }
    }

    $conn->begin_transaction();
    try {
        $check = $conn->prepare('SELECT 1 FROM enderecos WHERE usuario_id = ? AND principal = 1 LIMIT 1');
        if (!$check) {
            throw new Exception('Falha ao verificar endereço principal.');
        }
        $check->bind_param('i', $userId);
        if (!$check->execute()) {
            throw new Exception('Falha ao verificar endereço principal.');
        }
        $hasMainAddress = $check->get_result()->num_rows > 0;
        $check->close();

        $principal = $hasMainAddress ? 0 : 1;
        $stmt = $conn->prepare('INSERT INTO enderecos (usuario_id, logradouro, numero, bairro, complemento, cidade, estado, cep, principal) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        if (!$stmt) {
            throw new Exception('Falha ao preparar endereço.');
        }

        $stmt->bind_param('isssssssi', $userId, $logradouro, $numero, $bairro, $complemento, $cidade, $estado, $cep, $principal);
        if (!$stmt->execute()) {
            throw new Exception('Falha ao salvar endereço.');
        }
        $stmt->close();
        $conn->commit();
        return true;
    } catch (Throwable $error) {
        $conn->rollback();
        error_log($error->getMessage());
        return false;
    }
}

function get_user_addresses(int $userId, mysqli $conn): array
{
    $stmt = $conn->prepare('SELECT id, logradouro, numero, bairro, complemento, cidade, estado, cep, principal FROM enderecos WHERE usuario_id = ? ORDER BY principal DESC, id ASC');
    if (!$stmt) {
        return [];
    }
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $addresses = [];
    while ($row = $result->fetch_assoc()) {
        $addresses[] = $row;
    }
    $stmt->close();
    return $addresses;
}

function get_main_address(int $userId, mysqli $conn): ?array
{
    $stmt = $conn->prepare('SELECT id, logradouro, numero, bairro, complemento, cidade, estado, cep FROM enderecos WHERE usuario_id = ? AND principal = 1 LIMIT 1');
    if (!$stmt) {
        return null;
    }
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $address = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $address;
}

function update_address(int $addressId, int $userId, array $addressData, mysqli $conn, bool $isSeller = false): bool
{
    $stmt = $conn->prepare('SELECT usuario_id FROM enderecos WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('i', $addressId);
    $stmt->execute();
    $result = $stmt->get_result();
    $check = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    if (!$check || (int)$check['usuario_id'] !== $userId) {
        return false;
    }

    $logradouro = trim((string)($addressData['logradouro'] ?? ''));
    $numero = trim((string)($addressData['numero'] ?? ''));
    $bairro = trim((string)($addressData['bairro'] ?? ''));
    $complemento = trim((string)($addressData['complemento'] ?? ''));
    $cidade = trim((string)($addressData['cidade'] ?? ''));
    $estado = strtoupper(trim((string)($addressData['estado'] ?? '')));
    $cep = preg_replace('/\D/', '', (string)($addressData['cep'] ?? ''));

    if ($isSeller) {
        if ($cidade === '' || $estado === '') {
            return false;
        }
    } else {
        if ($logradouro === '' || $numero === '' || $bairro === '' || $cidade === '' || $estado === '' || strlen($cep) !== 8) {
            return false;
        }
    }

    $stmt = $conn->prepare('UPDATE enderecos SET logradouro = ?, numero = ?, bairro = ?, complemento = ?, cidade = ?, estado = ?, cep = ? WHERE id = ?');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('sssssssi', $logradouro, $numero, $bairro, $complemento, $cidade, $estado, $cep, $addressId);
    $success = $stmt->execute();
    $stmt->close();
    return $success;
}

function delete_address(int $addressId, int $userId, mysqli $conn): bool
{
    $stmt = $conn->prepare('SELECT usuario_id FROM enderecos WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('i', $addressId);
    $stmt->execute();
    $result = $stmt->get_result();
    $check = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    if (!$check || (int)$check['usuario_id'] !== $userId) {
        return false;
    }

    $stmt = $conn->prepare('DELETE FROM enderecos WHERE id = ?');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('i', $addressId);
    $success = $stmt->execute();
    $stmt->close();
    return $success;
}

function set_main_address(int $addressId, int $userId, mysqli $conn): bool
{
    $stmt = $conn->prepare('SELECT usuario_id FROM enderecos WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('i', $addressId);
    $stmt->execute();
    $result = $stmt->get_result();
    $check = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    if (!$check || (int)$check['usuario_id'] !== $userId) {
        return false;
    }

    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare('UPDATE enderecos SET principal = 0 WHERE usuario_id = ?');
        if (!$stmt) {
            throw new Exception('Prepare failed');
        }
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare('UPDATE enderecos SET principal = 1 WHERE id = ?');
        if (!$stmt) {
            throw new Exception('Prepare failed');
        }
        $stmt->bind_param('i', $addressId);
        $stmt->execute();
        $stmt->close();

        $conn->commit();
        return true;
    } catch (Exception $e) {
        $conn->rollback();
        return false;
    }
}

function register_user(string $nome, string $email, string $password, string $role, array $addressData = []): bool
{
    $conn = require __DIR__ . '/conecta.php';
    $stmt = $conn->prepare('SELECT id FROM usuarios WHERE email = ? LIMIT 1');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($existing) {
        $conn->close();
        return false;
    }
    $senhaHash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare('INSERT INTO usuarios (nome, email, senha_hash) VALUES (?, ?, ?)');
    if (!$stmt) {
        $conn->close();
        return false;
    }
    $stmt->bind_param('sss', $nome, $email, $senhaHash);
    if (!$stmt->execute()) {
        $stmt->close();
        $conn->close();
        return false;
    }
    $userId = $conn->insert_id;
    $stmt->close();

    $roleId = ensure_role_exists($role, $conn);
    if ($roleId === null) {
        $conn->close();
        return false;
    }
    $stmt = $conn->prepare('INSERT INTO usuario_roles (usuario_id, role_id) VALUES (?, ?)');
    if (!$stmt) {
        $conn->close();
        return false;
    }
    $stmt->bind_param('ii', $userId, $roleId);
    if (!$stmt->execute()) {
        $stmt->close();
        $conn->close();
        return false;
    }
    $stmt->close();

    if (!empty($addressData)) {
        $isSeller = $role === 'seller';
        if (!save_user_address($userId, $addressData, $conn, $isSeller)) {
            $conn->close();
            return false;
        }
    }

    $conn->close();
    return true;
}

function ensure_role_exists(string $roleName, mysqli $conn): ?int
{
    $stmt = $conn->prepare('SELECT id FROM roles WHERE nome = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }
    $stmt->bind_param('s', $roleName);
    $stmt->execute();
    $result = $stmt->get_result();
    $role = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    if ($role) {
        return (int)$role['id'];
    }
    $stmt = $conn->prepare('INSERT INTO roles (nome, descricao) VALUES (?, ?)');
    if (!$stmt) {
        return null;
    }
    $descricao = ucfirst($roleName) . ' do marketplace';
    $stmt->bind_param('ss', $roleName, $descricao);
    if (!$stmt->execute()) {
        $stmt->close();
        return null;
    }
    $roleId = $stmt->insert_id;
    $stmt->close();
    return $roleId;
}
?>