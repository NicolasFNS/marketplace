<?php
class ProductOperationException extends RuntimeException
{
    private int $httpStatus;

    public function __construct(string $message, int $httpStatus = 400)
    {
        parent::__construct($message);
        $this->httpStatus = $httpStatus;
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }
}

function product_validate_data(array $data): array
{
    $name = trim((string)($data['nome'] ?? ''));
    $price = filter_var($data['preco'] ?? '', FILTER_VALIDATE_FLOAT);
    $description = trim((string)($data['descricao'] ?? ''));
    $stock = filter_var($data['estoque'] ?? '', FILTER_VALIDATE_INT);
    $status = strtolower(trim((string)($data['status'] ?? '')));
    $categoryValue = $data['category_id'] ?? $data['categoria_id'] ?? '';
    $categoryId = $categoryValue === '' ? null : filter_var($categoryValue, FILTER_VALIDATE_INT);

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        throw new ProductOperationException('Nome do produto inválido.');
    }
    if ($price === false || $price <= 0) {
        throw new ProductOperationException('Preço inválido.');
    }
    if (mb_strlen($description) < 5 || mb_strlen($description) > 2000) {
        throw new ProductOperationException('Descrição do produto inválida.');
    }
    if ($stock === false || $stock < 0) {
        throw new ProductOperationException('Estoque inválido.');
    }
    if (!in_array($status, ['ativo', 'inativo'], true)) {
        throw new ProductOperationException('Status inválido.');
    }
    if ($categoryValue !== '' && ($categoryId === false || $categoryId < 1)) {
        throw new ProductOperationException('Selecione uma categoria válida.');
    }

    return [
        'nome' => $name,
        'preco' => (float)$price,
        'descricao' => $description,
        'estoque' => $stock,
        'status' => $status,
        'category_id' => $categoryId === false ? null : $categoryId,
    ];
}

function product_store_image(?array $file, bool $required): ?array
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            throw new ProductOperationException('Imagem não enviada corretamente.');
        }
        return null;
    }

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || empty($file['tmp_name'])
        || !is_uploaded_file($file['tmp_name'])
        || ($file['size'] ?? 0) > 9000000
    ) {
        throw new ProductOperationException('Arquivo de imagem inválido ou muito grande.');
    }

    $imageInfo = getimagesize($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    if ($imageInfo === false || !isset($extensions[$imageInfo['mime']])) {
        throw new ProductOperationException('Formato de imagem não permitido.');
    }

    $targetDir = dirname(__DIR__, 2) . '/public/admin/images/products/';
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
        throw new ProductOperationException('Falha ao criar diretório de imagens.', 500);
    }

    $fileName = bin2hex(random_bytes(12)) . '.' . $extensions[$imageInfo['mime']];
    $targetFile = $targetDir . $fileName;
    if (!move_uploaded_file($file['tmp_name'], $targetFile) || !chmod($targetFile, 0644)) {
        if (is_file($targetFile) && !unlink($targetFile)) {
            error_log('Falha ao remover upload incompleto: ' . $targetFile);
        }
        throw new ProductOperationException('Não foi possível salvar a imagem.', 500);
    }

    return [
        'path' => $targetFile,
        'url' => 'images/products/' . $fileName,
    ];
}

function product_set_category(mysqli $conn, int $productId, int $categoryId): void
{
    $categoryStmt = $conn->prepare('SELECT id FROM categorias WHERE id = ? LIMIT 1');
    $categoryStmt->bind_param('i', $categoryId);
    $categoryStmt->execute();
    $exists = $categoryStmt->get_result()->fetch_assoc();
    $categoryStmt->close();
    if (!$exists) {
        throw new ProductOperationException('A categoria selecionada não existe.');
    }

    $deleteStmt = $conn->prepare('DELETE FROM produto_categorias WHERE produto_id = ?');
    $deleteStmt->bind_param('i', $productId);
    $deleteStmt->execute();
    $deleteStmt->close();

    $insertStmt = $conn->prepare('INSERT INTO produto_categorias (produto_id, categoria_id) VALUES (?, ?)');
    $insertStmt->bind_param('ii', $productId, $categoryId);
    $insertStmt->execute();
    $insertStmt->close();
}

