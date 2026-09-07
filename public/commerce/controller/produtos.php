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
    u.id AS fornecedor_id,
    u.email AS email
    FROM produtos p
    LEFT JOIN usuarios u ON u.id = p.fornecedor_id
    WHERE p.status = 'ativo'
    ORDER BY p.id DESC
    LIMIT 100";

$result = $conn->query($sql);
if ($result === false) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro ao consultar produtos']);
    $conn->close();
    exit;
}

$data = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $fornecedorId = (int)$row['fornecedor_id'];

        // Carregar endereços do fornecedor
        $addressSql = "SELECT id, logradouro, numero, bairro, cidade, estado, cep FROM enderecos WHERE usuario_id = ? ORDER BY principal DESC";
        $addressStmt = $conn->prepare($addressSql);
        $addressStmt->bind_param('i', $fornecedorId);
        $addressStmt->execute();
        $addressResult = $addressStmt->get_result();

        $addresses = [];
        while ($addrRow = $addressResult->fetch_assoc()) {
            $endereco = trim(implode(', ', array_filter([
                $addrRow['logradouro'],
                $addrRow['numero'],
                $addrRow['bairro'],
                $addrRow['cidade'],
                $addrRow['estado'],
                $addrRow['cep'] ? 'CEP ' . $addrRow['cep'] : null,
            ], fn($value) => $value !== null && $value !== '')));

            $addresses[] = [
                'id' => (int)$addrRow['id'],
                'endereco' => $endereco !== '' ? $endereco : 'Não especificado',
            ];
        }
        $addressStmt->close();

        // Carregar primeira imagem
        $imagemSql = "SELECT url FROM produto_imagens WHERE produto_id = ? ORDER BY ordem ASC LIMIT 1";
        $imagemStmt = $conn->prepare($imagemSql);
        $imagemStmt->bind_param('i', $row['id']);
        $imagemStmt->execute();
        $imagemResult = $imagemStmt->get_result();
        $imagemRow = $imagemResult->fetch_assoc();
        $imagemStmt->close();

        $data[] = [
            'id' => (int)$row['id'],
            'nome' => $row['nome'],
            'preco' => (float)$row['preco'],
            'descricao' => $row['descricao'],
            'estoque' => (int)$row['estoque'],
            'email' => $row['email'] ?? null,
            'enderecos' => $addresses,
            'imagem' => $imagemRow && $imagemRow['url'] ? '../../admin/' . $imagemRow['url'] : null,
        ];
    }
}

echo json_encode($data, JSON_UNESCAPED_UNICODE);

$conn->close();
?>
