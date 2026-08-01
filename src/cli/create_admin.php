<?php
require_once __DIR__ . '/../model/conecta.php';
require_once __DIR__ . '/../model/auth.php';

$adminUser = 'SHOP-Commerce';
$adminPass = 'Frank-100';
$db = require __DIR__ . '/../../model/conecta.php';

// check if user already exists
$stmt = $db->prepare('SELECT id FROM usuarios WHERE nome = ? LIMIT 1');
$stmt->bind_param('s', $adminUser);
$stmt->execute();
$result = $stmt->get_result();
$user = $result ? $result->fetch_assoc() : null;
$stmt->close();

if ($user) {
    echo "Usuário 'SHOP-Commerce' já existe com ID: " . htmlspecialchars($user['id']) . "<br>";
    $userId = (int)$user['id'];
} else {
    $senhaHash = password_hash($adminPass, PASSWORD_DEFAULT);
    $stmt = $db->prepare('INSERT INTO usuarios (nome, email, senha_hash) VALUES (?, ?, ?)');
    if (!$stmt) {
        die('Erro ao preparar insert de usuário: ' . $db->error);
    }
    $email = 'shop-commerce@local';
    $stmt->bind_param('sss', $adminUser, $email, $senhaHash);
    if (!$stmt->execute()) {
        die('Erro ao inserir usuário: ' . $stmt->error);
    }
    $userId = $db->insert_id;
    $stmt->close();
    echo "Usuário admin criado com ID: $userId<br>";
}

// ensure admin role exists
$stmt = $db->prepare('SELECT id FROM roles WHERE nome = ? LIMIT 1');
$roleName = 'admin';
$stmt->bind_param('s', $roleName);
$stmt->execute();
$result = $stmt->get_result();
$role = $result ? $result->fetch_assoc() : null;
$stmt->close();

if ($role) {
    $roleId = (int)$role['id'];
} else {
    $stmt = $db->prepare('INSERT INTO roles (nome, descricao) VALUES (?, ?)');
    if (!$stmt) {
        die('Erro ao preparar insert de role: ' . $db->error);
    }
    $descricao = 'Administrador do sistema';
    $stmt->bind_param('ss', $roleName, $descricao);
    if (!$stmt->execute()) {
        die('Erro ao inserir role: ' . $stmt->error);
    }
    $roleId = $db->insert_id;
    $stmt->close();
    echo "Role 'admin' criada com ID: $roleId<br>";
}

// ensure user-role link exists
$stmt = $db->prepare('SELECT id FROM usuario_roles WHERE usuario_id = ? AND role_id = ? LIMIT 1');
$stmt->bind_param('ii', $userId, $roleId);
$stmt->execute();
$result = $stmt->get_result();
$link = $result ? $result->fetch_assoc() : null;
$stmt->close();

if ($link) {
    echo "Usuário já possui a role admin.<br>";
} else {
    $stmt = $db->prepare('INSERT INTO usuario_roles (usuario_id, role_id) VALUES (?, ?)');
    if (!$stmt) {
        die('Erro ao preparar insert usuario_roles: ' . $db->error);
    }
    $stmt->bind_param('ii', $userId, $roleId);
    if (!$stmt->execute()) {
        die('Erro ao vincular usuário à role: ' . $stmt->error);
    }
    $stmt->close();
    echo "Role admin atribuída ao usuário.\n";
}

echo 'Operação concluída.';

$db->close();
?>