function product_create(mysqli $conn, int $supplierId, array $data, ?array $imageFile): void
{
    $product = product_validate_data($data);
    if ($product['category_id'] === null) {
        throw new ProductOperationException('Selecione uma categoria.');
    }
    $image = product_store_image($imageFile, true);

    try {
        $conn->begin_transaction();
        $stmt = $conn->prepare('INSERT INTO produtos (fornecedor_id, nome, descricao, preco, estoque, status) VALUES (?, ?, ?, ?, ?, ?)');
        if (!$stmt) {
            throw new RuntimeException('Falha ao preparar produto.');
        }
        $stmt->bind_param('issdis', $supplierId, $product['nome'], $product['descricao'], $product['preco'], $product['estoque'], $product['status']);
        if (!$stmt->execute()) {
            throw new RuntimeException('Falha ao salvar produto.');
        }
        $productId = $conn->insert_id;
        $stmt->close();

        product_set_category($conn, $productId, $product['category_id']);

        $stmt = $conn->prepare('INSERT INTO produto_imagens (produto_id, url, legenda, ordem) VALUES (?, ?, NULL, 0)');
        if (!$stmt) {
            throw new RuntimeException('Falha ao preparar imagem.');
        }
        $stmt->bind_param('is', $productId, $image['url']);
        if (!$stmt->execute()) {
            throw new RuntimeException('Falha ao salvar imagem.');
        }
        $stmt->close();
        $conn->commit();
    } catch (Throwable $error) {
        $conn->rollback();
        if (is_file($image['path']) && !unlink($image['path'])) {
            error_log('Falha ao remover imagem após erro ao criar produto: ' . $image['path']);
        }
        error_log($error->getMessage());
        if ($error instanceof ProductOperationException) {
            throw $error;
        }
        throw new ProductOperationException('Não foi possível criar o produto.', 500);
    }
}

function product_update(mysqli $conn, int $productId, int $userId, bool $isAdmin, array $data, ?array $imageFile): void
{
    $product = product_find_record($conn, $productId);
    product_assert_owner($product, $userId, $isAdmin, 'editar');
    $updatedProduct = product_validate_data($data);
    $newImage = product_store_image($imageFile, false);
    $oldImageUrl = null;

    try {
        $conn->begin_transaction();
        $stmt = $conn->prepare('UPDATE produtos SET nome = ?, descricao = ?, preco = ?, estoque = ?, status = ? WHERE id = ?');
        if (!$stmt) {
            throw new RuntimeException('Falha ao preparar produto.');
        }
        $stmt->bind_param('ssdisi', $updatedProduct['nome'], $updatedProduct['descricao'], $updatedProduct['preco'], $updatedProduct['estoque'], $updatedProduct['status'], $productId);
        if (!$stmt->execute()) {
            throw new RuntimeException('Falha ao atualizar produto.');
        }
        $stmt->close();

        if ($updatedProduct['category_id'] !== null) {
            product_set_category($conn, $productId, $updatedProduct['category_id']);
        }

        if ($newImage !== null) {
            $stmt = $conn->prepare('SELECT id, url FROM produto_imagens WHERE produto_id = ? ORDER BY ordem ASC, id ASC LIMIT 1');
            if (!$stmt) {
                throw new RuntimeException('Falha ao buscar imagem do produto.');
            }
            $stmt->bind_param('i', $productId);
            if (!$stmt->execute()) {
                throw new RuntimeException('Falha ao buscar imagem do produto.');
            }
            $oldImage = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($oldImage) {
                $oldImageUrl = $oldImage['url'];
                $stmt = $conn->prepare('UPDATE produto_imagens SET url = ? WHERE id = ?');
                if (!$stmt) {
                    throw new RuntimeException('Falha ao preparar atualização da imagem.');
                }
                $stmt->bind_param('si', $newImage['url'], $oldImage['id']);
            } else {
                $stmt = $conn->prepare('INSERT INTO produto_imagens (produto_id, url, legenda, ordem) VALUES (?, ?, NULL, 0)');
                if (!$stmt) {
                    throw new RuntimeException('Falha ao preparar imagem.');
                }
                $stmt->bind_param('is', $productId, $newImage['url']);
            }
            if (!$stmt->execute()) {
                throw new RuntimeException('Falha ao atualizar imagem.');
            }
            $stmt->close();
        }

        $conn->commit();
    } catch (Throwable $error) {
        $conn->rollback();
        if ($newImage !== null && is_file($newImage['path']) && !unlink($newImage['path'])) {
            error_log('Falha ao remover imagem após erro ao atualizar produto: ' . $newImage['path']);
        }
        error_log($error->getMessage());
        if ($error instanceof ProductOperationException) {
            throw $error;
        }
        throw new ProductOperationException('Não foi possível atualizar o produto.', 500);
    }

    if ($oldImageUrl !== null) {
        product_remove_image($oldImageUrl);
    }
}

