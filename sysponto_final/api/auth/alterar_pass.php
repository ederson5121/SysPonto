<?php
/**
 * api/auth/alterar_pass.php — Alterar palavra-passe do utilizador autenticado
 * POST { atual, nova }
 */
define('SYSPONTO_CONTEXT', 'admin');
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/session.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) jsonResponse(['success' => false, 'message' => 'Não autenticado.'], 401);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Método não suportado.'], 405);
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!csrfVerify($csrfToken)) {
    jsonResponse(['success' => false, 'message' => 'Token inválido.'], 403);
}

$body = json_decode(file_get_contents('php://input'), true) ?: [];
$atual = $body['atual'] ?? '';
$nova  = $body['nova']  ?? '';

if (!$atual) jsonResponse(['success' => false, 'message' => 'Indique a palavra-passe actual.'], 400);
if (strlen($nova) < 8) jsonResponse(['success' => false, 'message' => 'A nova palavra-passe deve ter pelo menos 8 caracteres.'], 400);

try {
    $pdo  = db();
    $uid  = (int) currentUserField('id');

    $s = $pdo->prepare("SELECT password_hash FROM utilizadores WHERE id=:id LIMIT 1");
    $s->execute([':id' => $uid]);
    $user = $s->fetch();

    if (!$user || !password_verify($atual, $user['password_hash'])) {
        jsonResponse(['success' => false, 'message' => 'Palavra-passe actual incorrecta.'], 400);
    }

    $hash = password_hash($nova, PASSWORD_BCRYPT, ['cost' => 12]);
    $pdo->prepare("UPDATE utilizadores SET password_hash=:h WHERE id=:id")
        ->execute([':h' => $hash, ':id' => $uid]);

    logAccao('alterar_pass', 'Palavra-passe alterada com sucesso');
    jsonResponse(['success' => true, 'message' => 'Palavra-passe alterada com sucesso!']);

} catch (PDOException $e) {
    error_log('Alterar pass: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => APP_DEBUG ? $e->getMessage() : 'Erro interno.'], 500);
}
