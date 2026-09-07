<?php
require_once __DIR__ . '/../src/model/security.php';
require_once __DIR__ . '/../src/model/auth.php';

$errors = [];
$success = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfPosted = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($csrfPosted)) {
        $errors[] = 'Token CSRF inválido.';
    } else {
        $action = strtolower(trim((string)($_POST['action'] ?? '')));
        if ($action === 'login') {
            $identifier = normalize_identifier((string)($_POST['identifier'] ?? ''));
            $password = (string)($_POST['password'] ?? '');

            if ($identifier === '' || $password === '') {
                $errors[] = 'Preencha usuário e senha.';
            } elseif (!can_attempt_login($identifier)) {
                $errors[] = 'Muitas tentativas. Tente novamente em 5 minutos.';
            } elseif (login_attempt($identifier, $password)) {
                clear_failed_login($identifier);
                $roles = get_user_roles();
                if (in_array('seller', $roles, true) || in_array('admin', $roles, true)) {
                    header('Location: ./admin/pages/index.php');
                    exit;
                }
                header('Location: ./commerce/pages/index.php');
                exit;
            } else {
                register_failed_login($identifier);
                $errors[] = 'Credenciais inválidas. Verifique usuário e senha.';
            }
        } elseif ($action === 'register') {
            $name = trim((string)($_POST['name'] ?? ''));
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $password = (string)($_POST['password'] ?? '');
            $accountType = strtolower(trim((string)($_POST['account_type'] ?? '')));

            // Campos compartilhados
            $logradouro = trim((string)($_POST['logradouro'] ?? ''));
            $numero = trim((string)($_POST['numero'] ?? ''));
            $bairro = trim((string)($_POST['bairro'] ?? ''));
            $complemento = trim((string)($_POST['complemento'] ?? ''));
            $cidade = trim((string)($_POST['cidade'] ?? ''));
            $estado = strtoupper(trim((string)($_POST['estado'] ?? '')));
            $cep = preg_replace('/\D/', '', (string)($_POST['cep'] ?? ''));

            if ($name === '' || $email === '' || $password === '' || !in_array($accountType, ['buyer', 'seller'], true)) {
                $errors[] = 'Preencha todos os campos corretamente.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'E-mail inválido.';
            } elseif (strlen($password) < 6) {
                $errors[] = 'A senha deve ter ao menos 6 caracteres.';
            } elseif ($accountType === 'buyer') {
                // Comprador: todos os campos obrigatórios
                if ($logradouro === '' || $numero === '' || $bairro === '' || $cidade === '' || $estado === '' || strlen($cep) !== 8) {
                    $errors[] = 'Preencha corretamente todos os dados do endereço para continuar.';
                } else {
                    $addressData = [
                        'logradouro' => $logradouro,
                        'numero' => $numero,
                        'bairro' => $bairro,
                        'complemento' => $complemento,
                        'cidade' => $cidade,
                        'estado' => $estado,
                        'cep' => $cep,
                    ];

                    if (!register_user($name, $email, $password, $accountType, $addressData)) {
                        $errors[] = 'Não foi possível concluir o cadastro. Verifique os dados e tente novamente.';
                    } elseif (login_attempt($email, $password)) {
                        clear_failed_login($email);
                        header('Location: ./commerce/pages/index.php');
                        exit;
                    }
                }
            } elseif ($accountType === 'seller') {
                // Vendedor: apenas cidade e estado obrigatórios
                if ($cidade === '' || $estado === '') {
                    $errors[] = 'Preencha ao menos a cidade e estado (área de atuação).';
                } else {
                    $addressData = [
                        'logradouro' => $logradouro,
                        'numero' => $numero,
                        'bairro' => $bairro,
                        'complemento' => $complemento,
                        'cidade' => $cidade,
                        'estado' => $estado,
                        'cep' => $cep,
                    ];

                    if (!register_user($name, $email, $password, $accountType, $addressData)) {
                        $errors[] = 'Não foi possível concluir o cadastro. Verifique os dados e tente novamente.';
                    } elseif (login_attempt($email, $password)) {
                        clear_failed_login($email);
                        header('Location: ./admin/pages/index.php');
                        exit;
                    }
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
            <select name="account_type" id="account_type" required onchange="toggleAddressFields()">
                <option value="">Selecione...</option>
                <option value="buyer">Comprador</option>
                <option value="seller">Vendedor</option>
            </select>

            <div id="address_section" style="display: none;">
                <h3 id="address_title">Endereço de Entrega</h3>
                <label>Logradouro <span id="required1">*</span></label>
                <input type="text" name="logradouro" id="logradouro">
                <label>Número <span id="required2">*</span></label>
                <input type="text" name="numero" id="numero">
                <label>Bairro <span id="required3">*</span></label>
                <input type="text" name="bairro" id="bairro">
                <label>Complemento</label>
                <input type="text" name="complemento" id="complemento" placeholder="Opcional">
                <label>Cidade <span id="required4">*</span></label>
                <input type="text" name="cidade" id="cidade" required>
                <label>Estado <span id="required5">*</span></label>
                <input type="text" name="estado" id="estado" maxlength="2" placeholder="SP" required>
                <label>CEP <span id="required6">*</span></label>
                <input type="text" name="cep" id="cep" maxlength="8" pattern="\d{8}" placeholder="12345678">
            </div>

            <button type="submit">Cadastrar</button>
        </form>

        <script>
        function toggleAddressFields() {
            const type = document.getElementById('account_type').value;
            const section = document.getElementById('address_section');
            const title = document.getElementById('address_title');
            const logradouro = document.getElementById('logradouro');
            const numero = document.getElementById('numero');
            const bairro = document.getElementById('bairro');
            const cep = document.getElementById('cep');
            const req1 = document.getElementById('required1');
            const req2 = document.getElementById('required2');
            const req3 = document.getElementById('required3');
            const req4 = document.getElementById('required4');
            const req5 = document.getElementById('required5');
            const req6 = document.getElementById('required6');

            if (type === 'buyer') {
                section.style.display = 'block';
                title.textContent = 'Endereço de Entrega (Obrigatório)';
                logradouro.required = true;
                numero.required = true;
                bairro.required = true;
                cep.required = true;
                req1.textContent = req2.textContent = req3.textContent = req4.textContent = req5.textContent = req6.textContent = '*';
            } else if (type === 'seller') {
                section.style.display = 'block';
                title.textContent = 'Área de Atuação (Apenas Cidade e Estado)';
                logradouro.required = false;
                numero.required = false;
                bairro.required = false;
                cep.required = false;
                req1.textContent = req2.textContent = req3.textContent = req6.textContent = '';
                req4.textContent = req5.textContent = '*';
            } else {
                section.style.display = 'none';
                logradouro.required = false;
                numero.required = false;
                bairro.required = false;
                cep.required = false;
            }
        }
        </script>
    </div>
</body>
</html>