function product_delete(mysqli $conn, int $productId, int $userId, bool $isAdmin, string $clientIp): void
{
    $product = product_find_record($conn, $productId);
    product_assert_owner($product, $userId, $isAdmin, 'excluir');

    try {
        $stmt = $conn->prepare('SELECT url FROM produto_imagens WHERE produto_id = ?');
        if (!$stmt) {
            throw new ProductOperationException('Não foi possível excluir o produto.', 500);
        }
        $stmt->bind_param('i', $productId);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new ProductOperationException('Não foi possível excluir o produto.', 500);
        }
        $result = $stmt->get_result();
        $imageUrls = [];
        while ($row = $result->fetch_assoc()) {
            $imageUrls[] = $row['url'];
        }
        $stmt->close();
    } catch (mysqli_sql_exception $error) {
        error_log($error->getMessage());
        throw new ProductOperationException('Não foi possível excluir o produto.', 500);
    }

    try {
        $conn->begin_transaction();
        $stmt = $conn->prepare('DELETE FROM produto_imagens WHERE produto_id = ?');
        if (!$stmt) {
            throw new RuntimeException('Falha ao preparar exclusão de imagens.');
        }
        $stmt->bind_param('i', $productId);
        if (!$stmt->execute()) {
            throw new RuntimeException('Falha ao excluir imagens.');
        }
        $stmt->close();

        $stmt = $conn->prepare('DELETE FROM produtos WHERE id = ?');
        if (!$stmt) {
            throw new RuntimeException('Falha ao preparar exclusão do produto.');
        }
        $stmt->bind_param('i', $productId);
        if (!$stmt->execute() || $stmt->affected_rows !== 1) {
            throw new RuntimeException('Falha ao excluir produto.');
        }
        $stmt->close();
        $conn->commit();
    } catch (Throwable $error) {
        $conn->rollback();
        error_log($error->getMessage());
        throw new ProductOperationException('Não foi possível excluir o produto.', 500);
    }

    foreach ($imageUrls as $imageUrl) {
        product_remove_image($imageUrl);
    }

    $safeName = str_replace(["\n", "\r"], '', (string)$product['nome']);
    $entry = sprintf(
        "[%s] usuario_id=%d produto_id=%d nome=%s acao=delete ip=%s resultado=success\n",
        date('c'),
        $userId,
        $productId,
        $safeName,
        $clientIp
    );
    $logPath = dirname(__DIR__, 2) . '/logs/produto_auditoria.log';
    if (file_put_contents($logPath, $entry, FILE_APPEND | LOCK_EX) === false) {
        error_log('Falha ao registrar auditoria da exclusão do produto ID ' . $productId);
    }
}

