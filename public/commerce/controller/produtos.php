<?php
//define o header para JSON e UTF-8, para evitar problemas de acentuação
header('Content-Type: application/json; charset=utf-8');

//apenas GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['erro' => 'Método não permitido']);
    exit;
}

require_once __DIR__ . '/../../../src/model/conecta.php';

if (!isset($conn) || $conn === null) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro ao conectar ao banco']);
    exit;
}

$sql = "SELECT p.id, p.nome, p.preco, p.descricao, p.estoque, p.status,
    u.email AS email,
    (SELECT url FROM produto_imagens pi WHERE pi.produto_id = p.id ORDER BY pi.ordem ASC LIMIT 1) AS imagem
    FROM produtos p
    JOIN usuarios u ON u.id = p.fornecedor_id
    WHERE p.status = 'ativo'
    ORDER BY p.id DESC
    LIMIT 100";

$result = $conn->query($sql);

$data = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        //só mostra campos sem dados sensíveis
        $data[] = [
            'id' => (int)$row['id'],
            'nome' => $row['nome'],
            'preco' => (float)$row['preco'],
            'descricao' => $row['descricao'],
            'estoque' => (int)$row['estoque'],
            'imagem' => $row['imagem'] ? '../../admin/' . $row['imagem'] : null,
            'email' => $row['email'],
        ];
    }
}

echo json_encode($data, JSON_UNESCAPED_UNICODE);

$conn->close();
?>
