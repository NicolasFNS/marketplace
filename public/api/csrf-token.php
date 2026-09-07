<?php
require_once __DIR__ . '/../../src/model/auth.php';
require_once __DIR__ . '/../../src/model/security.php';

header('Content-Type: application/json; charset=utf-8');
require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['success' => true, 'csrf_token' => generate_csrf_token()], JSON_UNESCAPED_UNICODE);