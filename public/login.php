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
            } else {
                $retryAfter = consume_login_rate_limit(get_client_ip());
                if ($retryAfter > 0) {
                    http_response_code(429);
                    header('Retry-After: ' . $retryAfter);
                    $errors[] = 'Muitas tentativas deste endereço. Aguarde ' . $retryAfter . ' segundos e tente novamente.';
                } elseif (login_attempt($identifier, $password)) {
                    $roles = get_user_roles();
                    if (in_array('seller', $roles, true) || in_array('admin', $roles, true)) {
                        header('Location: ./admin/pages/index.php');
                        exit;
                    }
                    $next = $_POST['next'] ?? ($_GET['next'] ?? '');
                    if (is_string($next) && str_starts_with($next, '/')) {
                        header('Location: ' . $next);
                        exit;
                    }
                    header('Location: ./commerce/pages/index.php');
                    exit;
                } else {
                    $errors[] = 'Credenciais inválidas. Verifique usuário e senha.';
                }
            }
        } elseif ($action === 'register') {
            $name = trim((string)($_POST['name'] ?? ''));
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $password = (string)($_POST['password'] ?? '');
            $accountType = strtolower(trim((string)($_POST['account_type'] ?? '')));

            if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
                $errors[] = 'O nome deve ter entre 2 e 100 caracteres.';
            }

            // Campos compartilhados
            $logradouro = trim((string)($_POST['logradouro'] ?? ''));
            $numero = trim((string)($_POST['numero'] ?? ''));
            $bairro = trim((string)($_POST['bairro'] ?? ''));
            $complemento = trim((string)($_POST['complemento'] ?? ''));
            $cidade = trim((string)($_POST['cidade'] ?? ''));
            $estado = strtoupper(trim((string)($_POST['estado'] ?? '')));
            $cep = preg_replace('/\D/', '', (string)($_POST['cep'] ?? ''));

            if ($name === '' || mb_strlen($name) > 100 || mb_strlen($name) < 2 || $email === '' || $password === '' || !in_array($accountType, ['buyer', 'seller'], true)) {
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
    <meta name="theme-color" content="#111214">
    <title>Acessar conta — Vitrine</title>
    <link rel="stylesheet" href="./css/login.css">
</head>
<body>
    <main class="container">
        <a class="brand" href="./commerce/pages/index.php">VITRINE<span>.</span></a>
        <div class="auth-heading">
            <p class="eyebrow">MARKETPLACE INDEPENDENTE</p>
            <h1>Bom ter você<br><span>por aqui.</span></h1>
            <p>Acesse sua conta ou crie um perfil para começar.</p>
        </div>
        <?php if ($errors): ?>
            <div class="errors" role="alert">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="auth-grid">
            <section class="auth-panel" aria-labelledby="login-title">
                <p class="eyebrow">JÁ TEM UMA CONTA?</p>
                <h2 id="login-title">Entrar</h2>
                <form method="post" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf); ?>">
                    <input type="hidden" name="action" value="login">
                    <?php if (is_string($_GET['next'] ?? null) && str_starts_with($_GET['next'], '/')): ?>
                        <input type="hidden" name="next" value="<?php echo htmlspecialchars($_GET['next']); ?>">
                    <?php endif; ?>
                    <label for="identifier">Usuário ou e-mail</label>
                    <input id="identifier" type="text" name="identifier" autocomplete="username" required>
                    <label for="login-password">Senha</label>
                    <input id="login-password" type="password" name="password" autocomplete="current-password" required>
                    <button class="auth-submit" type="submit">Entrar na conta</button>
                </form>
            </section>

            <section class="auth-panel register-panel" aria-labelledby="register-title">
                <p class="eyebrow">PRIMEIRA VEZ AQUI?</p>
                <h2 id="register-title">Criar conta</h2>
                <form method="post" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf); ?>">
                    <input type="hidden" name="action" value="register">
                    <label for="register-name">Nome</label>
                    <input id="register-name" type="text" name="name" autocomplete="name" maxlength="100" required>
                    <label for="register-email">E-mail</label>
                    <input id="register-email" type="email" name="email" autocomplete="email" maxlength="150" required>
                    <label for="register-password">Senha</label>
                    <input id="register-password" type="password" name="password" autocomplete="new-password" minlength="6" required>
                    <label for="account_type">Tipo de conta</label>
                    <select name="account_type" id="account_type" required onchange="toggleAddressFields()">
                        <option value="">Selecione...</option>
                        <option value="buyer">Comprador</option>
                        <option value="seller">Vendedor</option>
                    </select>

                    <div id="address_section" class="address-fields" hidden>
                        <h3 id="address_title">Endereço de entrega</h3>
                        <label for="logradouro">Logradouro <span id="required1">*</span></label>
                        <input type="text" name="logradouro" id="logradouro" autocomplete="street-address">
                        <label for="numero">Número <span id="required2">*</span></label>
                        <input type="text" name="numero" id="numero">
                        <label for="bairro">Bairro <span id="required3">*</span></label>
                        <input type="text" name="bairro" id="bairro">
                        <label for="complemento">Complemento</label>
                        <input type="text" name="complemento" id="complemento" placeholder="Opcional">
                        <label for="cidade">Cidade <span id="required4">*</span></label>
                        <input type="text" name="cidade" id="cidade" autocomplete="address-level2">
                        <label for="estado">Estado <span id="required5">*</span></label>
                        <input type="text" name="estado" id="estado" maxlength="2" placeholder="CE" autocomplete="address-level1">
                        <label for="cep">CEP <span id="required6">*</span></label>
                        <input type="text" name="cep" id="cep" maxlength="8" pattern="\d{8}" inputmode="numeric" placeholder="60000000" autocomplete="postal-code">
                    </div>

                    <button class="auth-submit" type="submit">Criar minha conta</button>
                </form>
            </section>
        </div>

        <script>
        function toggleAddressFields() {
            const type = document.getElementById('account_type').value;
            const section = document.getElementById('address_section');
            const title = document.getElementById('address_title');
            const logradouro = document.getElementById('logradouro');
            const numero = document.getElementById('numero');
            const bairro = document.getElementById('bairro');
            const cidade = document.getElementById('cidade');
            const estado = document.getElementById('estado');
            const cep = document.getElementById('cep');
            const req1 = document.getElementById('required1');
            const req2 = document.getElementById('required2');
            const req3 = document.getElementById('required3');
            const req4 = document.getElementById('required4');
            const req5 = document.getElementById('required5');
            const req6 = document.getElementById('required6');

            if (type === 'buyer') {
                section.hidden = false;
                title.textContent = 'Endereço de entrega (obrigatório)';
                logradouro.required = true;
                numero.required = true;
                bairro.required = true;
                cidade.required = true;
                estado.required = true;
                cep.required = true;
                req1.textContent = req2.textContent = req3.textContent = req4.textContent = req5.textContent = req6.textContent = '*';
            } else if (type === 'seller') {
                section.hidden = false;
                title.textContent = 'Área de atuação (cidade e estado obrigatórios)';
                logradouro.required = false;
                numero.required = false;
                bairro.required = false;
                cidade.required = true;
                estado.required = true;
                cep.required = false;
                req1.textContent = req2.textContent = req3.textContent = req6.textContent = '';
                req4.textContent = req5.textContent = '*';
            } else {
                section.hidden = true;
                logradouro.required = false;
                numero.required = false;
                bairro.required = false;
                cidade.required = false;
                estado.required = false;
                cep.required = false;
            }
        }
        </script>
    </main>
</body>
</html>
