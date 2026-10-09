<?php
/**
 * tools/gen_hash.php — Gera hash bcrypt para uma senha
 * Chamado por reset_senha.php via fetch().
 */
define('SYSPONTO_CONTEXT', 'admin');
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

if (APP_ENV === 'production') {
    http_response_code(404);
    echo json_encode(['error' => 'not found']);
    exit;
}

// Reforço de segurança: ver explicação em tools/reset_senha.php.
$__clientIp = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($__clientIp, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    echo json_encode(['error' => 'forbidden']);
    exit;
}

$senha = $_GET['senha'] ?? '';

if (empty($senha) || strlen($senha) < 1) {
    echo json_encode(['error' => 'Senha vazia.']);
    exit;
}

$hash = password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12]);
echo json_encode(['hash' => $hash, 'cost' => 12]);
