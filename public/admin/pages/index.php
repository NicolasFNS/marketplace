<?php
require_once __DIR__ . "/../../../src/model/security.php";
require_once __DIR__ . "/../../../src/model/auth.php";
require_any_role(['seller', 'admin']);
$csrf = generate_csrf_token();
$userName = current_user_name();
$userRoles = get_user_roles();
$roleDisplay = implode(', ', array_map('ucfirst', $userRoles));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Administrativo</title>
    <link rel="stylesheet" href="../../assets/css/crud.css">
    <link rel="stylesheet" href="../assets/css/index.css">
    <script src="../assets/js/product-crud.js" defer></script>
</head>
<body class="crud-page">
    <a class="skip-link" href="#main">Pular para o conteúdo</a>

    <header class="header-top crud-container">
        <a class="brand" href="../../commerce/pages/index.php">VITRINE<span>.</span></a>
        <div class="user-info">
            <div>
                <strong><?php echo htmlspecialchars($userName); ?></strong>
                <small class="role-info">Role: <?php echo htmlspecialchars($roleDisplay); ?></small>
            </div>
        </div>
        <div class="action-links">
            <a href="../../addresses/index.html?context=admin" class="action-btn">📍 Meus Endereços</a>
            <a href="../../logout.php" class="logout-btn">Logout</a>
        </div>
    </header>

    <main class="crud-container" id="main">
        <div class="page-heading">
            <div>
                <h1>Produtos</h1>
                <p class="page-subtitle">Gerencie o catálogo disponível na loja.</p>
            </div>
            <button class="crud-button btn-add" type="button" id="add-product">+ Adicionar Produto</button>
        </div>

        <div id="alert" class="alert" role="status" aria-live="polite"></div>
        <section id="product-list" class="product-list" aria-live="polite">
            <div class="loading">Carregando produtos...</div>
        </section>
    </main>

    <div id="product-modal" class="modal" aria-hidden="true">
        <div class="modal-content" role="dialog" aria-modal="true" aria-labelledby="modal-title">
            <div class="modal-header">
                <h2 id="modal-title">Novo Produto</h2>
                <button class="modal-close" type="button" id="close-modal" aria-label="Fechar">&times;</button>
            </div>
            <form id="product-form" enctype="multipart/form-data">
                <input type="hidden" name="produto_id" id="produto_id">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>">

                <div class="form-group">
                    <label for="nome">Nome <span class="required">*</span></label>
                    <input type="text" id="nome" name="nome" maxlength="100" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="preco">Preço <span class="required">*</span></label>
                        <input type="number" id="preco" name="preco" min="0.01" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label for="estoque">Estoque <span class="required">*</span></label>
                        <input type="number" id="estoque" name="estoque" min="0" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="descricao">Descrição <span class="required">*</span></label>
                    <textarea id="descricao" name="descricao" maxlength="2000" required></textarea>
                </div>
                <div class="form-group">
                    <label for="status">Status <span class="required">*</span></label>
                    <select id="status" name="status" required>
                        <option value="ativo">Ativo</option>
                        <option value="inativo">Inativo</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="category_id">Categoria <span class="required">*</span></label>
                    <select id="category_id" name="category_id" required>
                        <option value="">Carregando categorias...</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="imagem">Imagem <span id="image-required" class="required">*</span></label>
                    <input type="file" id="imagem" name="imagem" accept="image/jpeg,image/png">
                    <small id="image-help" class="form-note">JPEG ou PNG, até 9 MB.</small>
                </div>
                <div class="form-actions">
                    <button class="btn btn-submit" type="submit" id="submit-product">Salvar Produto</button>
                    <button class="btn btn-cancel" type="button" id="cancel-modal">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
