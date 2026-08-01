<?php
require_once __DIR__ . "/../../../src/model/security.php";
require_once __DIR__ . "/../../../src/model/auth.php";
require_any_role(['buyer']);
$csrf = generate_csrf_token();
$userName = current_user_name();
$userRoles = get_user_roles();
$roleDisplay = implode(', ', array_map('ucfirst', $userRoles));

if (!isset($_GET['auth'])) {
    header('Location: ./index.html');
    exit;
}

$isLoggedIn = is_logged_in();
$basePublicUrl = dirname($_SERVER['SCRIPT_NAME'], 3);

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'isLoggedIn' => $isLoggedIn,
    'userName' => $isLoggedIn ? current_user_name() : null,
    'userEmail' => $isLoggedIn ? current_user_email() : null,
    'logoutUrl' => $basePublicUrl . '/logout.php',
    /*para os curioso, o dirname($_SERVER['SCRIPT_NAME'], 3)
    basicamente é como se usasse "../" 3 vezes
    então o logoutUrl vai ser algo como ../../../logout.php
    e daqui é jogado no Greeting.js e depois jogado no html
    só queria testar, não é uma forma muito boa de fazer isso no meu contexto
    */
    
]);

