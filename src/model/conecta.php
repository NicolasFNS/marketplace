<?php
require __DIR__ . '/../../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../');
$dotenv->safeLoad();

$dbHost = getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? '');
$dbUser = getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? '');
$dbPass = getenv('DB_PASS') ?: ($_ENV['DB_PASS'] ?? '');
$dbName = getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? '');
$dbPort = getenv('DB_PORT') ?: ($_ENV['DB_PORT'] ?? '3306');

$missing = array_filter([
    'DB_HOST' => $dbHost,
    'DB_USER' => $dbUser,
    'DB_NAME' => $dbName,
], static fn (string $value): bool => $value === '');

if ($missing !== []) {
    throw new RuntimeException(
        'Variáveis de ambiente ausentes: ' . implode(', ', array_keys($missing))
    );
}

$dbPort = filter_var($dbPort, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 65535],
]);

if ($dbPort === false) {
    throw new RuntimeException('DB_PORT precisa ser um número entre 1 e 65535.');
}

$conn = new mysqli(
    $dbHost,
    $dbUser,
    $dbPass,
    $dbName,
    $dbPort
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