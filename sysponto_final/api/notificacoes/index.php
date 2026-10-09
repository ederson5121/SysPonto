<?php
/**
 * ╔══════════════════════════════════════════════════════════════╗
 *  api/notificacoes/index.php — API de Notificações Admin
 *  SysPonto v3 — Novo ficheiro (não altera nada existente)
 *
 *  GET  ?limit=N         → listar notificações (não lidas primeiro)
 *  GET  ?contagem=1      → retornar apenas o contador de não lidas
 *  POST ?action=marcar   → marcar notificação(ões) como lida(s)
 *  POST ?action=marcar_todas → marcar todas como lidas
 * ╚══════════════════════════════════════════════════════════════╝
 */
define('SYSPONTO_CONTEXT', 'admin');
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/session.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Não autenticado.'], 401);
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// ── Helpers locais ────────────────────────────────────────────────
function jOk(array $d, int $s = 200): void   { jsonResponse($d, $s); }
function jErr(string $m, int $s = 400): void { jsonResponse(['success' => false, 'message' => $m], $s); }

try {
    $pdo = db();

    // ── GET: contagem de não lidas ────────────────────────────────
    if ($method === 'GET' && isset($_GET['contagem'])) {
        $count = (int) $pdo->query(
            "SELECT COUNT(*) FROM notificacoes_admin WHERE lida = 0"
        )->fetchColumn();
        jOk(['success' => true, 'nao_lidas' => $count]);
    }

    // ── GET: listar notificações ──────────────────────────────────
    if ($method === 'GET') {
        $limit = min(50, max(1, (int) ($_GET['limit'] ?? 20)));

        $stmt = $pdo->prepare("
            SELECT id, tipo, funcionario_id, funcionario_nome,
                   titulo, mensagem, lida, criado_em
            FROM notificacoes_admin
            ORDER BY lida ASC, criado_em DESC
            LIMIT :lim
        ");
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $notifs = $stmt->fetchAll();

        // Formatar data relativa
        foreach ($notifs as &$n) {
            $diff = time() - strtotime($n['criado_em']);
            if ($diff < 60)    $n['tempo'] = 'há ' . $diff . 's';
            elseif ($diff < 3600)  $n['tempo'] = 'há ' . floor($diff/60)  . ' min';
            elseif ($diff < 86400) $n['tempo'] = 'há ' . floor($diff/3600) . 'h';
            else $n['tempo'] = date('d/m/Y H:i', strtotime($n['criado_em']));
        }

        $naoLidas = (int) $pdo->query(
            "SELECT COUNT(*) FROM notificacoes_admin WHERE lida = 0"
        )->fetchColumn();

        jOk([
            'success'   => true,
            'data'      => $notifs,
            'nao_lidas' => $naoLidas,
            'total'     => count($notifs),
        ]);
    }

    // ── POST: marcar como lida(s) ─────────────────────────────────
    if ($method === 'POST') {
        $raw    = file_get_contents('php://input');
        $body   = json_decode($raw, true) ?: [];
        $csrf   = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($body['csrf_token'] ?? '');
        if (!csrfVerify($csrf)) {
            jErr('Token de segurança inválido.');
        }

        // Marcar todas como lidas
        if ($action === 'marcar_todas') {
            $pdo->exec("UPDATE notificacoes_admin SET lida=1, lida_em=NOW() WHERE lida=0");
            jOk(['success' => true, 'message' => 'Todas as notificações marcadas como lidas.']);
        }

        // Marcar uma específica
        if ($action === 'marcar') {
            $id = (int) ($body['id'] ?? 0);
            if (!$id) jErr('ID inválido.');
            $stmt = $pdo->prepare(
                "UPDATE notificacoes_admin SET lida=1, lida_em=NOW() WHERE id=:id"
            );
            $stmt->execute([':id' => $id]);
            jOk(['success' => true, 'message' => 'Notificação marcada como lida.']);
        }

        jErr('Acção desconhecida.', 400);
    }

    jErr('Método não suportado.', 405);

} catch (PDOException $e) {
    error_log('API Notificações: ' . $e->getMessage());
    jErr(APP_DEBUG ? $e->getMessage() : 'Erro interno.');
}
