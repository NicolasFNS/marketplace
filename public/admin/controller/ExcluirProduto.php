<?php
require_once __DIR__ . '/../../../src/model/conecta.php';
require_once __DIR__ . '/../../../src/model/security.php';
require_once __DIR__ . '/../../../src/model/auth.php';

header('Content-Type: application/json; charset=utf-8');
require_any_role(['seller', 'admin']);
require_post();

function delete_error(string $message, int $status = 400): void
{
    http_response_code($status);
    echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!validate_csrf_token((string)($_POST['csrf_token'] ?? ''))) delete_error('Token CSRF inválido.');
$productId = filter_input(INPUT_POST, 'excluir', FILTER_VALIDATE_INT);
if ($productId === false || $productId === null || $productId < 1) delete_error('ID do produto inválido.');

$userId = current_user_id();
$isAdmin = in_array('admin', get_user_roles(), true);
$stmt = $conn->prepare('SELECT fornecedor_id, nome FROM produtos WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $productId);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$product) delete_error('Produto não encontrado.', 404);
if (!$isAdmin && (int)$product['fornecedor_id'] !== $userId) delete_error('Você não tem permissão para excluir este produto.', 403);

$stmt = $conn->prepare('SELECT url FROM produto_imagens WHERE produto_id = ?');
$stmt->bind_param('i', $productId);
$stmt->execute();
$result = $stmt->get_result();
$imageUrls = [];
while ($row = $result->fetch_assoc()) $imageUrls[] = $row['url'];
$stmt->close();

$conn->begin_transaction();
try {
    $stmt = $conn->prepare('DELETE FROM produto_imagens WHERE produto_id = ?');
    $stmt->bind_param('i', $productId);
    if (!$stmt->execute()) throw new Exception('Falha ao excluir imagens.');
    $stmt->close();

    $stmt = $conn->prepare('DELETE FROM produtos WHERE id = ?');
    $stmt->bind_param('i', $productId);
    if (!$stmt->execute() || $stmt->affected_rows !== 1) throw new Exception('Falha ao excluir produto.');
    $stmt->close();
    $conn->commit();
} catch (Throwable $error) {
    $conn->rollback();
    error_log($error->getMessage());
    delete_error('Não foi possível excluir o produto.', 500);
}

foreach ($imageUrls as $url) {
    if (str_starts_with($url, 'images/products/')) {
        $file = __DIR__ . '/../' . $url;
        if (is_file($file) && !unlink($file)) error_log('Falha ao remover imagem: ' . $file);
    }
}

$logPath = __DIR__ . '/../../../logs/produto_auditoria.log';
$safeName = str_replace(["\n", "\r"], '', (string)$product['nome']);
$entry = sprintf("[%s] usuario_id=%d produto_id=%d nome=%s acao=delete ip=%s resultado=success\n", date('c'), $userId, $productId, $safeName, get_client_ip());
file_put_contents($logPath, $entry, FILE_APPEND | LOCK_EX);
$conn->close();
echo json_encode(['success' => true, 'message' => 'Produto excluído com sucesso.'], JSON_UNESCAPED_UNICODE);
__halt_compiler();
require(__DIR__ . "/../../../src/model/conecta.php");
require_once __DIR__ . "/../../../src/model/security.php";
require_once __DIR__ . "/../../../src/model/auth.php";

require_any_role(['seller', 'admin']);
require_post();

$csrfPosted = $_POST['csrf_token'] ?? '';
if (!validate_csrf_token($csrfPosted)) {
    die('Token CSRF inválido.');
}

$excluir = filter_input(INPUT_POST, 'excluir', FILTER_VALIDATE_INT);
if ($excluir === false || $excluir === null || $excluir < 1) {
    die("ID inválido.");
}

$logPath = __DIR__ . '/../../../logs/produto_auditoria.log';

$conn->begin_transaction();
try {

    $userId = current_user_id();
    if ($userId === false || $userId === null) {
        throw new Exception('Usuário não autenticado.');
    }

    $userRoles = get_user_roles();
    $isAdmin = in_array('admin', $userRoles, true);

    //busca o ID para saber se o usuário tem permissão para deletar o produto
    $stmtCheck = $conn->prepare("SELECT fornecedor_id, nome FROM produtos WHERE id = ?");
    if (!$stmtCheck) throw new Exception('Erro no prepare check: ' . $conn->error);
    $stmtCheck->bind_param('i', $excluir);
    if (!$stmtCheck->execute()) {
        throw new Exception(
            'Erro ao buscar produto: ' . $stmtCheck->error
        );
    }
    $resCheck = $stmtCheck->get_result();

    if ($resCheck->num_rows === 0) {
        throw new Exception('Produto não encontrado');
    }

    //busca o fornecedor do produto
    $produtoRow = $resCheck->fetch_assoc();
    $produtoFornecedorId = (int)$produtoRow['fornecedor_id'];
    $nomeProduto = (string)$produtoRow['nome'];
    $stmtCheck->close();

    if (!$isAdmin && $produtoFornecedorId !== (int)$userId) {
        throw new Exception('Você não tem permissão para deletar este produto');
    }

    //busca imagens associadas ao produto antes de deletar
    $stmtSel = $conn->prepare("SELECT url FROM produto_imagens WHERE produto_id = ?");
    if (!$stmtSel) throw new Exception('Erro no prepare select: ' . $conn->error);
    $stmtSel->bind_param('i', $excluir);
    if (!$stmtSel->execute()) {
        throw new Exception(
            'Erro ao buscar imagens: ' . $stmtSel->error
        );
    }
    $res = $stmtSel->get_result();
    $urls = [];
    while ($r = $res->fetch_assoc()) {
        $urls[] = $r['url'];
    }
    $stmtSel->close();

    //exclui as imagens associadas ao produto
    $stmtDelImgs = $conn->prepare("DELETE FROM produto_imagens WHERE produto_id = ?");
    if (!$stmtDelImgs) throw new Exception('Erro no prepare delete imgs: ' . $conn->error);
    $stmtDelImgs->bind_param('i', $excluir);
    if (!$stmtDelImgs->execute()) { throw new Exception( 'Erro ao excluir imagens: ' . $stmtDelImgs->error ); }
    $stmtDelImgs->close();

    //exclui o produto
    $stmt = $conn->prepare("DELETE FROM produtos WHERE id = ?");
    if (!$stmt) throw new Exception('Erro no SQL prepare: ' . $conn->error);
    $stmt->bind_param("i", $excluir);
    if (!$stmt->execute()) { throw new Exception( 'Erro ao excluir produto: ' . $stmt->error ); }
    if ($stmt->affected_rows === 0) {
        throw new Exception('ID não existe');
    }
    $stmt->close();
    $conn->commit();

} catch (Exception $e) {
    //desfaz alterações no banco
    $conn->rollback();
    //registra erro
    error_log( 'Erro ao excluir produto ID ' . $excluir . ': ' . $e->getMessage() );
    $conn->close();
    die('Não foi possível excluir o produto.');
}
//audit
$nomeSeguro = str_replace( ["\n", "\r"], '', $nomeProduto );
$logEntry = sprintf( "[%s] usuario_id=%s produto_id=%s nome=%s acao=delete ip=%s resultado=success\n", date('c'), (int)$userId, $excluir, $nomeSeguro, get_client_ip() );
if ( file_put_contents( $logPath, $logEntry, FILE_APPEND | LOCK_EX ) === false ) {
    error_log( 'Falha ao gravar auditoria da exclusão do produto ID ' . $excluir );
}

//remover arquivos de imagem do servidor
foreach ($urls as $u) {
    if (!str_starts_with($u, 'images/products/')) {
         error_log( 'URL de imagem inválida ao excluir produto ID ' . $excluir . ': ' . $u ); continue;
    }
    $path = __DIR__ . "/../" . $u;
    if (is_file($path)) {
        if (!unlink($path)) {
            error_log( 'Não foi possível excluir imagem: ' . $path );
        }
    }
}

$conn->close();
header('Location: ../pages/index.php');
exit;
?>