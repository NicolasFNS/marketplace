<?php
require_once __DIR__ . '/../../../src/model/conecta.php';
require_once __DIR__ . '/../../../src/model/auth.php';
require_once __DIR__ . '/../../../src/model/product.php';

header('Content-Type: application/json; charset=utf-8');
require_any_role(['seller', 'admin']);

$productId = null;
if (isset($_GET['id'])) {
    $productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($productId === false || $productId === null || $productId < 1) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID do produto inválido.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

try {
    $products = product_list_for_owner(
        $conn,
        current_user_id(),
        in_array('admin', get_user_roles(), true),
        $productId
    );
} catch (ProductOperationException $error) {
    http_response_code($error->getHttpStatus());
    echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
    exit;
}

$conn->close();
if ($productId !== null) {
    if (!$products) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Produto não encontrado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode(['success' => true, 'product' => $products[0]], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => true, 'products' => $products], JSON_UNESCAPED_UNICODE);
