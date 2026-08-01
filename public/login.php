<?php
require_once __DIR__ . '/../src/model/security.php';
require_once __DIR__ . '/../src/model/auth.php';

$errors = [];
$success = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token(filter_input(INPUT_POST, 'csrf_token', FILTER_SANITIZE_STRING))) {
        $errors[] = 'Token CSRF inválido.';
    } else {
        $action = filter_input(INPUT_POST, 'action', FILTER_SANITIZE_STRING);
        if ($action === 'login') {
            $identifier = filter_input(INPUT_POST, 'identifier', FILTER_SANITIZE_EMAIL);
            $password = filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW);
            if (!$identifier || !$password) {
                $errors[] = 'Preencha usuário e senha.';
            } elseif (login_attempt($identifier, $password)) {
                $roles = get_user_roles();
                if (in_array('seller', $roles, true) || in_array('admin', $roles, true)) {
                    header('Location: ./admin/pages/index.php');
                    exit;
                }
                header('Location: ./commerce/pages/index.html');
                exit;
            } else {
                $errors[] = 'Usuário ou senha inválidos.';
            }
        } elseif ($action === 'register') {
            $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
            $password = filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW);
            $accountType = filter_input(INPUT_POST, 'account_type', FILTER_SANITIZE_STRING);
            if (!$name || !$email || !$password || !in_array($accountType, ['buyer', 'seller'], true)) {
                $errors[] = 'Preencha todos os campos corretamente.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'E-mail inválido.';
            } elseif (strlen($password) < 6) {
                $errors[] = 'A senha deve ter ao menos 6 caracteres.';
            } elseif (!register_user($name, $email, $password, $accountType)) {
                $errors[] = 'Falha ao registrar. E-mail já existe ou houve erro interno.';
            } else {
                if (login_attempt($email, $password)) {
                    if ($accountType === 'seller') {
                        header('Location: ./admin/pages/index.php');
                        exit;
                    }
                    header('Location: ./commerce/pages/index.php');
                    exit;
                }
            }
        }
    }
}

$csrf = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login / Registro</title>
    <link rel="stylesheet" href="./css/login.css">
</head>
<body>
    <div class="container">
        <h1>Entrar ou cadastrar</h1>
        <?php if ($errors): ?>
            <div class="errors">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf); ?>">
            <input type="hidden" name="action" value="login">
            <label>Usuário ou e-mail</label>
            <input type="text" name="identifier" required>
            <label>Senha</label>
            <input type="password" name="password" required>
            <button type="submit">Entrar</button>
        </form>

        <hr>

        <form method="post" action="">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf); ?>">
            <input type="hidden" name="action" value="register">
            <label>Nome</label>
            <input type="text" name="name" required>
            <label>E-mail</label>
            <input type="email" name="email" required>
            <label>Senha</label>
            <input type="password" name="password" required>
            <label>Tipo de conta</label>
            <select name="account_type" required>
                <option value="buyer">Comprador</option>
                <option value="seller">Vendedor</option>
            </select>
            <button type="submit">Cadastrar</button>
        </form>
    </div>
</body>
</html>
