<?php
require __DIR__ . '/../../../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../../config');
$dotenv->safeLoad();

$emailjsConfig = [
    'publicKey' => $_ENV['EMAILJS_PUBLIC_KEY'] ?? '',
    'serviceId' => $_ENV['EMAILJS_SERVICE_ID'] ?? '',
    'templateId' => $_ENV['EMAILJS_TEMPLATE_ID'] ?? '',
];/*já que praticamente é tudo do front e de uma página "secundária" 
vou deixar o php e javascript no mesmo arquivo*/
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Detalhes do Produto</title>
    <link rel="stylesheet" href="../css/product.css">
    
    <script>
        window.EMAILJS_CONFIG = <?php echo json_encode($emailjsConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        /*usa o json_encode para converter o array PHP em um objeto JSON seguro para o JavaScript
        dava para ser mais simples? com certeza
        e o json_encode com essas opções também ajuda contra problemas de injeção de código no HTML
        */
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/@emailjs/browser@4/dist/email.min.js"></script>
    <script src="../view/modules/ProductPage.js" defer></script>
    
    <script>
        (function(){
            emailjs.init(window.EMAILJS_CONFIG.publicKey);
        })();
    </script>

</head>
<body>
    <header>
        <nav>
            <img src="../images/logos/eletrocommerce-logo.png" alt="Logo">
            <h1>Detalhes do produto</h1>
        </nav>
    </header>
    <main>
        <div id="produto-detalhes"></div>
    </main>
</body>
</html>   