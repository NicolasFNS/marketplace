<?php

require(__DIR__ . "/../../../src/model/conecta.php");
require_once __DIR__ . "/../../../src/model/security.php";
require_once __DIR__ . "/../../../src/model/auth.php";

require_any_role(['seller', 'admin']);
require_post();

$excluir = filter_input(INPUT_POST, 'excluir', FILTER_VALIDATE_INT);
$csrfPosted = filter_input(INPUT_POST, 'csrf_token', FILTER_SANITIZE_STRING);

if (!validate_csrf_token($csrfPosted)) {
    die('Token CSRF inválido.');
}

if (!$excluir) {
    die("ID inválido.");
}

//start da "transação"
$conn->begin_transaction();
try {
    //verifica permissão
    $userId = current_user_id();
    $userRoles = get_user_roles();
    $isAdmin = in_array('admin', $userRoles);
    
    //busca fornecedor_id do produto
    $stmtCheck = $conn->prepare("SELECT fornecedor_id FROM produtos WHERE id = ?");
    if (!$stmtCheck) throw new Exception('Erro no prepare check: ' . $conn->error);
    $stmtCheck->bind_param('i', $excluir);
    $stmtCheck->execute();
    $resCheck = $stmtCheck->get_result();
    
    if ($resCheck->num_rows === 0) {
        throw new Exception('Produto não encontrado');
    }
    
    $produtoRow = $resCheck->fetch_assoc();
    $produtoFornecedorId = $produtoRow['fornecedor_id'];
    $stmtCheck->close();
    
    //verifica se é seller ou admin (os admins podem deletar qualquer produto, sellers só os seus)
    if (!$isAdmin && $produtoFornecedorId !== $userId) {
        throw new Exception('Você não tem permissão para deletar este produto');
    }
    
    //busca as URLs de imagens
    $stmtSel = $conn->prepare("SELECT url FROM produto_imagens WHERE produto_id = ?");
    if (!$stmtSel) throw new Exception('Erro no prepare select: ' . $conn->error);
    $stmtSel->bind_param('i', $excluir);
    $stmtSel->execute();
    $res = $stmtSel->get_result();
    $urls = [];
    while ($r = $res->fetch_assoc()) {
        $urls[] = $r['url'];
    }
    $stmtSel->close();

    //delete da imagem
    $stmtDelImgs = $conn->prepare("DELETE FROM produto_imagens WHERE produto_id = ?");
    if (!$stmtDelImgs) throw new Exception('Erro no prepare delete imgs: ' . $conn->error);
    $stmtDelImgs->bind_param('i', $excluir);
    $stmtDelImgs->execute();
    $stmtDelImgs->close();

    //delete do produto
    $stmt = $conn->prepare("DELETE FROM produtos WHERE id = ?");
    if (!$stmt) throw new Exception('Erro no SQL prepare: ' . $conn->error);
    $stmt->bind_param("i", $excluir);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        throw new Exception('ID não existe');
    }
    $stmt->close();

    //commit no banco
    $conn->commit();

    //remover os arquivos do disco do banco
    foreach ($urls as $u) {
        $path = __DIR__ . "/../" . $u;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    header("Location: ../pages/index.php");
    exit;

} catch (Exception $e) {
    $conn->rollback();
    echo 'Erro ao excluir: ' . htmlspecialchars($e->getMessage());
}

$conn->close();
?>