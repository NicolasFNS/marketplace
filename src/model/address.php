<?php
function save_user_address(int $userId, array $addressData, mysqli $conn, bool $isSeller = false): bool
{
    $logradouro = trim((string)($addressData['logradouro'] ?? ''));
    $numero = trim((string)($addressData['numero'] ?? ''));
    $bairro = trim((string)($addressData['bairro'] ?? ''));
    $complemento = trim((string)($addressData['complemento'] ?? ''));
    $cidade = trim((string)($addressData['cidade'] ?? ''));
    $estado = strtoupper(trim((string)($addressData['estado'] ?? '')));
    $cep = preg_replace('/\D/', '', (string)($addressData['cep'] ?? ''));

    //vendedor tem campos opcionais
    //comprador todos obrigatórios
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
