<?php
require __DIR__ . '/../../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../');
$dotenv->safeLoad();

$conn = new mysqli(
    $_ENV['DB_HOST'] ?? '127.0.0.1',
    $_ENV['DB_USER'] ?? 'root',
    $_ENV['DB_PASS'] ?? '',
    $_ENV['DB_NAME'] ?? ''
);

if ($conn->connect_error) {
    die('Erro ao conectar: ' . $conn->connect_error);
}

$conn->set_charset('utf8mb4'); 
/*permite caracteres especiais, para caso o banco precise salvar texos com acento
se o banco já estiver configurado para UTF-8 não precisa, mas quis garantir
para ver se o banco já está configurado para UTF-8, rode no MySQL:
SHOW VARIABLES LIKE 'character_set%' se já tiver UTF-8, não precisa dessa linha, mas se não tiver, é bom deixar;
*/

return $conn;
?>