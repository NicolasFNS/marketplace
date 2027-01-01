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
    <title>Carrinho — Vitrine</title>
    <link rel="stylesheet" href="../assets/store.css">
    <script src="../assets/store-api.js" defer></script>
    <script src="../assets/cart.js" defer></script>
</head>
<body>
    <?php store_header(); ?>
    <main class="store-shell page-shell" id="main">
        <div class="page-intro">
            <p class="eyebrow">SUA SELEÇÃO</p>
            <h1>Seu carrinho<span>.</span></h1>
            <p>Revise os itens antes de continuar.</p>
        </div>
        <div id="cart-notice" class="notice" role="status" aria-live="polite">Carregando carrinho…</div>
        <div class="cart-layout" id="cart-layout">
            <section id="cart-items" class="cart-items" aria-label="Itens no carrinho"></section>
            <aside class="checkout-panel" id="checkout-panel" aria-labelledby="checkout-title" hidden>
                <h2 id="checkout-title">Finalizar pedido</h2>
                <form id="checkout-form">
                    <label for="checkout-address">Endereço de referência</label>
                    <select id="checkout-address" name="address_id" required>
                        <option value="">Carregando endereços…</option>
                    </select>
                    <a class="subtle-link" href="../../addresses/index.html?context=commerce">Gerenciar endereços</a>

                    <fieldset>
                        <legend>Forma de entrega</legend>
                        <label class="choice-row"><input type="radio" name="delivery_method" value="padrao" checked> Entrega padrão <span>Frete não calculado</span></label>
                        <label class="choice-row"><input type="radio" name="delivery_method" value="retirada"> Retirada combinada com vendedor <span>Sem cobrança de frete</span></label>
                    </fieldset>

                    <fieldset>
                        <legend>Forma de pagamento</legend>
                        <label class="choice-row"><input type="radio" name="payment_method" value="pix" checked> Pix <span>Pagamento ficará pendente</span></label>
                        <label class="choice-row"><input type="radio" name="payment_method" value="boleto"> Boleto <span>Pagamento ficará pendente</span></label>
                        <label class="choice-row"><input type="radio" name="payment_method" value="cartao"> Cartão <span>Sem cobrança neste protótipo</span></label>
                    </fieldset>

                    <p class="checkout-disclaimer">Este projeto não integra transportadora nem processador de pagamentos. O pedido será registrado como pendente; nenhuma cobrança será feita.</p>
                    <div class="total-row"><span>Total</span><strong id="checkout-total">R$ 0,00</strong></div>
                    <button class="button button-primary button-wide" type="submit" id="checkout-submit">Registrar pedido</button>
                </form>
            </aside>
        </div>
        <p><a class="subtle-link" href="./index.php">← Continuar explorando</a></p>
    </main>
</body>
</html>
