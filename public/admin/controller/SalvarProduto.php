<?php
require(__DIR__ . "/../../../src/model/conecta.php");
require_once __DIR__ . "/../../../src/model/security.php";
require_once __DIR__ . "/../../../src/model/auth.php";

require_any_role(['seller', 'admin']);

//faz a requisição POST
require_post();

//valida se a requisição POST recebida foi realmente do site
$csrfPosted = filter_input(INPUT_POST, 'csrf_token', FILTER_SANITIZE_STRING);
if (!validate_csrf_token($csrfPosted)) {
    die('Token CSRF inválido.');
}

$targetDir = __DIR__ . "/../images/products/";

//cria pasta se não existir
if (!is_dir($targetDir)) {
    if (!mkdir($targetDir, 0755, true)) {
        die("Falha ao criar diretório de imagens.");
    }
}

//executa apenas via POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die('Método inválido.');
}

//sanitização e validação
$fornecedor_id = current_user_id(); //pega o ID do usuário autenticado como fornecedor
$nome = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$preco = filter_input(INPUT_POST, 'preco', FILTER_VALIDATE_FLOAT);
$descricao = filter_input(INPUT_POST, 'descricao', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$estoque = filter_input(INPUT_POST, 'estoque', FILTER_VALIDATE_INT);
$status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

if ($fornecedor_id === false || $fornecedor_id === null) {
    die('Erro ao obter ID do fornecedor.');
}

if (!$nome || $preco === false || !$descricao || $estoque === false || !$status) {
    die('Dado(s) inválido(s).');
}

//upload de imagem (opcionalmente pode ser múltipla)
if (!isset($_FILES['imagem']) || $_FILES['imagem']['error'] !== UPLOAD_ERR_OK) {
    die('Imagem não enviada corretamente.');
}

$tmpPath = $_FILES['imagem']['tmp_name'];
$check = getimagesize($tmpPath);
if ($check === false) {
    die('Arquivo enviado não é uma imagem válida.');
}

if ($_FILES['imagem']['size'] > 9000000) {
    die('Arquivo muito grande.');
}

$imageFileType = strtolower(pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION));
$extensoesPermitidas = ['jpg', 'jpeg', 'png', 'gif'];
if (!in_array($imageFileType, $extensoesPermitidas)) {
    die('Formato de imagem não permitido.');
}

//evita nomes repetidos
$novoNome = bin2hex(random_bytes(12)) . '.' . $imageFileType;
$targetFile = $targetDir . $novoNome;

if (!move_uploaded_file($tmpPath, $targetFile)) {
    die('Erro ao mover arquivo.');
}

//restrição de salvamento de arquivo
@chmod($targetFile, 0644);

//path salvo no banco (relativo à pasta do projeto)
$urlParaBanco = 'images/products/' . $novoNome;

//insere produto
$stmt = $conn->prepare(
    "INSERT INTO produtos (fornecedor_id, nome, descricao, preco, estoque, status) VALUES (?, ?, ?, ?, ?, ?)"
);

if (!$stmt) {
    die('Erro no prepare: ' . $conn->error);
}

$stmt->bind_param('issdis', $fornecedor_id, $nome, $descricao, $preco, $estoque, $status);

if (!$stmt->execute()) {
    echo 'Erro ao inserir produto: ' . $stmt->error;
    $stmt->close();
    $conn->close();
    exit;
}

$produto_id = $conn->insert_id;
$stmt->close();

//insere imagem principal em produto_imagens
$stmt2 = $conn->prepare(
    "INSERT INTO produto_imagens (produto_id, url, legenda, ordem) VALUES (?, ?, ?, ?)"
);

if (!$stmt2) {
    //não remove o produto, apenas reporta o erro
    echo 'Produto criado, mas falha ao preparar insert da imagem: ' . $conn->error;
    $conn->close();
    exit;
}

$legenda = NULL;
$ordem = 0;
$stmt2->bind_param('issi', $produto_id, $urlParaBanco, $legenda, $ordem);

if (!$stmt2->execute()) {
    echo 'Produto criado, mas falha ao salvar imagem: ' . $stmt2->error;
    $stmt2->close();
    $conn->close();
    exit;
}

$stmt2->close();

//redireciona de volta para a lista
header('Location: ../pages/index.php');
exit;

$conn->close();
?>