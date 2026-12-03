<?php

class StoreOperationException extends RuntimeException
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

function store_categories(mysqli $conn): array
{
    $result = $conn->query('SELECT id, nome FROM categorias ORDER BY nome');
    $categories = [];
    while ($row = $result->fetch_assoc()) {
        $categories[] = [
            'id' => (int)$row['id'],
            'name' => $row['nome'],
        ];
    }
    return $categories;
}

function store_products(mysqli $conn, string $search = '', ?int $categoryId = null, string $sort = 'recent'): array
{
    $conditions = ["p.status = 'ativo'", 'p.deleted_at IS NULL'];
    $types = '';
    $values = [];

    if ($search !== '') {
        $conditions[] = '(p.nome LIKE ? OR p.descricao LIKE ?)';
        $term = '%' . $search . '%';
        $types .= 'ss';
        $values[] = $term;
        $values[] = $term;
    }

    if ($categoryId !== null) {
        $conditions[] = 'EXISTS (
            SELECT 1 FROM produto_categorias filter_pc
            WHERE filter_pc.produto_id = p.id AND filter_pc.categoria_id = ?
        )';
        $types .= 'i';
        $values[] = $categoryId;
    }

    $orderBy = match ($sort) {
        'price_asc' => 'p.preco ASC, p.id DESC',
        'price_desc' => 'p.preco DESC, p.id DESC',
        'name_asc' => 'p.nome ASC, p.id DESC',
        default => 'p.id DESC',
    };

    $sql = 'SELECT p.id, p.nome, p.descricao, p.preco, p.estoque, p.status,
                   u.nome AS vendedor,
                   (SELECT pi.url FROM produto_imagens pi
                    WHERE pi.produto_id = p.id ORDER BY pi.ordem, pi.id LIMIT 1) AS imagem,
                   (SELECT c.nome FROM produto_categorias pc
                    JOIN categorias c ON c.id = pc.categoria_id
                    WHERE pc.produto_id = p.id ORDER BY c.nome LIMIT 1) AS categoria,
                   (SELECT c.id FROM produto_categorias pc
                    JOIN categorias c ON c.id = pc.categoria_id
                    WHERE pc.produto_id = p.id ORDER BY c.nome LIMIT 1) AS categoria_id
            FROM produtos p
            JOIN usuarios u ON u.id = p.fornecedor_id
            WHERE ' . implode(' AND ', $conditions) . '
            ORDER BY ' . $orderBy . '
            LIMIT 120';

    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$values);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = store_product_row($row);
    }
    $stmt->close();
    return $products;
}

function store_product(mysqli $conn, int $productId): ?array
{
    $stmt = $conn->prepare(
        "SELECT p.id, p.nome, p.descricao, p.preco, p.estoque, p.status,
                u.nome AS vendedor, u.email AS seller_email,
                (SELECT c.nome FROM produto_categorias pc
                 JOIN categorias c ON c.id = pc.categoria_id
                 WHERE pc.produto_id = p.id ORDER BY c.nome LIMIT 1) AS categoria,
                (SELECT c.id FROM produto_categorias pc
                 JOIN categorias c ON c.id = pc.categoria_id
                 WHERE pc.produto_id = p.id ORDER BY c.nome LIMIT 1) AS categoria_id
         FROM produtos p
         JOIN usuarios u ON u.id = p.fornecedor_id
         WHERE p.id = ? AND p.status = 'ativo' AND p.deleted_at IS NULL
         LIMIT 1"
    );
    $stmt->bind_param('i', $productId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) {
        return null;
    }

    $imageStmt = $conn->prepare(
        'SELECT url FROM produto_imagens WHERE produto_id = ? ORDER BY ordem, id'
    );
    $imageStmt->bind_param('i', $productId);
    $imageStmt->execute();
    $images = [];
    $imageResult = $imageStmt->get_result();
    while ($image = $imageResult->fetch_assoc()) {
        $images[] = store_image_url($image['url']);
    }
    $imageStmt->close();

    $product = store_product_row($row);
    $product['images'] = $images;
    $product['seller_email'] = $row['seller_email'];
    return $product;
}

function store_cart_id(mysqli $conn, int $userId, bool $create = false): ?int
{
    $stmt = $conn->prepare('SELECT id FROM carrinhos WHERE cliente_id = ? ORDER BY id LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($row) {
        return (int)$row['id'];
    }
    if (!$create) {
        return null;
    }

    $stmt = $conn->prepare('INSERT INTO carrinhos (cliente_id) VALUES (?)');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $cartId = (int)$conn->insert_id;
    $stmt->close();
    return $cartId;
}

function store_cart(mysqli $conn, int $userId): array
{
    $cartId = store_cart_id($conn, $userId);
    if ($cartId === null) {
        return ['items' => [], 'subtotal' => 0.0];
    }

    $stmt = $conn->prepare(
        "SELECT p.id AS product_id, p.nome, p.preco, p.estoque, p.status,
                ic.quantidade,
                (SELECT pi.url FROM produto_imagens pi
                 WHERE pi.produto_id = p.id ORDER BY pi.ordem, pi.id LIMIT 1) AS imagem
         FROM itens_carrinho ic
         JOIN produtos p ON p.id = ic.produto_id
         WHERE ic.carrinho_id = ?
         ORDER BY ic.id"
    );
    $stmt->bind_param('i', $cartId);
    $stmt->execute();
    $result = $stmt->get_result();
    $items = [];
    $subtotal = 0.0;
    while ($row = $result->fetch_assoc()) {
        $quantity = (int)$row['quantidade'];
        $price = (float)$row['preco'];
        $lineTotal = $price * $quantity;
        $items[] = [
            'product_id' => (int)$row['product_id'],
            'name' => $row['nome'],
            'price' => $price,
            'quantity' => $quantity,
            'stock' => (int)$row['estoque'],
            'status' => $row['status'],
            'image' => store_image_url($row['imagem']),
            'line_total' => $lineTotal,
        ];
        $subtotal += $lineTotal;
    }
    $stmt->close();
    return ['items' => $items, 'subtotal' => $subtotal];
}

function store_product_row(array $row): array
{
    return [
        'id' => (int)$row['id'],
        'name' => $row['nome'],
        'description' => $row['descricao'] ?? '',
        'price' => (float)$row['preco'],
        'stock' => (int)$row['estoque'],
        'status' => $row['status'],
        'seller' => $row['vendedor'] ?? '',
        'category' => $row['categoria'] ?? 'Sem categoria',
        'category_id' => isset($row['categoria_id']) ? (int)$row['categoria_id'] : null,
        'image' => store_image_url($row['imagem'] ?? null),
    ];
}

function store_image_url(?string $url): ?string
{
    if (!$url || !str_starts_with($url, 'images/products/')) {
        return null;
    }
    return '../../admin/' . $url;
}
