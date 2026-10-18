<?php
require_once __DIR__ . '/../../../src/model/conecta.php';
require_once __DIR__ . '/../../../src/model/security.php';
require_once __DIR__ . '/../../../src/model/auth.php';
require_once __DIR__ . '/../../../src/model/product.php';

header('Content-Type: application/json; charset=utf-8');
require_any_role(['seller', 'admin']);
require_post();

function create_product_response(bool $success, string $message, int $status = 200): void
{
    http_response_code($status);
    echo json_encode(['success' => $success, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!validate_csrf_token((string)($_POST['csrf_token'] ?? ''))) {
    create_product_response(false, 'Token CSRF inválido.', 400);
}

try {
    product_create($conn, current_user_id(), $_POST, $_FILES['imagem'] ?? null);
} catch (ProductOperationException $error) {
    create_product_response(false, $error->getMessage(), $error->getHttpStatus());
}

$conn->close();
create_product_response(true, 'Produto criado com sucesso.');
