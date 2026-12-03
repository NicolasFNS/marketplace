<?php
require_once __DIR__ . '/../../../src/model/security.php';
require_once __DIR__ . '/../../../src/model/conecta.php';
require_once __DIR__ . '/../../../src/model/auth.php';
require_once __DIR__ . '/../../../src/model/store.php';

header('Content-Type: application/json; charset=utf-8');

function store_json(bool $success, array $data = [], int $status = 200): void
{
    http_response_code($status);
    echo json_encode(['success' => $success] + $data, JSON_UNESCAPED_UNICODE);
    exit;
}

function store_user_id(): int
{
    if (!is_logged_in()) {
        store_json(false, ['message' => 'Entre na sua conta para continuar.'], 401);
    }
    return (int)current_user_id();
}

function store_buyer_id(): int
{
    $userId = store_user_id();
    if (!in_array('buyer', get_user_roles(), true)) {
        store_json(false, ['message' => 'Esta ação está disponível para contas de comprador.'], 403);
    }
    return $userId;
}

function store_post_action(): string
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        store_json(false, ['message' => 'Método não permitido.'], 405);
    }
    if (!validate_csrf_token((string)($_POST['csrf_token'] ?? ''))) {
        store_json(false, ['message' => 'Sessão de segurança expirada. Atualize a página e tente novamente.'], 400);
    }
    return strtolower(trim((string)($_POST['action'] ?? '')));
}

function store_positive_int(string $key, int $min = 1, int $max = 999): int
{
    $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT);
    if ($value === false || $value === null || $value < $min || $value > $max) {
        throw new StoreOperationException('Confira os dados enviados.');
    }
    return $value;
}

