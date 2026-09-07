<?php
require_once __DIR__ . '/../../../src/model/conecta.php';
require_once __DIR__ . '/../../../src/model/security.php';
require_once __DIR__ . '/../../../src/model/auth.php';

header('Content-Type: application/json; charset=utf-8');
require_any_role(['seller', 'admin']);
require_post();

function product_error(string $message, int $status = 400): void
{
    http_response_code($status);
    echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!validate_csrf_token((string)($_POST['csrf_token'] ?? ''))) product_error('Token CSRF inválido.');

$name = trim((string)($_POST['nome'] ?? ''));
$price = filter_var($_POST['preco'] ?? '', FILTER_VALIDATE_FLOAT);
$description = trim((string)($_POST['descricao'] ?? ''));
$stock = filter_var($_POST['estoque'] ?? '', FILTER_VALIDATE_INT);
$status = strtolower(trim((string)($_POST['status'] ?? '')));

if (mb_strlen($name) < 2 || mb_strlen($name) > 100) product_error('Nome do produto inválido.');
if ($price === false || $price <= 0) product_error('Preço inválido.');
if (mb_strlen($description) < 5 || mb_strlen($description) > 2000) product_error('Descrição do produto inválida.');
if ($stock === false || $stock < 0) product_error('Estoque inválido.');
if (!in_array($status, ['ativo', 'inativo'], true)) product_error('Status inválido.');

if (!isset($_FILES['imagem']) || $_FILES['imagem']['error'] !== UPLOAD_ERR_OK) product_error('Imagem não enviada corretamente.');
$file = $_FILES['imagem'];
if (!is_uploaded_file($file['tmp_name']) || $file['size'] > 9000000) product_error('Arquivo de imagem inválido ou muito grande.');
$imageInfo = getimagesize($file['tmp_name']);
$extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
if ($imageInfo === false || !isset($extensions[$imageInfo['mime']])) product_error('Formato de imagem não permitido.');

$targetDir = __DIR__ . '/../images/products/';
if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) product_error('Falha ao criar diretório de imagens.', 500);
$fileName = bin2hex(random_bytes(12)) . '.' . $extensions[$imageInfo['mime']];
$targetFile = $targetDir . $fileName;
if (!move_uploaded_file($file['tmp_name'], $targetFile) || !chmod($targetFile, 0644)) {
    if (is_file($targetFile)) unlink($targetFile);
    product_error('Não foi possível salvar a imagem.', 500);
}

$conn->begin_transaction();
try {
    $supplierId = current_user_id();
    $stmt = $conn->prepare('INSERT INTO produtos (fornecedor_id, nome, descricao, preco, estoque, status) VALUES (?, ?, ?, ?, ?, ?)');
    if (!$stmt) throw new Exception('Falha ao preparar produto.');
    $stmt->bind_param('issdis', $supplierId, $name, $description, $price, $stock, $status);
    if (!$stmt->execute()) throw new Exception('Falha ao salvar produto.');
    $productId = $conn->insert_id;
    $stmt->close();

    $imageUrl = 'images/products/' . $fileName;
    $stmt = $conn->prepare('INSERT INTO produto_imagens (produto_id, url, legenda, ordem) VALUES (?, ?, NULL, 0)');
    if (!$stmt) throw new Exception('Falha ao preparar imagem.');
    $stmt->bind_param('is', $productId, $imageUrl);
    if (!$stmt->execute()) throw new Exception('Falha ao salvar imagem.');
    $stmt->close();
    $conn->commit();
} catch (Throwable $error) {
    $conn->rollback();
    if (is_file($targetFile)) unlink($targetFile);
    error_log($error->getMessage());
    product_error('Não foi possível criar o produto.', 500);
}

$conn->close();
echo json_encode(['success' => true, 'message' => 'Produto criado com sucesso.'], JSON_UNESCAPED_UNICODE);