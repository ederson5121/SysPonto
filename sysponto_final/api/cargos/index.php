<?php
/**
 * api/cargos/index.php — REST API de Cargos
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
            $s = $pdo->prepare("SELECT * FROM cargos WHERE id=:id LIMIT 1");
            $s->execute([':id' => $id]);
            $c = $s->fetch();
            if (!$c) jErr('Cargo não encontrado.', 404);
            jOk(['success' => true, 'data' => $c]);
        }
        $cargos = $pdo->query("SELECT c.*, d.nome AS dept_nome FROM cargos c LEFT JOIN departamentos d ON c.departamento_id=d.id ORDER BY c.nome")->fetchAll();
        jOk(['success' => true, 'data' => $cargos]);
    }

    if ($method === 'POST') {
        requirePermission('funcionarios.create');
        $b = getBody();
        $nome = trim($b['nome'] ?? '');
        if (!$nome) jErr('Nome obrigatório.');
        $ins = $pdo->prepare("INSERT INTO cargos (nome, departamento_id, nivel, descricao, estado) VALUES (:n,:d,:niv,:desc,:e)");
        $ins->execute([':n' => $nome, ':d' => $b['departamento_id'] ?: null, ':niv' => $b['nivel'] ?? 'operacional', ':desc' => $b['descricao'] ?? null, ':e' => $b['estado'] ?? 'activo']);
        jOk(['success' => true, 'message' => "Cargo '{$nome}' criado.", 'id' => (int) $pdo->lastInsertId()], 201);
    }

    if ($method === 'PUT' && $id) {
        requirePermission('funcionarios.edit');
        $b = getBody();
        $nome = trim($b['nome'] ?? '');
        if (!$nome) jErr('Nome obrigatório.');
        $u = $pdo->prepare("UPDATE cargos SET nome=:n, departamento_id=:d, nivel=:niv, descricao=:desc, estado=:e WHERE id=:id");
        $u->execute([':n' => $nome, ':d' => $b['departamento_id'] ?: null, ':niv' => $b['nivel'] ?? 'operacional', ':desc' => $b['descricao'] ?? null, ':e' => $b['estado'] ?? 'activo', ':id' => $id]);
        jOk(['success' => true, 'message' => 'Cargo actualizado.']);
    }

    if ($method === 'DELETE' && $id) {
        requirePermission('funcionarios.delete');
        $pdo->prepare("UPDATE cargos SET estado='inactivo' WHERE id=:id")->execute([':id' => $id]);
        jOk(['success' => true, 'message' => 'Cargo desactivado.']);
    }

    jErr('Método não suportado.', 405);

} catch (PDOException $e) {
    error_log('API Cargos: ' . $e->getMessage());
    jErr(APP_DEBUG ? $e->getMessage() : 'Erro interno.');
}
