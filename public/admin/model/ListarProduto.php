<?php
require_once __DIR__ . '/../../../src/model/conecta.php';
require_once __DIR__ . '/../../../src/model/auth.php';

header('Content-Type: application/json; charset=utf-8');
require_auth();

$userId = current_user_id();
$isAdmin = in_array('admin', get_user_roles(), true);
$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$sql = 'SELECT p.id, p.nome, p.preco, p.descricao, p.estoque, p.status,
    (SELECT pi.url FROM produto_imagens pi WHERE pi.produto_id = p.id ORDER BY pi.ordem ASC, pi.id ASC LIMIT 1) AS imagem
    FROM produtos p
    WHERE (? = 1 OR p.fornecedor_id = ?)';

if ($productId !== false && $productId !== null && $productId > 0) {
    $sql .= ' AND p.id = ?';
}
$sql .= ' ORDER BY p.id DESC';

$stmt = $conn->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro ao preparar a consulta.'], JSON_UNESCAPED_UNICODE);
    $conn->close();
    exit;
}

$adminFlag = $isAdmin ? 1 : 0;
if ($productId !== false && $productId !== null && $productId > 0) {
    $stmt->bind_param('iii', $adminFlag, $userId, $productId);
} else {
    $stmt->bind_param('ii', $adminFlag, $userId);
}

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro ao consultar produtos.'], JSON_UNESCAPED_UNICODE);
    $stmt->close();
    $conn->close();
    exit;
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
        'imagem' => $row['imagem'] ? '../images/products/' . basename($row['imagem']) : null,
    ];
}

$stmt->close();
$conn->close();

if ($productId !== false && $productId !== null && $productId > 0) {
    if (!$products) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Produto não encontrado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode(['success' => true, 'product' => $products[0]], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => true, 'products' => $products], JSON_UNESCAPED_UNICODE);
__halt_compiler();
require_once __DIR__ . '/../../../src/model/conecta.php';
require_once __DIR__ . '/../../../src/model/security.php';
require_once __DIR__ . '/../../../src/model/auth.php';
require_any_role(['seller', 'admin']);

$csrfVal = htmlspecialchars($_SESSION['csrf_token'] ?? '');
$userId = current_user_id();
$userRoles = get_user_roles();
$isAdmin = in_array('admin', $userRoles, true);

$sql = "SELECT p.id, p.nome, p.preco, p.descricao, p.estoque, p.status,
    (SELECT url FROM produto_imagens pi WHERE pi.produto_id = p.id ORDER BY pi.ordem ASC LIMIT 1) AS imagem
    FROM produtos p
    WHERE (? = 1 OR p.fornecedor_id = ?)
    ORDER BY p.id DESC";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo "<tr><td colspan='8'>Erro ao listar produtos.</td></tr>";
    $conn->close();
    exit;
}

$adminFlag = $isAdmin ? 1 : 0;
$stmt->bind_param('ii', $adminFlag, $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $img = $row['imagem'] ? htmlspecialchars($row['imagem']) : '';
        $imgTag = $img ? "<img src='../" . $img . "' alt='" . htmlspecialchars($row['nome']) . "' style='max-width:120px;'>" : '';

        echo "<tr>",
            "<td>" . htmlspecialchars($row['id']) . "</td>",
            "<td>" . htmlspecialchars($row['nome']) . "</td>",
            "<td>" . htmlspecialchars($row['preco']) . "</td>",
            "<td>" . htmlspecialchars($row['descricao']) . "</td>",
            "<td>" . htmlspecialchars($row['estoque']) . "</td>",
            "<td>" . htmlspecialchars($row['status']) . "</td>",
            "<td>" . $imgTag . "</td>",
            "<td>",
                "<form method='get' action='../pages/EditarProduto.php' style='display:inline;'>",
                "<input type='hidden' name='id' value='" . htmlspecialchars($row['id']) . "'>",
                "<button type='submit'>Editar</button>",
                "</form>",
                "<form method='post' action='../controller/ExcluirProduto.php' onsubmit=\"return confirm('Confirma exclusão permanente deste produto?');\">",
                "<input type='hidden' name='excluir' value='" . htmlspecialchars($row['id']) . "'/>",
                "<input type='hidden' name='csrf_token' value='" . $csrfVal . "'/>",
                "<input type='submit' value='Apagar' />",
                "</form>",
            "</td>",
        "</tr>";
    }
} else {
    echo "<tr><td colspan='8'>0 resultados</td></tr>";
}

$stmt->close();
$conn->close();
?>