<?php
require_once __DIR__ . '/../../../src/model/conecta.php';
require_once __DIR__ . '/../../../src/model/security.php';
require_once __DIR__ . '/../../../src/model/auth.php';

header('Content-Type: application/json; charset=utf-8');
require_any_role(['seller', 'admin']);
require_post();

function update_error(string $message, int $status = 400): void
{
    http_response_code($status);
    echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!validate_csrf_token((string)($_POST['csrf_token'] ?? ''))) update_error('Token CSRF inválido.');
$productId = filter_input(INPUT_POST, 'produto_id', FILTER_VALIDATE_INT);
if ($productId === false || $productId === null || $productId < 1) update_error('ID do produto inválido.');

$userId = current_user_id();
$isAdmin = in_array('admin', get_user_roles(), true);
$stmt = $conn->prepare('SELECT fornecedor_id FROM produtos WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $productId);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$product) update_error('Produto não encontrado.', 404);
if (!$isAdmin && (int)$product['fornecedor_id'] !== $userId) update_error('Você não tem permissão para editar este produto.', 403);

$name = trim((string)($_POST['nome'] ?? ''));
$price = filter_var($_POST['preco'] ?? '', FILTER_VALIDATE_FLOAT);
$description = trim((string)($_POST['descricao'] ?? ''));
$stock = filter_var($_POST['estoque'] ?? '', FILTER_VALIDATE_INT);
$status = strtolower(trim((string)($_POST['status'] ?? '')));
if (mb_strlen($name) < 2 || mb_strlen($name) > 100) update_error('Nome do produto inválido.');
if ($price === false || $price <= 0) update_error('Preço inválido.');
if (mb_strlen($description) < 5 || mb_strlen($description) > 2000) update_error('Descrição do produto inválida.');
if ($stock === false || $stock < 0) update_error('Estoque inválido.');
if (!in_array($status, ['ativo', 'inativo'], true)) update_error('Status inválido.');

$newFile = null;
$newUrl = null;
$oldUrl = null;
if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['imagem'];
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || $file['size'] > 9000000) update_error('Arquivo de imagem inválido ou muito grande.');
    $imageInfo = getimagesize($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    if ($imageInfo === false || !isset($extensions[$imageInfo['mime']])) update_error('Formato de imagem não permitido.');
    $targetDir = __DIR__ . '/../images/products/';
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) update_error('Falha ao criar diretório de imagens.', 500);
    $newFile = $targetDir . bin2hex(random_bytes(12)) . '.' . $extensions[$imageInfo['mime']];
    $newUrl = 'images/products/' . basename($newFile);
    if (!move_uploaded_file($file['tmp_name'], $newFile) || !chmod($newFile, 0644)) {
        if (is_file($newFile)) unlink($newFile);
        update_error('Não foi possível salvar a imagem.', 500);
    }
}

$conn->begin_transaction();
try {
    $stmt = $conn->prepare('UPDATE produtos SET nome = ?, descricao = ?, preco = ?, estoque = ?, status = ? WHERE id = ?');
    if (!$stmt) throw new Exception('Falha ao preparar produto.');
    $stmt->bind_param('ssdisi', $name, $description, $price, $stock, $status, $productId);
    if (!$stmt->execute()) throw new Exception('Falha ao atualizar produto.');
    $stmt->close();

    if ($newUrl !== null) {
        $stmt = $conn->prepare('SELECT id, url FROM produto_imagens WHERE produto_id = ? ORDER BY ordem ASC, id ASC LIMIT 1');
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $oldImage = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($oldImage) {
            $oldUrl = $oldImage['url'];
            $stmt = $conn->prepare('UPDATE produto_imagens SET url = ? WHERE id = ?');
            $stmt->bind_param('si', $newUrl, $oldImage['id']);
        } else {
            $stmt = $conn->prepare('INSERT INTO produto_imagens (produto_id, url, legenda, ordem) VALUES (?, ?, NULL, 0)');
            $stmt->bind_param('is', $productId, $newUrl);
        }
        if (!$stmt->execute()) throw new Exception('Falha ao atualizar imagem.');
        $stmt->close();
    }
    $conn->commit();
} catch (Throwable $error) {
    $conn->rollback();
    if ($newFile !== null && is_file($newFile)) unlink($newFile);
    error_log($error->getMessage());
    update_error('Não foi possível atualizar o produto.', 500);
}

