<?php
require_once __DIR__ . '/../../../src/model/conecta.php';
require_once __DIR__ . '/../../../src/model/security.php';
require_once __DIR__ . '/../../../src/model/auth.php';
require_once __DIR__ . '/../../../src/model/product.php';

header('Content-Type: application/json; charset=utf-8');
require_any_role(['seller', 'admin']);
require_post();

function update_product_response(bool $success, string $message, int $status = 200): void
{
    http_response_code($status);
    echo json_encode(['success' => $success, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!validate_csrf_token((string)($_POST['csrf_token'] ?? ''))) {
    update_product_response(false, 'Token CSRF inválido.', 400);
}

$productId = filter_input(INPUT_POST, 'produto_id', FILTER_VALIDATE_INT);
if ($productId === false || $productId === null || $productId < 1) {
    update_product_response(false, 'ID do produto inválido.', 400);
}

try {
    product_update(
        $conn,
        $productId,
        current_user_id(),
        in_array('admin', get_user_roles(), true),
        $_POST,
        $_FILES['imagem'] ?? null
    );
} catch (ProductOperationException $error) {
    update_product_response(false, $error->getMessage(), $error->getHttpStatus());
}

$conn->close();
update_product_response(true, 'Produto atualizado com sucesso.');
