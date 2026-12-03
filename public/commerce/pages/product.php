<?php
require_once __DIR__ . '/../../../src/model/security.php';
require_once __DIR__ . '/../../../vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../../');
$dotenv->safeLoad();
$emailjsConfig = [
    'publicKey' => $_ENV['EMAILJS_PUBLIC_KEY'] ?? '',
    'serviceId' => $_ENV['EMAILJS_SERVICE_ID'] ?? '',
    'templateId' => $_ENV['EMAILJS_TEMPLATE_ID'] ?? '',
];
include __DIR__ . '/../partials/store-header.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111214">
    <title>Produto — Vitrine</title>
    <link rel="stylesheet" href="../assets/store.css">
    <script>
        window.EMAILJS_CONFIG = <?php echo json_encode($emailjsConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    </script>
    <script src="https://cdn.jsdelivr.net/npm/@emailjs/browser@4/dist/email.min.js" defer></script>
    <script src="../assets/store-api.js" defer></script>
    <script src="../assets/product-page.js" defer></script>
</head>
<body>
    <?php store_header(); ?>
    <main class="store-shell page-shell" id="main">
        <p><a class="subtle-link" href="./index.php">← Voltar ao catálogo</a></p>
        <div id="product-detail-status" class="notice" role="status" aria-live="polite">Carregando produto…</div>
        <section id="product-detail" class="product-detail" hidden></section>
    </main>
</body>
</html>