if ($oldUrl !== null && str_starts_with($oldUrl, 'images/products/')) {
    $oldFile = __DIR__ . '/../' . $oldUrl;
    if (is_file($oldFile)) unlink($oldFile);
}
$conn->close();
echo json_encode(['success' => true, 'message' => 'Produto atualizado com sucesso.'], JSON_UNESCAPED_UNICODE);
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

$produto_id = filter_input(INPUT_POST, 'produto_id', FILTER_VALIDATE_INT);
if ($produto_id === false || $produto_id === null || $produto_id < 1) {
    die('ID do produto inválido.');
}

$userId = current_user_id();
if ($userId === false || $userId === null) {
    die('Usuário não autenticado.');
}

$userRoles = get_user_roles();
$isAdmin = in_array('admin', $userRoles, true);

//busca produto e proprietário
$stmt = $conn->prepare("SELECT fornecedor_id FROM produtos WHERE id = ?");
if (!$stmt) {
    die('Erro ao preparar consulta.');
}

$stmt->bind_param('i', $produto_id);
if (!$stmt->execute()) {
    $stmt->close();
    $conn->close();

    die('Erro ao buscar produto.');
}

$result = $stmt->get_result();
if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();

    die('Produto não encontrado.');
}

$produto = $result->fetch_assoc();
$stmt->close();

//seller só pode editar seus próprios produtos
if (!$isAdmin && (int)$produto['fornecedor_id'] !== (int)$userId) {
    $conn->close();

    die('Você não tem permissão para editar este produto.');
}

//dados
$nome = trim((string)($_POST['nome'] ?? ''));
$preco = filter_var($_POST['preco'] ?? '', FILTER_VALIDATE_FLOAT);
$descricao = trim((string)($_POST['descricao'] ?? ''));
$estoque = filter_var($_POST['estoque'] ?? '', FILTER_VALIDATE_INT);
$status = strtolower(trim((string)($_POST['status'] ?? '')));

//validações
if (mb_strlen($nome) < 2 || mb_strlen($nome) > 100) {
    die('Nome do produto inválido.');
}

if ($preco === false || $preco <= 0) {
    die('Preço inválido.');
}

if (mb_strlen($descricao) < 5 || mb_strlen($descricao) > 2000) {
    die('Descrição do produto inválida.');
}

if ($estoque === false || $estoque < 0) {
    die('Estoque inválido.');
}

if (!in_array($status, ['ativo', 'inativo'], true)) {
    die('Status inválido.');
}

//ve se a imagem é nova
$novaImagem = false;

if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] !== UPLOAD_ERR_NO_FILE) {
    if ($_FILES['imagem']['error'] !== UPLOAD_ERR_OK) {
        die('Erro no upload da imagem.');
    }
    $novaImagem = true;
}


//prepara imagem nova
$targetFile = null;
$urlParaBanco = null;

if ($novaImagem) {
    $tmpPath = $_FILES['imagem']['tmp_name'];

    if (!is_uploaded_file($tmpPath)) {
        die('Upload inválido.');
    }

    if ($_FILES['imagem']['size'] > 9000000) {
        die('Arquivo muito grande.');
    }
    //verifica se é imagem
    $check = getimagesize($tmpPath);
    if ($check === false) {
        die('Arquivo enviado não é uma imagem válida.');
    }

    $tiposPermitidos = ['image/jpeg' => 'jpg', 'image/png'  => 'png'];
    $mime = $check['mime'];

    if (!isset($tiposPermitidos[$mime])) {
        die('Formato de imagem não permitido.');
    }

    $extensao = $tiposPermitidos[$mime];

    //diretório
    $targetDir = __DIR__ . "/../images/products/";

    if (!is_dir($targetDir)) {
        if (!mkdir($targetDir, 0755, true)) {
            die('Falha ao criar diretório de imagens.');
        }
    }

    //nome aleatório
    $novoNome = bin2hex(random_bytes(12)) . '.' . $extensao;
    $targetFile = $targetDir . $novoNome;

    //move nova imagem
    if (!move_uploaded_file($tmpPath, $targetFile)) {
        die('Erro ao mover arquivo.');
    }

    //permissão
    if (!chmod($targetFile, 0644)) {
        unlink($targetFile);
        die('Erro ao definir permissão do arquivo.');
    }

    //caminho
    $urlParaBanco = 'images/products/' . $novoNome;
}

