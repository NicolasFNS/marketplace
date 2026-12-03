<?php
require_once __DIR__ . '/../../../src/model/auth.php';
require_auth();
include __DIR__ . '/../partials/store-header.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111214">
    <title>Minha conta — Vitrine</title>
    <link rel="stylesheet" href="../assets/store.css">
    <script src="../assets/store-api.js" defer></script>
    <script src="../assets/account.js" defer></script>
</head>
<body>
    <?php store_header(); ?>
    <main class="store-shell page-shell" id="main">
        <div class="page-intro">
            <p class="eyebrow">ÁREA PESSOAL</p>
            <h1>Minha conta<span>.</span></h1>
            <p>Atualize seus dados e acompanhe seus pedidos.</p>
        </div>
        <div id="account-notice" class="notice" role="status" aria-live="polite"></div>
        <div class="account-grid">
            <section class="panel-card">
                <div class="panel-heading">
                    <div><p class="eyebrow">SEUS DADOS</p><h2>Perfil</h2></div>
                    <a class="subtle-link" href="../../addresses/index.html?context=commerce">Meus endereços ↗</a>
                </div>
                <form id="profile-form" class="stack-form">
                    <label for="profile-name">Nome</label>
                    <input id="profile-name" name="name" autocomplete="name" required minlength="2" maxlength="100">
                    <label for="profile-email">E-mail</label>
                    <input id="profile-email" name="email" type="email" autocomplete="email" required maxlength="150">
                    <button class="button button-primary" type="submit">Salvar alterações</button>
                </form>
            </section>
            <section class="panel-card order-panel">
                <div class="panel-heading"><div><p class="eyebrow">ACOMPANHAMENTO</p><h2>Meus pedidos</h2></div></div>
                <div id="orders-list" class="orders-list">Carregando pedidos…</div>
            </section>
        </div>
    </main>
</body>
</html>
