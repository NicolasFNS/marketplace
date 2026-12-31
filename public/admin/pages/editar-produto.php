<?php
require_once __DIR__ . "/../../../src/model/conecta.php";
require_once __DIR__ . "/../../../src/model/security.php";
require_once __DIR__ . "/../../../src/model/auth.php";
require_once __DIR__ . "/../../../src/model/product.php";

require_any_role(['seller', 'admin']);

$produto_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ( $produto_id === false || $produto_id === null || $produto_id < 1 ) {
    die('ID do produto inválido.');
}

if (current_user_id() === null) {
    http_response_code(401);
    die('Usuário não autenticado.');
}
$isAdmin = in_array('admin', get_user_roles(), true);
try {
    $produto = product_find_for_owner($conn, $produto_id, $userId, $isAdmin);
} catch (ProductOperationException $error) {
    http_response_code($error->getHttpStatus());
    die(htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8'));
}
if ($produto === null) {
    http_response_code(404);
    die('Produto não encontrado.');
}

$imagem = $produto['imagem'];
$csrf = generate_csrf_token();
$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"content="width=device-width, initial-scale=1.0">
    <title>Editar Produto</title>
    <link rel="stylesheet" href="../../css/crud.css">
    <link rel="stylesheet" href="../assets/css/index.css">
</head>
<body class="crud-page">
<main class="crud-container">
    <h1>Editar Produto</h1>
    <form class="form" action="../controller/atualizar-produto.php" method="POST" enctype="multipart/form-data">

        <input type="hidden" name="produto_id" value="<?= htmlspecialchars($produto['id']) ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

        <label for="nome">Nome: </label>
        <input type="text" id="nome" name="nome" value="<?= htmlspecialchars($produto['nome']) ?>" maxlength="100" required>

        <label for="preco">Preço: </label>
        <input type="number" id="preco" name="preco" value="<?= htmlspecialchars($produto['preco']) ?>" min="0.01" step="0.01" required>

        <label for="descricao"> Descrição: </label>
        <textarea id="descricao" name="descricao" maxlength="2000" required><?= htmlspecialchars($produto['descricao']) ?></textarea>

        <label for="estoque">Estoque: </label>
        <input type="number" id="estoque" name="estoque" value="<?= htmlspecialchars($produto['estoque']) ?>" min="0" required>

        <label for="status">Status: </label>
        <select id="status" name="status" required>
            <option value="ativo" <?= $produto['status'] === 'ativo' ? 'selected' : '' ?>>Ativo</option>
            <option value="inativo" <?= $produto['status'] === 'inativo' ? 'selected' : '' ?>>Inativo</option>
        </select>

        <label> Imagem atual: </label>
        <?php if ($imagem): ?>
            <div>
                <img src="../<?= htmlspecialchars($imagem) ?>" alt="<?= htmlspecialchars($produto['nome']) ?>" style="max-width:200px;">
            </div>
        <?php else: ?>
            <p>Nenhuma imagem cadastrada.</p>
        <?php endif; ?>


        <label for="imagem"> Nova imagem: </label>
        <input type="file" id="imagem" name="imagem" accept="image/jpeg,image/png" >
        <small>Deixe vazio para manter a imagem atual.</small>

        <br><br>

        <button type="submit">Salvar alterações</button>
        <a href="index.php">Cancelar</a>
    </form>
</main>
</body>
</html>