$conn->begin_transaction();

try {
    //atualiza
    $stmt = $conn->prepare("UPDATE produtos SET nome = ?, descricao = ?, preco = ?, estoque = ?, status = ? WHERE id = ?");
    if (!$stmt) {
        throw new Exception('Erro no prepare update: ' . $conn->error);
    }

    $stmt->bind_param('ssdisi', $nome, $descricao, $preco, $estoque, $status, $produto_id);
    if (!$stmt->execute()) {
        throw new Exception('Erro ao atualizar produto: ' . $stmt->error);
    }

    $stmt->close();

    if ($novaImagem) {
        //busca imagem atual
        $stmtImg = $conn->prepare("SELECT id, url FROM produto_imagens WHERE produto_id = ? ORDER BY ordem ASC LIMIT 1");

        if (!$stmtImg) {
            throw new Exception('Erro ao buscar imagem atual: ' . $conn->error);
        }

        $stmtImg->bind_param('i', $produto_id);

        if (!$stmtImg->execute()) {
            throw new Exception('Erro ao buscar imagem atual: ' . $stmtImg->error);
        }

        $resultImg = $stmtImg->get_result();

        $imagemAtual = null;

        if ($resultImg->num_rows > 0) {
            $imagemAtual = $resultImg->fetch_assoc();
        }

        $stmtImg->close();


        //atualiza url
        if ($imagemAtual) {
            $stmtUpdateImg = $conn->prepare("UPDATE produto_imagens SET url = ? WHERE id = ?");
            if (!$stmtUpdateImg) {
                throw new Exception('Erro no prepare update imagem: ' . $conn->error);
            }

            $stmtUpdateImg->bind_param('si', $urlParaBanco, $imagemAtual['id']);
            if (!$stmtUpdateImg->execute()) {
                throw new Exception('Erro ao atualizar imagem: ' . $stmtUpdateImg->error);
            }

            $stmtUpdateImg->close();

            //guarda url da imagem antiga para remoção posterior
            $imagemAntiga = $imagemAtual['url'];

        } else {
            //não existe imagem
            $legenda = null;
            $ordem = 0;

            $stmtInsertImg = $conn->prepare("INSERT INTO produto_imagens (produto_id, url, legenda, ordem) VALUES (?, ?, ?, ?)");
            if (!$stmtInsertImg) {
                throw new Exception('Erro no prepare insert imagem: ' . $conn->error);
            }

            $stmtInsertImg->bind_param('issi', $produto_id, $urlParaBanco, $legenda, $ordem);
            if (!$stmtInsertImg->execute()) {
                throw new Exception('Erro ao inserir imagem: ' . $stmtInsertImg->error);
            }

            $stmtInsertImg->close();
            $imagemAntiga = null;
        }
    }
    $conn->commit();

} catch (Exception $e) {

    $conn->rollback();
    if ($targetFile !== null &&is_file($targetFile)) {
        unlink($targetFile);
    }

    error_log('Erro ao atualizar produto ID ' . $produto_id . ': ' . $e->getMessage());
    $conn->close();
    die('Não foi possível atualizar o produto.');
}

//remove imagem antiga
if ($novaImagem &&!empty($imagemAntiga)) {

    //garante que o caminho da imagem antiga está dentro do diretório de imagens do produto
    if (str_starts_with($imagemAntiga, 'images/products/')) {
        $caminhoAntigo = __DIR__ . "/../" . $imagemAntiga;

        if (is_file($caminhoAntigo)) {
            if (!unlink($caminhoAntigo)) {
                error_log(
                    'Não foi possível remover imagem antiga: ' .
                    $caminhoAntigo
                );
            }
        }

    }

}

$conn->close();
header(
    'Location: ../pages/index.php'
);
exit;
?>
*/
