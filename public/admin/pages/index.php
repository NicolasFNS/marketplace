<?php
    require_once __DIR__ . "/../../../src/model/security.php";
    require_once __DIR__ . "/../../../src/model/auth.php";
    require_any_role(['seller', 'admin']);
    $csrf = generate_csrf_token();
    $userName = current_user_name();
    $userRoles = get_user_roles();
    $roleDisplay = implode(', ', array_map('ucfirst', $userRoles));
    /*
    como os admin não vão precisar de muitas páginas
    acho que não preciso separar o arquivo de autenticação para eles
    então vou deixar assim
     */
    ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Administrativo</title>
    <link rel="stylesheet" href="../css/index.css">
</head>
<body>

    <div class="header-top">
        <div class="user-info">
            <div>
                <strong><?php echo htmlspecialchars($userName); ?></strong>
                <small class="role-info">Role: <?php echo htmlspecialchars($roleDisplay); ?></small>
            </div>
        </div>
        <a href="../../logout.php" class="logout-btn">Logout</a>
    </div>

    <h1>Adicionar Novo Produto</h1>
    <form class="form" action="../controller/SalvarProduto.php" method="POST" enctype="multipart/form-data">
        <label>Nome:</label>
        <input type="text" name="nome" required><br>

        <label>Preço:</label>
        <input type="number" name="preco" step="0.01" required><br>

        <label>Descrição:</label>
        <textarea name="descricao" required></textarea><br>

        <label>Estoque:</label>
        <input type="number" name="estoque" min="0" value="0" required><br>

        <label>Status:</label>
        <select name="status">
            <option value="ativo">Ativo</option>
            <option value="inativo">Inativo</option>
            <option value="excluido">Excluído</option>
        </select><br>

        <label>Imagem:</label>
        <input type="file" name="imagem" accept="image/*" required><br>

        <!-- fornecedor_id é capturado automaticamente do usuário autenticado -->
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf); ?>">

        <button type="submit">Salvar Produto</button>
    </form>

    <table>
        <tr>
            <th>ID</th>
            <th>Nome</th>
            <th>Preço</th>
            <th>Descrição</th>
            <th>Estoque</th>
            <th>Status</th>
            <th>Imagem</th>
            <th>Ações</th>
        </tr>
        <?php include("../model/ListarProduto.php"); ?>
    </table>
    
</body>
</html>
