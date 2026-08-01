<?php
require_once __DIR__ . '/../model/conecta.php';
require_once __DIR__ . '/../model/auth.php';

// Script para adicionar múltiplos usuários com diferentes roles
// Use: php add_user.php "nome" "email" "senha" "role"
// Exemplo: php add_user.php "Admin 2" "admin2@local" "senha123" "admin"
// Exemplo: php add_user.php "Vendedor 1" "vendedor1@local" "pass123" "seller"

if ($argc < 5) {
    echo "Uso: php add_user.php <nome> <email> <senha> <role>\n";
    echo "Roles disponíveis: admin, seller, buyer\n";
    echo "\nExemplo:\n";
    echo "  php add_user.php \"Admin 2\" \"admin2@local\" \"senha123\" \"admin\"\n";
    echo "  php add_user.php \"Vendedor 1\" \"vendedor1@local\" \"pass123\" \"seller\"\n";
    exit;
}

$nome = $argv[1];
$email = $argv[2];
$senha = $argv[3];
$role = $argv[4];

if (!in_array($role, ['admin', 'seller', 'buyer'], true)) {
    die("Role inválida. Use: admin, seller ou buyer\n");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("E-mail inválido.\n");
}

if (strlen($senha) < 6) {
    die("Senha deve ter no mínimo 6 caracteres.\n");
}

echo "Adicionando usuário...\n";
echo "Nome: $nome\n";
echo "Email: $email\n";
echo "Role: $role\n";

if (register_user($nome, $email, $senha, $role)) {
    echo "✓ Usuário criado com sucesso.\n";
} else {
    echo "✗ Falha ao criar usuário (pode ser que o e-mail já exista).\n";
}
?>
