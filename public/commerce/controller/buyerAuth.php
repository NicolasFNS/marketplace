<?php
require_once __DIR__ . "/../../../src/model/security.php";
require_once __DIR__ . "/../../../src/model/auth.php";

$auth = filter_input(INPUT_GET, 'auth', FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
if ($auth !== true || !isset($_GET['auth']) || $_GET['auth'] !== '1') {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'isLoggedIn' => false,
        'userName' => null,
        'userEmail' => null,
        'logoutUrl' => null,
        'error' => 'Parâmetro auth inválido.'
    ]);
    exit;
}

$isLoggedIn = is_logged_in();
$roles = get_user_roles();
$hasBuyerRole = in_array('buyer', $roles, true);

if (!$isLoggedIn || !$hasBuyerRole) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'isLoggedIn' => false,
        'userName' => null,
        'userEmail' => null,
        'logoutUrl' => null,
        'error' => 'Usuário não autenticado como comprador.'
    ]);
    exit;
}

$basePublicUrl = dirname($_SERVER['SCRIPT_NAME'], 3);

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'isLoggedIn' => true,
    'userName' => current_user_name(),
    'userEmail' => current_user_email(),
    'logoutUrl' => $basePublicUrl . '/logout.php',
]);

