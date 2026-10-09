<?php
/**
 * api/func/faltas.php — API de Faltas para o Funcionário
 *
 * GET  → listar as faltas do funcionário autenticado
 * POST → submeter pedido de justificação de falta
 *
 * Segurança: apenas opera sobre o funcionário da sessão corrente.
 */
define('SYSPONTO_CONTEXT', 'func');
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/session.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (!isFuncLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Não autenticado.'], 401);
}

$funcId = (int) funcField('id');
$method = $_SERVER['REQUEST_METHOD'];

function jOk(array $d, int $s = 200): void   { jsonResponse($d, $s); }
function jErr(string $m, int $s = 400): void { jsonResponse(['success' => false, 'message' => $m], $s); }

try {
    $pdo = db();

    if ($method === 'GET') {
        $limit = min(100, max(1, (int) ($_GET['limit'] ?? 30)));
        $stmt = $pdo->prepare("
            SELECT id, data_falta, tipo, motivo, estado, criado_em
            FROM faltas
            WHERE funcionario_id = :fid
            ORDER BY data_falta DESC
            LIMIT :lim
        ");
        $stmt->bindValue(':fid', $funcId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $faltas = $stmt->fetchAll();
        jOk(['success' => true, 'data' => $faltas, 'total' => count($faltas)]);
    }

    if ($method === 'POST') {
        $raw  = file_get_contents('php://input');
        $body = json_decode($raw, true) ?: [];
        $csrfRecebido = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($body['csrf_token'] ?? '');
        if (!csrfVerify($csrfRecebido)) {
            jErr('Token de segurança inválido.');
        }

        $dataFalta = trim($body['data_falta'] ?? '');
        $tipo      = trim($body['tipo']       ?? 'justificada');
        $motivo    = trim($body['motivo']      ?? '');

        if (!$dataFalta || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataFalta)) {
            jErr('Data da falta inválida.');
        }
        if (!in_array($tipo, ['justificada','baixa_medica','ferias','licenca'], true)) {
            jErr('Tipo de falta inválido.');
        }
        if (strlen($motivo) < 5) {
            jErr('Por favor indique o motivo da falta (mínimo 5 caracteres).');
        }

        // Verificar se já existe falta para essa data
        $s = $pdo->prepare("SELECT id FROM faltas WHERE funcionario_id=:fid AND data_falta=:d LIMIT 1");
        $s->execute([':fid' => $funcId, ':d' => $dataFalta]);
        if ($s->fetch()) {
            jErr('Já existe um pedido de falta para esta data.');
        }

        $ins = $pdo->prepare("
            INSERT INTO faltas (funcionario_id, data_falta, tipo, motivo, estado)
            VALUES (:fid, :d, :t, :m, 'pendente')
        ");
        $ins->execute([':fid' => $funcId, ':d' => $dataFalta, ':t' => $tipo, ':m' => $motivo]);

        logAccao('falta', "Pedido de falta para {$dataFalta}", $funcId, 'funcionario');

        jOk(['success' => true, 'message' => 'Pedido de justificação submetido com sucesso. Aguarde aprovação do administrador.']);
    }

    jErr('Método não suportado.', 405);

} catch (PDOException $e) {
    error_log('API Func Faltas: ' . $e->getMessage());
    jErr(APP_DEBUG ? $e->getMessage() : 'Erro interno.');
}
