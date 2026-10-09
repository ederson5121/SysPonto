<?php
/**
 * api/presencas/index.php — REST API de Presenças
 *
 * GET    ?data=Y-m-d             → listar presenças de uma data
 * GET    ?funcionario_id=N       → histórico de um funcionário
 * POST                           → registar entrada
 * PUT    ?id=N                   → registar saída / actualizar
 * POST   ?action=auto_ausentes   → marcar ausentes automaticamente
 * POST   ?action=registar_saidas → registar saídas em lote
 */
define('SYSPONTO_CONTEXT', 'admin');
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/session.php';

header('Content-Type: application/json; charset=utf-8');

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
    $raw = file_get_contents('php://input');
    $d   = json_decode($raw, true);
    return is_array($d) ? $d : [];
}

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id'])     ? (int) $_GET['id'] : null;
$action = $_GET['action'] ?? '';

try {
    $pdo  = db();
    $hoje = date('Y-m-d');
    $agora= date('H:i:s');

    // ══ Acções especiais ════════════════════════════════════════
    if ($method === 'POST' && $action === 'auto_ausentes') {
        requirePermission('presencas.create');

        // Funcionários activos sem registo hoje
        $s = $pdo->query("
            SELECT f.id, f.nome
            FROM funcionarios f
            WHERE f.estado = 'activo'
              AND f.id NOT IN (
                  SELECT funcionario_id FROM presencas WHERE data = CURDATE()
              )
        ");
        $semRegisto = $s->fetchAll();
        $marcados   = 0;

        foreach ($semRegisto as $f) {
            $ins = $pdo->prepare("
                INSERT IGNORE INTO presencas
                    (funcionario_id, data, estado, observacoes, registado_por)
                VALUES
                    (:fid, CURDATE(), 'ausente', 'Marcado automaticamente pelo sistema', :uid)
            ");
            $ins->execute([':fid' => $f['id'], ':uid' => currentUserField('id')]);
            if ($ins->rowCount() > 0) $marcados++;
        }

        logAccao('auto_ausentes', "{$marcados} funcionário(s) marcado(s) como ausente automaticamente");
        jOk(['success' => true, 'message' => "{$marcados} funcionário(s) marcado(s) como ausente.", 'total' => $marcados]);
    }

    // ══ GET ══════════════════════════════════════════════════════
    if ($method === 'GET') {
        $data      = $_GET['data']           ?? $hoje;
        $funcId    = (int) ($_GET['funcionario_id'] ?? 0);
        $estado    = $_GET['estado']         ?? '';
        $limit     = min(500, max(1, (int) ($_GET['limit'] ?? 100)));
        $offset    = max(0, (int) ($_GET['offset'] ?? 0));

        $where  = [];
        $params = [];

        if ($funcId > 0) {
            // Histórico de um funcionário específico
            $where[]          = 'p.funcionario_id = :fid';
            $params[':fid']   = $funcId;
        } else {
            // Presenças de uma data
            $where[]          = 'p.data = :data';
            $params[':data']  = $data;
        }

        if ($estado && in_array($estado, ['presente','ausente','atrasado','saiu_cedo'], true)) {
            $where[]           = 'p.estado = :estado';
            $params[':estado'] = $estado;
        }

        $sql = $where ? implode(' AND ', $where) : '1=1';

        $cnt = $pdo->prepare("SELECT COUNT(*) FROM presencas p WHERE {$sql}");
        $cnt->execute($params);
        $total = (int) $cnt->fetchColumn();

        $params[':limit']  = $limit;
        $params[':offset'] = $offset;

        $stmt = $pdo->prepare("
            SELECT p.*,
                   f.nome          AS func_nome,
                   f.cargo         AS func_cargo,
                   f.departamento  AS func_dept,
                   f.foto          AS func_foto,
                   CASE
                       WHEN p.hora_entrada IS NOT NULL AND p.hora_saida IS NOT NULL
                       THEN ROUND(TIME_TO_SEC(TIMEDIFF(p.hora_saida, p.hora_entrada)) / 3600, 2)
                       ELSE NULL
                   END AS horas_trabalhadas
            FROM presencas p
            JOIN funcionarios f ON p.funcionario_id = f.id
            WHERE {$sql}
            ORDER BY p.data DESC, p.hora_entrada DESC, f.nome ASC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->execute($params);
        $lista = $stmt->fetchAll();

        // Resumo do dia (apenas quando filtramos por data)
        $resumo = null;
        if (!$funcId) {
            $rStmt = $pdo->prepare("
                SELECT
                    COUNT(*) FILTER (WHERE estado='presente')  AS presentes,
                    COUNT(*) FILTER (WHERE estado='ausente')   AS ausentes,
                    COUNT(*) FILTER (WHERE estado='atrasado')  AS atrasados,
                    COUNT(*) FILTER (WHERE estado='saiu_cedo') AS saiu_cedo,
                    COUNT(*)                                    AS total_com_registo
                FROM presencas WHERE data = :d
            ");
            // Fallback para MySQL que não suporta FILTER
            $rStmt = $pdo->prepare("
                SELECT
                    SUM(estado='presente')  AS presentes,
                    SUM(estado='ausente')   AS ausentes,
                    SUM(estado='atrasado')  AS atrasados,
                    SUM(estado='saiu_cedo') AS saiu_cedo,
                    COUNT(*)                AS total_com_registo
                FROM presencas WHERE data = :d
            ");
            $rStmt->execute([':d' => $data]);
            $resumo = $rStmt->fetch();

            // Total de funcionários activos (para calcular sem registo)
            $totalActivos = (int) $pdo->query("SELECT COUNT(*) FROM funcionarios WHERE estado='activo'")->fetchColumn();
            $resumo['total_activos']   = $totalActivos;
            $resumo['sem_registo']     = max(0, $totalActivos - (int)($resumo['total_com_registo'] ?? 0));
        }

        jOk(['success' => true, 'data' => $lista, 'total' => $total, 'resumo' => $resumo]);
    }

    // ══ POST: registar entrada ═══════════════════════════════════
    if ($method === 'POST') {
        requirePermission('presencas.create');
        $body = getBody();

        $funcId      = (int) ($body['funcionario_id'] ?? 0);
        $data        = $body['data']         ?? $hoje;
        $horaEntrada = $body['hora_entrada'] ?? $agora;
        $estado      = $body['estado']       ?? 'presente';
        $obs         = trim($body['observacoes'] ?? '');

        if (!$funcId) jErr('funcionario_id é obrigatório.');
        if (!in_array($estado, ['presente','ausente','atrasado','saiu_cedo'], true)) jErr('Estado inválido.');

        // Verificar se funcionário existe
        $chk = $pdo->prepare("SELECT id, nome FROM funcionarios WHERE id = :id AND estado='activo' LIMIT 1");
        $chk->execute([':id' => $funcId]);
        $func = $chk->fetch();
        if (!$func) jErr('Funcionário não encontrado ou inactivo.', 404);

        // Determinar estado automático (atrasado se hora > HORA_ATRASO)
        if ($estado === 'presente' && $horaEntrada > HORA_ATRASO . ':00') {
            $estado = 'atrasado';
        }

        // Verificar se já tem registo neste dia
        $existeChk = $pdo->prepare("SELECT id FROM presencas WHERE funcionario_id = :fid AND data = :d LIMIT 1");
        $existeChk->execute([':fid' => $funcId, ':d' => $data]);
        $existente = $existeChk->fetch();

        if ($existente) {
            // Actualizar se já existe
            $upd = $pdo->prepare("
                UPDATE presencas
                SET hora_entrada  = :he,
                    estado        = :est,
                    observacoes   = :obs,
                    registado_por = :uid,
                    actualizado_em= NOW()
                WHERE id = :id
            ");
            $upd->execute([
                ':he'  => $horaEntrada,
                ':est' => $estado,
                ':obs' => $obs,
                ':uid' => currentUserField('id'),
                ':id'  => $existente['id'],
            ]);
            logAccao('presenca', "Entrada actualizada para '{$func['nome']}' em {$data}", $funcId);
            jOk(['success' => true, 'message' => "Presença de {$func['nome']} actualizada.", 'novo' => false]);
        }

        // Criar novo registo
        $ins = $pdo->prepare("
            INSERT INTO presencas
                (funcionario_id, data, hora_entrada, estado, observacoes, registado_por)
            VALUES
                (:fid, :data, :he, :est, :obs, :uid)
        ");
        $ins->execute([
            ':fid'  => $funcId,
            ':data' => $data,
            ':he'   => $horaEntrada,
            ':est'  => $estado,
            ':obs'  => $obs,
            ':uid'  => currentUserField('id'),
        ]);

        logAccao('presenca', "Entrada registada para '{$func['nome']}' às {$horaEntrada}", $funcId);
        jOk(['success' => true, 'message' => "Entrada de {$func['nome']} registada com sucesso.", 'novo' => true], 201);
    }

    // ══ PUT: registar saída ou actualizar ════════════════════════
    if ($method === 'PUT') {
        if (!$id) jErr('ID da presença não fornecido.');
        requirePermission('presencas.edit');

        $body = getBody();
        $horaSaida  = $body['hora_saida']  ?? $agora;
        $horaEntrada= $body['hora_entrada'] ?? null;
        $estado     = $body['estado']       ?? null;
        $obs        = trim($body['observacoes'] ?? '');

        // Verificar se presença existe
        $chk = $pdo->prepare("
            SELECT p.*, f.nome AS func_nome
            FROM presencas p
            JOIN funcionarios f ON p.funcionario_id = f.id
            WHERE p.id = :id LIMIT 1
        ");
        $chk->execute([':id' => $id]);
        $presenca = $chk->fetch();
        if (!$presenca) jErr('Presença não encontrada.', 404);

        $setClauses = ['actualizado_em = NOW()', 'registado_por = :uid'];
        $params     = [':uid' => currentUserField('id'), ':id' => $id];

        if ($horaSaida) {
            $setClauses[]     = 'hora_saida = :hs';
            $params[':hs']    = $horaSaida;
        }
        if ($horaEntrada) {
            $setClauses[]     = 'hora_entrada = :he';
            $params[':he']    = $horaEntrada;
        }
        if ($estado && in_array($estado, ['presente','ausente','atrasado','saiu_cedo'], true)) {
            $setClauses[]     = 'estado = :est';
            $params[':est']   = $estado;
        }
        if ($obs !== '') {
            $setClauses[]     = 'observacoes = :obs';
            $params[':obs']   = $obs;
        }

        $sql = 'UPDATE presencas SET ' . implode(', ', $setClauses) . ' WHERE id = :id';
        $pdo->prepare($sql)->execute($params);

        logAccao('presenca_saida', "Saída registada para '{$presenca['func_nome']}'", $presenca['funcionario_id']);
        jOk(['success' => true, 'message' => "Presença de {$presenca['func_nome']} actualizada."]);
    }

    // ══ DELETE ═══════════════════════════════════════════════════
    if ($method === 'DELETE') {
        if (!$id) jErr('ID não fornecido.');
        requirePermission('presencas.edit');

        $chk = $pdo->prepare("SELECT p.*, f.nome FROM presencas p JOIN funcionarios f ON p.funcionario_id = f.id WHERE p.id = :id LIMIT 1");
        $chk->execute([':id' => $id]);
        $p = $chk->fetch();
        if (!$p) jErr('Presença não encontrada.', 404);

        $pdo->prepare("DELETE FROM presencas WHERE id = :id")->execute([':id' => $id]);
        logAccao('apagar_presenca', "Presença de '{$p['nome']}' em {$p['data']} apagada", $p['funcionario_id']);
        jOk(['success' => true, 'message' => 'Presença eliminada.']);
    }

    jErr('Método não suportado.', 405);

} catch (PDOException $e) {
    error_log('API Presenças: ' . $e->getMessage());
    jErr(APP_DEBUG ? $e->getMessage() : 'Erro interno do servidor.', 500);
}
