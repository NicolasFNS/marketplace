<?php
require_once __DIR__ . '/../../../src/model/security.php';
include __DIR__ . '/../partials/store-header.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111214">
    <title>Vitrine — Marketplace</title>
    <link rel="stylesheet" href="../assets/store.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js" defer></script>
    <script src="../view/modules/Map.js" defer></script>
    <script src="../assets/store-api.js" defer></script>
    <script src="../assets/store.js" defer></script>
</head>
<body>
    <?php store_header('catalog'); ?>

    <main class="store-shell" id="main">
        <section class="hero-panel" aria-labelledby="hero-title">
            <div class="hero-copy">
                <p class="eyebrow"><span class="status-dot"></span> TECNOLOGIA, ESCOLHAS E BOAS DESCOBERTAS</p>
                <h1 id="hero-title">Encontre o que<br>faz sentido para <em>você.</em></h1>
                <p class="hero-description">Explore produtos de vendedores independentes em uma vitrine simples, segura e feita para o seu dia a dia.</p>
                <a class="button button-primary" href="#catalogo">Explorar produtos <span aria-hidden="true">↓</span></a>
            </div>
            <div class="hero-art" aria-hidden="true">
                <div class="art-orbit orbit-one"></div>
                <div class="art-orbit orbit-two"></div>
                <div class="art-chip">VITRINE<br><strong>01 / 06</strong></div>
                <div class="art-spark">✳</div>
                <div class="art-block block-one"></div>
                <div class="art-block block-two"></div>
            </div>
            <div class="hero-index"><span>01</span> / CATALOGO</div>
        </section>

        <section class="catalog-section" id="catalogo" aria-labelledby="catalog-title">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">01 — ESCOLHA COM CALMA</p>
                    <h2 id="catalog-title">Produtos <span>em destaque.</span></h2>
                </div>
                <p class="section-note">Uma seleção atualizada a partir do catálogo.</p>
            </div>

            <form class="catalog-controls" id="catalog-controls" role="search">
                <label class="search-field">
                    <span class="sr-only">Buscar produtos</span>
                    <span aria-hidden="true">⌕</span>
                    <input id="product-search" name="q" type="search" placeholder="O que você está procurando?" autocomplete="off">
                </label>
                <label class="sort-field">
                    <span class="sr-only">Ordenar produtos</span>
                    <select id="product-sort" name="sort">
                        <option value="recent">Mais recentes</option>
                        <option value="price_asc">Menor preço</option>
                        <option value="price_desc">Maior preço</option>
                        <option value="name_asc">Nome A–Z</option>
                    </select>
                </label>
            </form>

            <div class="category-list" id="category-list" aria-label="Filtrar por categoria">
                <button class="category-chip is-active" type="button" data-category="">Todas</button>
                <span class="loading-inline">Carregando categorias…</span>
            </div>

            <div id="catalog-status" class="notice" role="status" aria-live="polite">Carregando produtos…</div>
            <div class="product-grid" id="product-grid" aria-live="polite"></div>
        </section>

        <section class="trust-strip" aria-label="Sobre a vitrine">
            <div><span class="trust-number">01</span><strong>Vendedores independentes</strong><span>Produtos publicados pela comunidade.</span></div>
            <div><span class="trust-number">02</span><strong>Compra com clareza</strong><span>Valores e disponibilidade visíveis.</span></div>
            <div><span class="trust-number">03</span><strong>Seu espaço</strong><span>Endereços e pedidos ligados à sua conta.</span></div>
        </section>

        <section class="location-section" aria-labelledby="location-title">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">FORTALEZA, CE</p>
                    <h2 id="location-title">Perto de <span>novas descobertas.</span></h2>
                </div>
                <p class="section-note">Ponto de referência da Vitrine.</p>
            </div>
            <div id="map" class="location-map" role="region" aria-label="Mapa de localização da Vitrine em Fortaleza"></div>
        </section>
    </main>

    <footer class="store-footer">
        <a class="brand" href="./index.php">VITRINE<span>.</span></a>
        <p>Um marketplace independente para descobrir e compartilhar produtos.</p>
        <a href="../../login.php">Acessar conta <span aria-hidden="true">↗</span></a>
    </footer>
</body>
</html>