function store_order_history(mysqli $conn, int $userId): array
{
    $stmt = $conn->prepare(
        'SELECT p.id, p.status, p.metodo_entrega, p.subtotal, p.frete, p.total, p.data_criacao,
                e.cidade, e.estado, pg.metodo AS pagamento_metodo, pg.status AS pagamento_status
         FROM pedidos p
         JOIN enderecos e ON e.id = p.endereco_id
         LEFT JOIN pagamentos pg ON pg.pedido_id = p.id
         WHERE p.cliente_id = ? AND p.deleted_at IS NULL
         ORDER BY p.id DESC'
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $orders = [];

    while ($row = $result->fetch_assoc()) {
        $orderId = (int)$row['id'];
        $itemsStmt = $conn->prepare(
            'SELECT ip.quantidade, ip.preco_unitario, p.nome
             FROM itens_pedido ip
             JOIN produtos p ON p.id = ip.produto_id
             WHERE ip.pedido_id = ?
             ORDER BY ip.id'
        );
        $itemsStmt->bind_param('i', $orderId);
        $itemsStmt->execute();
        $itemsResult = $itemsStmt->get_result();
        $items = [];
        while ($item = $itemsResult->fetch_assoc()) {
            $items[] = [
                'name' => $item['nome'],
                'quantity' => (int)$item['quantidade'],
                'unit_price' => (float)$item['preco_unitario'],
            ];
        }
        $itemsStmt->close();

        $orders[] = [
            'id' => $orderId,
            'status' => $row['status'],
            'delivery_method' => $row['metodo_entrega'],
            'subtotal' => (float)$row['subtotal'],
            'shipping' => (float)$row['frete'],
            'total' => (float)$row['total'],
            'created_at' => $row['data_criacao'],
            'city' => $row['cidade'],
            'state' => $row['estado'],
            'payment_method' => $row['pagamento_metodo'],
            'payment_status' => $row['pagamento_status'],
            'items' => $items,
        ];
    }
    $stmt->close();
    return $orders;
}

$action = strtolower(trim((string)($_GET['action'] ?? $_POST['action'] ?? '')));
$transactionOpen = false;

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if ($action === 'categories') {
            store_json(true, ['categories' => store_categories($conn)]);
        }

        if ($action === 'products') {
            $categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);
            if ($categoryId === false || $categoryId !== null && $categoryId < 1) {
                throw new StoreOperationException('Categoria inválida.');
            }
            $search = trim((string)($_GET['q'] ?? ''));
            if (mb_strlen($search) > 100) {
                $search = mb_substr($search, 0, 100);
            }
            $sort = (string)($_GET['sort'] ?? 'recent');
            store_json(true, [
                'products' => store_products($conn, $search, $categoryId, $sort),
                'categories' => store_categories($conn),
            ]);
        }

        if ($action === 'product') {
            $productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if ($productId === false || $productId === null || $productId < 1) {
                throw new StoreOperationException('Produto inválido.');
            }
            $product = store_product($conn, $productId);
            if ($product === null) {
                throw new StoreOperationException('Este produto não está disponível.', 404);
            }
            $canContactSeller = is_logged_in() && in_array('buyer', get_user_roles(), true);
            $product['can_contact_seller'] = $canContactSeller;
            if (!$canContactSeller) {
                unset($product['seller_email']);
            }
            store_json(true, ['product' => $product]);
        }

        if ($action === 'cart') {
            $userId = store_buyer_id();
            store_json(true, ['cart' => store_cart($conn, $userId)]);
        }
        if ($action === 'profile') {
            $userId = store_user_id();
            $stmt = $conn->prepare('SELECT nome, email, data_criacao FROM usuarios WHERE id = ? AND deleted_at IS NULL LIMIT 1');
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $profile = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$profile) {
                throw new StoreOperationException('Conta não encontrada.', 404);
            }
            store_json(true, ['profile' => [
                'name' => $profile['nome'],
                'email' => $profile['email'],
                'created_at' => $profile['data_criacao'],
            ]]);
        }
        if ($action === 'orders') {
            $userId = store_buyer_id();
            store_json(true, ['orders' => store_order_history($conn, $userId)]);
        }
        throw new StoreOperationException('Ação não encontrada.', 404);
    }

    $action = store_post_action();
    $userId = $action === 'profile_update' ? store_user_id() : store_buyer_id();

    if ($action === 'cart_add' || $action === 'cart_set') {
        $productId = store_positive_int('product_id');
        $quantity = store_positive_int('quantity');
        $conn->begin_transaction();
        $transactionOpen = true;
        $productStmt = $conn->prepare(
            "SELECT estoque FROM produtos
             WHERE id = ? AND status = 'ativo' AND deleted_at IS NULL
             FOR UPDATE"
        );
        $productStmt->bind_param('i', $productId);
        $productStmt->execute();
        $product = $productStmt->get_result()->fetch_assoc();
        $productStmt->close();
        if (!$product) {
            throw new StoreOperationException('Este produto não está disponível.', 404);
        }

        $cartId = store_cart_id($conn, $userId, true);
        $currentQuantity = 0;
        if ($action === 'cart_add') {
            $currentStmt = $conn->prepare('SELECT quantidade FROM itens_carrinho WHERE carrinho_id = ? AND produto_id = ? FOR UPDATE');
            $currentStmt->bind_param('ii', $cartId, $productId);
            $currentStmt->execute();
            $current = $currentStmt->get_result()->fetch_assoc();
            $currentQuantity = (int)($current['quantidade'] ?? 0);
            $currentStmt->close();
            $quantity += $currentQuantity;
        }
        if ($quantity > (int)$product['estoque']) {
            throw new StoreOperationException('A quantidade solicitada excede o estoque disponível.');
        }

        $itemStmt = $conn->prepare(
            'INSERT INTO itens_carrinho (carrinho_id, produto_id, quantidade)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE quantidade = VALUES(quantidade)'
        );
        $itemStmt->bind_param('iii', $cartId, $productId, $quantity);
        $itemStmt->execute();
        $itemStmt->close();
        $conn->commit();
        $transactionOpen = false;
        store_json(true, ['message' => 'Produto adicionado ao carrinho.', 'cart' => store_cart($conn, $userId)]);
    }

    if ($action === 'cart_remove') {
        $productId = store_positive_int('product_id');
        $cartId = store_cart_id($conn, $userId);
        if ($cartId !== null) {
            $stmt = $conn->prepare('DELETE FROM itens_carrinho WHERE carrinho_id = ? AND produto_id = ?');
            $stmt->bind_param('ii', $cartId, $productId);
            $stmt->execute();
            $stmt->close();
        }
        store_json(true, ['message' => 'Item removido do carrinho.', 'cart' => store_cart($conn, $userId)]);
    }

    if ($action === 'checkout') {
        $addressId = store_positive_int('address_id');
        $deliveryMethod = (string)($_POST['delivery_method'] ?? '');
        $paymentMethod = (string)($_POST['payment_method'] ?? '');
        if (!in_array($deliveryMethod, ['padrao', 'retirada'], true)) {
            throw new StoreOperationException('Selecione uma forma de entrega válida.');
        }
        if (!in_array($paymentMethod, ['pix', 'boleto', 'cartao'], true)) {
            throw new StoreOperationException('Selecione uma forma de pagamento válida.');
        }

        $conn->begin_transaction();
        $transactionOpen = true;
        $addressStmt = $conn->prepare('SELECT id FROM enderecos WHERE id = ? AND usuario_id = ? FOR UPDATE');
        $addressStmt->bind_param('ii', $addressId, $userId);
        $addressStmt->execute();
        $address = $addressStmt->get_result()->fetch_assoc();
        $addressStmt->close();
        if (!$address) {
            throw new StoreOperationException('Selecione um endereço pertencente à sua conta.');
        }

        $cartId = store_cart_id($conn, $userId);
        if ($cartId === null) {
            throw new StoreOperationException('Seu carrinho está vazio.');
        }
        $itemsStmt = $conn->prepare(
            "SELECT p.id, p.nome, p.preco, p.estoque, ic.quantidade
             FROM itens_carrinho ic
             JOIN produtos p ON p.id = ic.produto_id
             WHERE ic.carrinho_id = ? AND p.status = 'ativo' AND p.deleted_at IS NULL
             FOR UPDATE"
        );
        $itemsStmt->bind_param('i', $cartId);
        $itemsStmt->execute();
        $itemsResult = $itemsStmt->get_result();
        $items = [];
        $subtotalCents = 0;
        while ($row = $itemsResult->fetch_assoc()) {
            $quantity = (int)$row['quantidade'];
            if ($quantity < 1 || $quantity > (int)$row['estoque']) {
                throw new StoreOperationException('O estoque de um item mudou. Atualize o carrinho e tente novamente.');
            }
            $unitCents = (int)round((float)$row['preco'] * 100);
            $subtotalCents += $unitCents * $quantity;
            $items[] = [
                'id' => (int)$row['id'],
                'name' => $row['nome'],
                'price' => $unitCents / 100,
                'quantity' => $quantity,
            ];
        }
        $itemsStmt->close();
        if ($items === []) {
            throw new StoreOperationException('Seu carrinho está vazio ou contém itens indisponíveis.');
        }

        $subtotal = $subtotalCents / 100;
        $shipping = 0.0;
        $total = $subtotal + $shipping;
        $orderStmt = $conn->prepare(
            "INSERT INTO pedidos (cliente_id, endereco_id, status, metodo_entrega, subtotal, frete, total)
             VALUES (?, ?, 'pendente', ?, ?, ?, ?)"
        );
        $orderStmt->bind_param('iisddd', $userId, $addressId, $deliveryMethod, $subtotal, $shipping, $total);
        $orderStmt->execute();
        $orderId = (int)$conn->insert_id;
        $orderStmt->close();

        $orderItemStmt = $conn->prepare(
            'INSERT INTO itens_pedido (pedido_id, produto_id, quantidade, preco_unitario, observacao)
             VALUES (?, ?, ?, ?, NULL)'
        );
        $stockStmt = $conn->prepare('UPDATE produtos SET estoque = estoque - ? WHERE id = ? AND estoque >= ?');
        foreach ($items as $item) {
            $orderItemStmt->bind_param('iiid', $orderId, $item['id'], $item['quantity'], $item['price']);
            $orderItemStmt->execute();
            $stockStmt->bind_param('iii', $item['quantity'], $item['id'], $item['quantity']);
            $stockStmt->execute();
            if ($stockStmt->affected_rows !== 1) {
                throw new StoreOperationException('O estoque de um item acabou durante a finalização.');
            }
        }
        $orderItemStmt->close();
        $stockStmt->close();

        $historyStmt = $conn->prepare(
            "INSERT INTO historico_status (pedido_id, status, observacao)
             VALUES (?, 'pendente', 'Pedido registrado; aguardando confirmação de pagamento.')"
        );
        $historyStmt->bind_param('i', $orderId);
        $historyStmt->execute();
        $historyStmt->close();

        $paymentStmt = $conn->prepare(
            "INSERT INTO pagamentos (pedido_id, metodo, valor, status)
             VALUES (?, ?, ?, 'pendente')"
        );
        $paymentStmt->bind_param('isd', $orderId, $paymentMethod, $total);
        $paymentStmt->execute();
        $paymentStmt->close();

        $clearStmt = $conn->prepare('DELETE FROM itens_carrinho WHERE carrinho_id = ?');
        $clearStmt->bind_param('i', $cartId);
        $clearStmt->execute();
        $clearStmt->close();
        $conn->commit();
        $transactionOpen = false;

        store_json(true, [
            'message' => 'Pedido registrado. O pagamento está pendente; nenhuma cobrança foi processada.',
            'order_id' => $orderId,
            'payment_status' => 'pendente',
        ], 201);
    }

    if ($action === 'profile_update') {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new StoreOperationException('Informe um nome e um e-mail válidos.');
        }

        $check = $conn->prepare('SELECT id FROM usuarios WHERE email = ? AND id <> ? LIMIT 1');
        $check->bind_param('si', $email, $userId);
        $check->execute();
        $exists = $check->get_result()->fetch_assoc();
        $check->close();
        if ($exists) {
            throw new StoreOperationException('Este e-mail já está sendo usado por outra conta.');
        }

        $stmt = $conn->prepare('UPDATE usuarios SET nome = ?, email = ? WHERE id = ? AND deleted_at IS NULL');
        $stmt->bind_param('ssi', $name, $email, $userId);
        $stmt->execute();
        $stmt->close();
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
        store_json(true, ['message' => 'Perfil atualizado.', 'profile' => ['name' => $name, 'email' => $email]]);
    }

    throw new StoreOperationException('Ação não encontrada.', 404);
} catch (StoreOperationException $error) {
    if ($transactionOpen) {
        $conn->rollback();
    }
    store_json(false, ['message' => $error->getMessage()], $error->getHttpStatus());
} catch (mysqli_sql_exception $error) {
    if ($transactionOpen) {
        $conn->rollback();
    }
    error_log('Store database error: ' . $error->getMessage());
    store_json(false, ['message' => 'Não foi possível concluir a operação no banco de dados.'], 500);
} catch (Throwable $error) {
    if ($transactionOpen) {
        $conn->rollback();
    }
    error_log('Store application error: ' . $error->getMessage());
    store_json(false, ['message' => 'Ocorreu um erro inesperado. Tente novamente.'], 500);
}