function product_list_for_owner(mysqli $conn, int $userId, bool $isAdmin, ?int $productId = null): array
{
    $sql = 'SELECT p.id, p.fornecedor_id, p.nome, p.preco, p.descricao, p.estoque, p.status,
        (SELECT pi.url FROM produto_imagens pi WHERE pi.produto_id = p.id ORDER BY pi.ordem ASC, pi.id ASC LIMIT 1) AS imagem,
        (SELECT pc.categoria_id FROM produto_categorias pc WHERE pc.produto_id = p.id ORDER BY pc.id ASC LIMIT 1) AS category_id,
        (SELECT c.nome FROM produto_categorias pc JOIN categorias c ON c.id = pc.categoria_id WHERE pc.produto_id = p.id ORDER BY pc.id ASC LIMIT 1) AS category_name
        FROM produtos p
        WHERE (? = 1 OR p.fornecedor_id = ?)';
    if ($productId !== null) {
        $sql .= ' AND p.id = ?';
    }
    $sql .= ' ORDER BY p.id DESC';

    try {
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new ProductOperationException('Erro ao preparar a consulta.', 500);
        }

        $adminFlag = $isAdmin ? 1 : 0;
        if ($productId !== null) {
            $stmt->bind_param('iii', $adminFlag, $userId, $productId);
        } else {
            $stmt->bind_param('ii', $adminFlag, $userId);
        }
        if (!$stmt->execute()) {
            $stmt->close();
            throw new ProductOperationException('Erro ao consultar produtos.', 500);
        }

        $result = $stmt->get_result();
        $products = [];
        while ($row = $result->fetch_assoc()) {
            $products[] = [
                'id' => (int)$row['id'],
                'nome' => $row['nome'],
                'preco' => (float)$row['preco'],
                'descricao' => $row['descricao'],
                'estoque' => (int)$row['estoque'],
                'status' => $row['status'],
                'category_id' => isset($row['category_id']) ? (int)$row['category_id'] : null,
                'category' => $row['category_name'] ?? 'Sem categoria',
                'imagem' => $row['imagem'] ? '../images/products/' . basename($row['imagem']) : null,
            ];
        }

        $stmt->close();
        return $products;
    } catch (mysqli_sql_exception $error) {
        error_log($error->getMessage());
        throw new ProductOperationException('Erro ao consultar produtos.', 500);
    }
}

function product_find_for_owner(mysqli $conn, int $productId, int $userId, bool $isAdmin): ?array
{
    $product = product_find_record($conn, $productId);
    if ($product === null) {
        return null;
    }
    product_assert_owner($product, $userId, $isAdmin, 'editar');

    try {
        $stmt = $conn->prepare('SELECT url FROM produto_imagens WHERE produto_id = ? ORDER BY ordem ASC, id ASC LIMIT 1');
        if (!$stmt) {
            throw new ProductOperationException('Erro ao buscar imagem.', 500);
        }
        $stmt->bind_param('i', $productId);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new ProductOperationException('Erro ao buscar imagem.', 500);
        }
        $image = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    } catch (mysqli_sql_exception $error) {
        error_log($error->getMessage());
        throw new ProductOperationException('Erro ao buscar imagem.', 500);
    }

    $product['imagem'] = $image['url'] ?? null;
    return $product;
}

function product_find_record(mysqli $conn, int $productId): ?array
{
    try {
        $stmt = $conn->prepare('SELECT id, fornecedor_id, nome, descricao, preco, estoque, status FROM produtos WHERE id = ? LIMIT 1');
        if (!$stmt) {
            throw new ProductOperationException('Erro ao preparar consulta do produto.', 500);
        }
        $stmt->bind_param('i', $productId);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new ProductOperationException('Erro ao buscar produto.', 500);
        }
        $product = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
        return $product;
    } catch (mysqli_sql_exception $error) {
        error_log($error->getMessage());
        throw new ProductOperationException('Erro ao buscar produto.', 500);
    }
}

function product_assert_owner(?array $product, int $userId, bool $isAdmin, string $action): void
{
    if ($product === null) {
        throw new ProductOperationException('Produto não encontrado.', 404);
    }
    if (!$isAdmin && (int)$product['fornecedor_id'] !== $userId) {
        $verb = $action === 'excluir' ? 'excluir' : 'editar';
        throw new ProductOperationException("Você não tem permissão para {$verb} este produto.", 403);
    }
}

function product_remove_image(string $url): void
{
    if (!str_starts_with($url, 'images/products/')) {
        error_log('URL de imagem de produto inválida: ' . $url);
        return;
    }
    $imagePath = dirname(__DIR__, 2) . '/public/admin/' . $url;
    if (is_file($imagePath) && !unlink($imagePath)) {
        error_log('Falha ao remover imagem: ' . $imagePath);
    }
}
