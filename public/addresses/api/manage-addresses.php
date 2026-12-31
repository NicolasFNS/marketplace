<?php
require_once __DIR__ . '/../../../src/model/auth.php';
require_once __DIR__ . '/../../../src/model/address.php';
require_once __DIR__ . '/../../../src/model/security.php';
require_once __DIR__ . '/../../../src/model/conecta.php';

header('Content-Type: application/json; charset=utf-8');
require_auth();
require_post();

$userId = current_user_id();
$roles = get_user_roles();
$isSeller = in_array('seller', $roles, true) || in_array('admin', $roles, true);
$action = strtolower(trim((string)($_POST['action'] ?? '')));

function address_response(bool $success, string $message = '', array $extra = [], int $status = 200): void
{
    http_response_code($status);
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

if (!validate_csrf_token((string)($_POST['csrf_token'] ?? ''))) {
    address_response(false, 'Token CSRF inválido.', [], 400);
}

if ($action === 'list') {
    address_response(true, '', ['addresses' => get_user_addresses($userId, $conn)]);
}

if ($action === 'create' || $action === 'update') {
    $addressData = [
        'logradouro' => $_POST['logradouro'] ?? '',
        'numero' => $_POST['numero'] ?? '',
        'bairro' => $_POST['bairro'] ?? '',
        'complemento' => $_POST['complemento'] ?? '',
        'cidade' => $_POST['cidade'] ?? '',
        'estado' => $_POST['estado'] ?? '',
        'cep' => $_POST['cep'] ?? '',
    ];

    if ($action === 'create') {
        $success = save_user_address($userId, $addressData, $conn, $isSeller);
        address_response($success, $success ? 'Endereço criado com sucesso.' : 'Não foi possível criar o endereço. Verifique os dados.', [], $success ? 200 : 400);
    }

    $addressId = filter_input(INPUT_POST, 'address_id', FILTER_VALIDATE_INT);
    if ($addressId === false || $addressId === null || $addressId < 1) {
        address_response(false, 'ID do endereço inválido.', [], 400);
    }
    $success = update_address($addressId, $userId, $addressData, $conn, $isSeller);
    address_response($success, $success ? 'Endereço atualizado com sucesso.' : 'Não foi possível atualizar o endereço.', [], $success ? 200 : 400);
}

if ($action === 'delete' || $action === 'set_main') {
    $addressId = filter_input(INPUT_POST, 'address_id', FILTER_VALIDATE_INT);
    if ($addressId === false || $addressId === null || $addressId < 1) {
        address_response(false, 'ID do endereço inválido.', [], 400);
    }

    $success = $action === 'delete'
        ? delete_address($addressId, $userId, $conn)
        : set_main_address($addressId, $userId, $conn);
    $message = $action === 'delete' ? 'Endereço deletado com sucesso.' : 'Endereço principal atualizado.';
    address_response($success, $success ? $message : 'Não foi possível concluir a operação.', [], $success ? 200 : 400);
}

address_response(false, 'Ação não encontrada.', [], 400);