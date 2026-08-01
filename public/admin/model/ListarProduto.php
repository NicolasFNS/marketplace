<?php
require_once __DIR__ . '/../../../src/model/conecta.php';
require_once __DIR__ . '/../../../src/model/security.php';
require_once __DIR__ . '/../../../src/model/auth.php';
require_any_role(['seller', 'admin']);

$csrfVal = htmlspecialchars($_SESSION['csrf_token'] ?? '');

//prepara a query filtrando por role
$userId = current_user_id();
$userRoles = get_user_roles();
$isAdmin = in_array('admin', $userRoles);

$sql = "SELECT p.id, p.nome, p.preco, p.descricao, p.estoque, p.status,
    (SELECT url FROM produto_imagens pi WHERE pi.produto_id = p.id ORDER BY pi.ordem ASC LIMIT 1) AS imagem
    FROM produtos p
    WHERE " . ($isAdmin ? "1=1" : "p.fornecedor_id = ?") . "
    ORDER BY p.id DESC";

/*executar query com bind parameters se for um seller 
substituindo o ? em p.fornecedor_id = ? pelo id do usuário
então seller só verá listado os produtos que ele mesmo cadastrou
se for admin, executa sem bind parameters para poder pegar todos os produtos
*/
if ($isAdmin) {
    $result = $conn->query($sql);
} else {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
}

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
                "<form method='post' action='../controller/ExcluirProduto.php' onsubmit=\"return confirm('Confirma exclusão?');\">",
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

if (!$isAdmin && isset($stmt)) {
    $stmt->close();
}
$conn->close();
?>