<?php
/**
 * api/turnos/index.php — REST API de Turnos
 * GET / GET?id=N / POST / PUT?id=N / DELETE?id=N
 */
define('SYSPONTO_CONTEXT', 'admin');
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/session.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (!isLoggedIn()) jsonResponse(['success' => false, 'message' => 'Não autenticado.'], 401);

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!csrfVerify($csrfToken)) {
        jsonResponse(['success' => false, 'message' => 'Token de segurança inválido.'], 403);
    }
}

function jOk(array $d, int $s = 200): void   { jsonResponse($d, $s); }
function jErr(string $m, int $s = 400): void { jsonResponse(['success' => false, 'message' => $m], $s); }
function getBody(): array { $d = json_decode(file_get_contents('php://input'), true); return is_array($d) ? $d : []; }

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int) $_GET['id'] : null;

try {
    $pdo = db();

    if ($method === 'GET') {
        if ($id) {
            $s = $pdo->prepare("SELECT * FROM turnos WHERE id=:id LIMIT 1");
            $s->execute([':id' => $id]);
            $t = $s->fetch();
            if (!$t) jErr('Turno não encontrado.', 404);
            jOk(['success' => true, 'data' => $t]);
        }
        $turnos = $pdo->query("SELECT * FROM turnos ORDER BY hora_inicio ASC")->fetchAll();
        jOk(['success' => true, 'data' => $turnos]);
    }

    if ($method === 'POST') {
        requirePermission('funcionarios.create');
        $b = getBody();
        $nome = trim($b['nome'] ?? '');
        if (!$nome) jErr('Nome obrigatório.');
        if (empty($b['hora_inicio']) || empty($b['hora_fim'])) jErr('Horas de início e fim obrigatórias.');
        $ins = $pdo->prepare("INSERT INTO turnos (nome, hora_inicio, hora_fim, cor, estado) VALUES (:n,:i,:f,:c,:e)");
        $ins->execute([':n' => $nome, ':i' => $b['hora_inicio'], ':f' => $b['hora_fim'], ':c' => $b['cor'] ?? 'blue', ':e' => $b['estado'] ?? 'activo']);
        jOk(['success' => true, 'message' => "Turno '{$nome}' criado.", 'id' => (int) $pdo->lastInsertId()], 201);
    }

    if ($method === 'PUT' && $id) {
        requirePermission('funcionarios.edit');
        $b = getBody();
        $nome = trim($b['nome'] ?? '');
        if (!$nome) jErr('Nome obrigatório.');
        $u = $pdo->prepare("UPDATE turnos SET nome=:n, hora_inicio=:i, hora_fim=:f, cor=:c, estado=:e WHERE id=:id");
        $u->execute([':n' => $nome, ':i' => $b['hora_inicio'], ':f' => $b['hora_fim'], ':c' => $b['cor'] ?? 'blue', ':e' => $b['estado'] ?? 'activo', ':id' => $id]);
        jOk(['success' => true, 'message' => 'Turno actualizado.']);
    }

    if ($method === 'DELETE' && $id) {
        requirePermission('funcionarios.delete');
        $pdo->prepare("UPDATE turnos SET estado='inactivo' WHERE id=:id")->execute([':id' => $id]);
        jOk(['success' => true, 'message' => 'Turno desactivado.']);
    }

    jErr('Método não suportado.', 405);

} catch (PDOException $e) {
    error_log('API Turnos: ' . $e->getMessage());
    jErr(APP_DEBUG ? $e->getMessage() : 'Erro interno.');
}
