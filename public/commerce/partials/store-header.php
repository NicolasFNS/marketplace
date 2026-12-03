<?php
function store_header(string $active = ''): void
{
    $loggedIn = !empty($_SESSION['user_id']);
    $roles = $_SESSION['user_roles'] ?? [];
    ?>
    <a class="skip-link" href="#main">Pular para o conteúdo</a>
    <header class="site-header">
        <a class="brand" href="./index.php" aria-label="Vitrine, página inicial">VITRINE<span>.</span></a>
        <nav class="primary-nav" aria-label="Navegação principal">
            <a class="<?= $active === 'catalog' ? 'is-current' : '' ?>" href="./index.php#catalogo">Explorar</a>
            <?php if ($loggedIn): ?>
                <a href="./account.php">Minha conta</a>
                <?php if (in_array('seller', $roles, true) || in_array('admin', $roles, true)): ?>
                    <a href="../../admin/pages/index.php">Painel de produtos</a>
                <?php endif; ?>
            <?php endif; ?>
        </nav>
        <div class="header-actions">
            <a class="icon-link cart-link" href="./cart.php" aria-label="Carrinho">
                <span aria-hidden="true">▱</span>
                <span>Carrinho</span>
                <span class="cart-count" id="cart-count" hidden>0</span>
            </a>
            <?php if ($loggedIn): ?>
                <a class="button button-small button-outline" href="../../logout.php">Sair</a>
            <?php else: ?>
                <a class="button button-small button-primary" href="../../login.php">Entrar</a>
            <?php endif; ?>
        </div>
    </header>
    <?php
}
