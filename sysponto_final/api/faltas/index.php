<?php
/**
 * api/faltas/index.php — REST API de Faltas
 * GET  ?funcionario_id=N  → faltas de um funcionário
 * GET  (sem filtro)       → todas as faltas (admin)
 * POST                    → criar falta
 * PUT  ?id=N              → actualizar estado / dados
 * DELETE ?id=N            → eliminar
 */
define('SYSPONTO_CONTEXT', 'admin');
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/session.php';

header('Content-Type: application/json; charset=utf-8');

// Apenas administradores autenticados podem usar este endpoint.
// Funcionários devem usar /api/func/faltas.php
if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Não autenticado.'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!csrfVerify($csrfToken)) {
        jsonResponse(['success' => false, 'message' => 'Token de segurança inválido.'], 403);
    }
}

function jOk(array $d, int $s = 200): void   { jsonResponse($d, $s); }
function jErr(string $m, int $s = 400): void { jsonResponse(['success' => false, 'message' => $m], $s); }
function getBody(): array {
    $d = json_decode(file_get_contents('php://input'), true);
    return is_array($d) ? $d : [];
}

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

try {
    $pdo = db();

    if ($method === 'GET') {
        $funcId = (int)($_GET['funcionario_id'] ?? 0);
        $estado = $_GET['estado'] ?? '';
        $limit  = min(200, max(1, (int)($_GET['limit'] ?? 50)));
        $offset = max(0, (int)($_GET['offset'] ?? 0));

        $where  = []; $params = [];

        // Nota: este endpoint é exclusivo do admin (ver isLoggedIn() acima).
        // Funcionários usam /api/func/faltas.php, que já filtra pelas suas
        // próprias faltas — não é necessário (nem há aqui sessão de
        // funcionário) replicar esse filtro neste ficheiro.
        if ($funcId > 0) {
            $where[] = 'f.funcionario_id = :fid';
            $params[':fid'] = $funcId;
        }
        if (in_array($estado, ['pendente','aprovada','rejeitada'], true)) {
            $where[] = 'f.estado = :est';
            $params[':est'] = $estado;
        }

        $sql  = $where ? implode(' AND ', $where) : '1=1';
        $params[':limit'] = $limit; $params[':offset'] = $offset;

        $stmt = $pdo->prepare("
            SELECT f.*, fu.nome AS func_nome, fu.cargo, fu.departamento, fu.foto
            FROM faltas f
            JOIN funcionarios fu ON f.funcionario_id = fu.id
            WHERE {$sql}
            ORDER BY f.data_falta DESC, f.criado_em DESC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->execute($params);
        jOk(['success' => true, 'data' => $stmt->fetchAll()]);
    }

    if ($method === 'POST') {
        if (!isLoggedIn()) jErr('Sem permissão.', 403);
        requirePermission('faltas.create');
        $b = getBody();
        $funcId   = (int)($b['funcionario_id'] ?? 0);
        $data     = $b['data_falta']  ?? date('Y-m-d');
        $tipo     = $b['tipo']        ?? 'injustificada';
        $estado   = $b['estado']      ?? 'pendente';
        $motivo   = trim($b['motivo'] ?? '');

        if (!$funcId) jErr('funcionario_id obrigatório.');
        if (!in_array($tipo, ['injustificada','justificada','baixa_medica','ferias','licenca'], true)) jErr('Tipo inválido.');
        if (!in_array($estado, ['pendente','aprovada','rejeitada'], true)) jErr('Estado inválido.');

        $ins = $pdo->prepare("INSERT INTO faltas (funcionario_id, data_falta, tipo, estado, motivo) VALUES (:fid,:d,:t,:e,:m)");
        $ins->execute([':fid'=>$funcId,':d'=>$data,':t'=>$tipo,':e'=>$estado,':m'=>$motivo?:null]);
        logAccao('falta', "Falta registada para func #{$funcId} em {$data}");
        jOk(['success'=>true,'message'=>'Falta registada.','id'=>(int)$pdo->lastInsertId()], 201);
    }

    if ($method === 'PUT') {
        if (!$id) jErr('ID não fornecido.');
        if (!isLoggedIn()) jErr('Sem permissão.', 403);
        requirePermission('faltas.edit');
        $b      = getBody();
        $estado = $b['estado']  ?? null;
        $tipo   = $b['tipo']    ?? null;
        $motivo = isset($b['motivo']) ? trim($b['motivo']) : null;

        $sets = ['actualizado_em = NOW()']; $params = [':id' => $id];
        if ($estado && in_array($estado, ['pendente','aprovada','rejeitada'], true)) {
            $sets[] = 'estado = :est'; $params[':est'] = $estado;
            if (in_array($estado, ['aprovada','rejeitada'], true)) {
                $sets[] = 'aprovado_por = :ap'; $params[':ap'] = currentUserField('id');
            }
        }
        if ($tipo && in_array($tipo, ['injustificada','justificada','baixa_medica','ferias','licenca'], true)) {
            $sets[] = 'tipo = :tipo'; $params[':tipo'] = $tipo;
        }
        if ($motivo !== null) { $sets[] = 'motivo = :mot'; $params[':mot'] = $motivo ?: null; }

        $pdo->prepare("UPDATE faltas SET " . implode(', ', $sets) . " WHERE id = :id")->execute($params);
        logAccao('editar_falta', "Falta #{$id} actualizada");
        jOk(['success'=>true,'message'=>'Falta actualizada.']);
    }

    if ($method === 'DELETE') {
        if (!$id) jErr('ID não fornecido.');
        if (!isLoggedIn()) jErr('Sem permissão.', 403);
        $pdo->prepare("DELETE FROM faltas WHERE id = :id")->execute([':id' => $id]);
        logAccao('apagar_falta', "Falta #{$id} eliminada");
        jOk(['success'=>true,'message'=>'Falta eliminada.']);
    }

    jErr('Método não suportado.', 405);

} catch (PDOException $e) {
    error_log('API Faltas: ' . $e->getMessage());
    jErr(APP_DEBUG ? $e->getMessage() : 'Erro interno.', 500);
}
