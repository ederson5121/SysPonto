<?php
/**
 * api/func/presenca.php — API de Presença para o Funcionário
 *
 * Permite ao funcionário autenticado:
 * GET                    → ver o registo de hoje
 * POST ?action=entrada   → registar entrada
 * POST ?action=saida     → registar saída
 *
 * Segurança: actua APENAS sobre o funcionário da sessão corrente.
 * Nunca aceita funcionario_id externo.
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
$hoje   = date('Y-m-d');
$agora  = date('H:i:s');
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

function jOk(array $d, int $s = 200): void   { jsonResponse($d, $s); }
function jErr(string $m, int $s = 400): void { jsonResponse(['success' => false, 'message' => $m], $s); }

/**
 * Cria notificação para o painel admin.
 * Silencioso — não interrompe o fluxo em caso de erro
 * (ex: tabela ainda não criada).
 */
function _criarNotifPresenca(
    PDO $pdo,
    string $tipo,
    int $funcId,
    string $funcNome,
    string $titulo,
    string $mensagem = ''
): void {
    try {
        $chk = $pdo->query("SHOW TABLES LIKE 'notificacoes_admin'")->fetchColumn();
        if (!$chk) return;
        $stmt = $pdo->prepare("
            INSERT INTO notificacoes_admin
                (tipo, funcionario_id, funcionario_nome, titulo, mensagem)
            VALUES (:t, :fid, :fn, :ti, :m)
        ");
        $stmt->execute([':t'=>$tipo,':fid'=>$funcId,':fn'=>$funcNome,':ti'=>$titulo,':m'=>$mensagem]);
    } catch (Throwable) {}
}

try {
    $pdo = db();

    // ── GET: obter registo de hoje ──────────────────────────────
    if ($method === 'GET') {
        $s = $pdo->prepare("SELECT * FROM presencas WHERE funcionario_id=:fid AND data=:d LIMIT 1");
        $s->execute([':fid' => $funcId, ':d' => $hoje]);
        $registo = $s->fetch() ?: null;
        jOk(['success' => true, 'registo' => $registo, 'hoje' => $hoje, 'agora' => substr($agora, 0, 5)]);
    }

    // ── POST: registar entrada ou saída ─────────────────────────
    if ($method === 'POST') {
        $raw  = file_get_contents('php://input');
        $body = json_decode($raw, true) ?: [];
        $csrfRecebido = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($body['csrf_token'] ?? '');
        if (!csrfVerify($csrfRecebido)) {
            jErr('Token de segurança inválido. Recarregue a página.');
        }

        // ── Registar Entrada ──────────────────────────────────────
        if ($action === 'entrada') {
            $s = $pdo->prepare("SELECT id, hora_entrada FROM presencas WHERE funcionario_id=:fid AND data=:d LIMIT 1");
            $s->execute([':fid' => $funcId, ':d' => $hoje]);
            $existente = $s->fetch();

            if ($existente && $existente['hora_entrada']) {
                jErr('Entrada já registada hoje às ' . substr($existente['hora_entrada'], 0, 5) . '.');
            }

            $estadoCalc = ($agora > HORA_ATRASO . ':00') ? 'atrasado' : 'presente';

            if ($existente) {
                $u = $pdo->prepare("UPDATE presencas SET hora_entrada=:h, estado=:e, observacoes=NULL WHERE id=:id");
                $u->execute([':h' => $agora, ':e' => $estadoCalc, ':id' => $existente['id']]);
            } else {
                $ins = $pdo->prepare("INSERT INTO presencas (funcionario_id, data, hora_entrada, estado) VALUES (:fid,:d,:h,:e)");
                $ins->execute([':fid' => $funcId, ':d' => $hoje, ':h' => $agora, ':e' => $estadoCalc]);
            }

            logAccao('presenca', "Entrada registada às {$agora}", $funcId, 'funcionario');

            // ── Notificação admin (novo) ──────────────────────────
            $fnomeNotif = funcField('nome', 'Funcionário');
            $tipoNotif  = $estadoCalc === 'atrasado' ? 'atrasado' : 'presenca_entrada';
            $tituloNotif = $estadoCalc === 'atrasado'
                ? "{$fnomeNotif} chegou atrasado"
                : "{$fnomeNotif} registou entrada";
            $msgNotif    = $estadoCalc === 'atrasado'
                ? "Entrada às " . substr($agora,0,5) . " (após limite " . HORA_ATRASO . ")."
                : "Entrada registada às " . substr($agora,0,5) . ".";
            _criarNotifPresenca($pdo, $tipoNotif, $funcId, $fnomeNotif, $tituloNotif, $msgNotif);

            jOk([
                'success'      => true,
                'message'      => 'Entrada registada com sucesso!',
                'hora_entrada' => substr($agora, 0, 5),
                'estado'       => $estadoCalc,
            ]);
        }

        // ── Registar Saída ────────────────────────────────────────
        if ($action === 'saida') {
            $s = $pdo->prepare("SELECT id, hora_entrada, hora_saida FROM presencas WHERE funcionario_id=:fid AND data=:d LIMIT 1");
            $s->execute([':fid' => $funcId, ':d' => $hoje]);
            $registo = $s->fetch();

            if (!$registo || !$registo['hora_entrada']) {
                jErr('Não existe registo de entrada hoje. Registe a entrada primeiro.');
            }
            if ($registo['hora_saida']) {
                jErr('Saída já registada hoje às ' . substr($registo['hora_saida'], 0, 5) . '.');
            }

            $u = $pdo->prepare("UPDATE presencas SET hora_saida=:h WHERE id=:id");
            $u->execute([':h' => $agora, ':id' => $registo['id']]);

            logAccao('presenca', "Saída registada às {$agora}", $funcId, 'funcionario');

            // ── Notificação admin (novo) ──────────────────────────
            $fnomeNotifS = funcField('nome', 'Funcionário');
            _criarNotifPresenca(
                $pdo, 'presenca_saida', $funcId, $fnomeNotifS,
                "{$fnomeNotifS} registou saída",
                "Saída às " . substr($agora,0,5) . "."
            );

            $horas = null;
            if ($registo['hora_entrada']) {
                $diff  = strtotime($agora) - strtotime($registo['hora_entrada']);
                $horas = round($diff / 3600, 1);
            }

            jOk([
                'success'    => true,
                'message'    => 'Saída registada com sucesso!',
                'hora_saida' => substr($agora, 0, 5),
                'horas'      => $horas,
            ]);
        }

        jErr('Acção desconhecida. Use ?action=entrada ou ?action=saida.', 400);
    }

    jErr('Método não suportado.', 405);

} catch (PDOException $e) {
    error_log('API Func Presença: ' . $e->getMessage());
    jErr(APP_DEBUG ? $e->getMessage() : 'Erro interno. Tente novamente.');
}
