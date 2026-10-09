<?php
/**
 * api/departamentos/index.php — CRUD de Departamentos
 */
define('SYSPONTO_CONTEXT', 'admin');
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/session.php';

header('Content-Type: application/json; charset=utf-8');
if (!isLoggedIn()) jsonResponse(['success' => false, 'message' => 'Não autenticado.'], 401);

function jOk(array $d, int $s = 200): void   { jsonResponse($d, $s); }
function jErr(string $m, int $s = 400): void { jsonResponse(['success' => false, 'message' => $m], $s); }
function getBody(): array {
    $d = json_decode(file_get_contents('php://input'), true);
    return is_array($d) ? $d : [];
}

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int) $_GET['id'] : null;

try {
    $pdo = db();

    if ($method === 'GET') {
        $lista = $pdo->query("
            SELECT d.*, COUNT(f.id) AS total_func
            FROM departamentos d
            LEFT JOIN funcionarios f ON f.departamento_id = d.id AND f.estado = 'activo'
            GROUP BY d.id ORDER BY d.nome
        ")->fetchAll();
        jOk(['success' => true, 'data' => $lista]);
    }

    if ($method === 'POST') {
        requirePermission('departamentos.create');
        $b    = getBody();
        $nome = trim($b['nome'] ?? '');
        $desc = trim($b['descricao'] ?? '');
        $est  = in_array($b['estado'] ?? '', ['activo','inactivo']) ? $b['estado'] : 'activo';
        if (!$nome) jErr('Nome é obrigatório.');

        $ins = $pdo->prepare("INSERT INTO departamentos (nome, descricao, estado) VALUES (:n, :d, :e)");
        $ins->execute([':n' => $nome, ':d' => $desc ?: null, ':e' => $est]);
        $novoId = (int) $pdo->lastInsertId();
        logAccao('criar_dept', "Departamento '{$nome}' criado");
        jOk(['success' => true, 'message' => "Departamento {$nome} criado.", 'id' => $novoId], 201);
    }

    if ($method === 'PUT') {
        if (!$id) jErr('ID não fornecido.');
        requirePermission('departamentos.edit');
        $b    = getBody();
        $nome = trim($b['nome'] ?? '');
        $desc = trim($b['descricao'] ?? '');
        $est  = in_array($b['estado'] ?? '', ['activo','inactivo']) ? $b['estado'] : 'activo';
        if (!$nome) jErr('Nome é obrigatório.');

        $pdo->prepare("UPDATE departamentos SET nome=:n, descricao=:d, estado=:e WHERE id=:id")
            ->execute([':n' => $nome, ':d' => $desc ?: null, ':e' => $est, ':id' => $id]);
        logAccao('editar_dept', "Departamento '{$nome}' actualizado");
        jOk(['success' => true, 'message' => "Departamento {$nome} actualizado."]);
    }

    if ($method === 'DELETE') {
        if (!$id) jErr('ID não fornecido.');
        requirePermission('departamentos.edit');
        $chk = $pdo->prepare("SELECT nome, total_funcionarios FROM departamentos WHERE id=:id LIMIT 1");
        $chk->execute([':id' => $id]);
        $d = $chk->fetch();
        if (!$d) jErr('Departamento não encontrado.', 404);
        if ($d['total_funcionarios'] > 0) jErr('Não é possível eliminar um departamento com funcionários activos.');

        $pdo->prepare("UPDATE departamentos SET estado='inactivo' WHERE id=:id")->execute([':id' => $id]);
        logAccao('inactivar_dept', "Departamento '{$d['nome']}' inactivado");
        jOk(['success' => true, 'message' => "Departamento inactivado."]);
    }

    jErr('Método não suportado.', 405);

} catch (PDOException $e) {
    error_log('API Departamentos: ' . $e->getMessage());
    jErr(APP_DEBUG ? $e->getMessage() : 'Erro interno.', 500);
}
