<?php
/**
 * ╔══════════════════════════════════════════════════════════════╗
 *  api/cron/auto_presencas.php — Controlo Automático de Presenças
 *  SysPonto v3 — Novo ficheiro (não altera nada existente)
 *
 *  Pode ser chamado:
 *   1. Via URL pelo admin: ?token=<hash_diario>
 *   2. Via cron no servidor: php api/cron/auto_presencas.php
 *   3. Via painel admin (botão "Auto-Ausentes" chama este endpoint)
 *
 *  Regras:
 *   - Se funcionário activo não tiver entrada até HORA_AUSENCIA
 *     → inserir registo "ausente" e criar notificação de falta.
 *   - Se tiver entrada mas a hora > HORA_ATRASO
 *     → já foi marcado "atrasado" na entrada; criar notificação.
 *   - Hora configurável via parâmetro GET ?hora_limite=HH:MM
 *
 *  Autenticação do cron: token diário SHA1 (mesma lógica usada
 *  em outros endpoints de cron do SysPonto).
 * ╚══════════════════════════════════════════════════════════════╝
 */
define('SYSPONTO_CONTEXT', 'admin');
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/session.php';

header('Content-Type: application/json; charset=utf-8');

// ── Autenticação: sessão admin OU token cron diário ──────────────
$tokenCron  = sha1('sysponto_cron_' . date('Ymd'));
$tokenEnviado = $_GET['token'] ?? '';
$viaAdmin   = isLoggedIn();
$viaCron    = hash_equals($tokenCron, $tokenEnviado);

if (!$viaAdmin && !$viaCron) {
    jsonResponse(['success' => false, 'message' => 'Não autorizado.'], 401);
}

// ── Parâmetros ───────────────────────────────────────────────────
$hoje       = date('Y-m-d');
$agora      = date('H:i:s');

// Hora limite para marcar ausente (padrão: HORA_AUSENCIA da config)
$horaLimite = $_GET['hora_limite'] ?? HORA_AUSENCIA;
if (!preg_match('/^\d{2}:\d{2}$/', $horaLimite)) {
    $horaLimite = HORA_AUSENCIA;
}
$horaLimiteCompleta = $horaLimite . ':00';

// ── Helpers de notificação ────────────────────────────────────────

/**
 * Insere uma notificação na tabela notificacoes_admin.
 * Silencioso — nunca interrompe o fluxo principal.
 */
function criarNotificacao(
    PDO $pdo,
    string $tipo,
    ?int $funcId,
    ?string $funcNome,
    string $titulo,
    string $mensagem = ''
): void {
    try {
        // Verificar se tabela existe antes de tentar inserir
        $check = $pdo->query(
            "SHOW TABLES LIKE 'notificacoes_admin'"
        )->fetchColumn();
        if (!$check) return;

        $stmt = $pdo->prepare("
            INSERT INTO notificacoes_admin
                (tipo, funcionario_id, funcionario_nome, titulo, mensagem)
            VALUES (:tipo, :fid, :fnome, :titulo, :msg)
        ");
        $stmt->execute([
            ':tipo'  => $tipo,
            ':fid'   => $funcId,
            ':fnome' => $funcNome,
            ':titulo'=> $titulo,
            ':msg'   => $mensagem,
        ]);
    } catch (Throwable) {
        // Silencioso
    }
}

try {
    $pdo = db();

    $marcadosAusentes  = 0;
    $atrasadosNotif    = 0;
    $jaRegistados      = 0;
    $erros             = 0;

    // ── Buscar todos os funcionários activos ──────────────────────
    $funcs = $pdo->query(
        "SELECT id, nome FROM funcionarios WHERE estado = 'activo'"
    )->fetchAll();

    foreach ($funcs as $f) {
        $fid   = (int) $f['id'];
        $fnome = $f['nome'];

        // Verificar se tem registo hoje
        $stmt = $pdo->prepare(
            "SELECT id, hora_entrada, estado FROM presencas
             WHERE funcionario_id = :fid AND data = :d LIMIT 1"
        );
        $stmt->execute([':fid' => $fid, ':d' => $hoje]);
        $registo = $stmt->fetch();

        if (!$registo) {
            // Sem qualquer registo hoje
            if ($agora >= $horaLimiteCompleta) {
                // Já passou a hora limite → marcar como ausente
                try {
                    $ins = $pdo->prepare("
                        INSERT IGNORE INTO presencas
                            (funcionario_id, data, estado, observacoes)
                        VALUES (:fid, :d, 'ausente', 'Marcado automaticamente pelo sistema')
                    ");
                    $ins->execute([':fid' => $fid, ':d' => $hoje]);
                    $marcadosAusentes++;

                    // Log no sistema
                    $logStmt = $pdo->prepare("
                        INSERT INTO logs_sistema
                            (funcionario_id, tipo_actor, accao, descricao, ip)
                        VALUES (:fid, 'sistema', 'falta',
                                :desc, '127.0.0.1')
                    ");
                    $logStmt->execute([
                        ':fid'  => $fid,
                        ':desc' => "Ausência automática registada às {$agora} (limite: {$horaLimite})",
                    ]);

                    // Notificação admin
                    criarNotificacao(
                        $pdo,
                        'faltoso',
                        $fid,
                        $fnome,
                        "{$fnome} foi marcado como faltoso",
                        "Sem registo de presença até às {$horaLimite}. Marcado automaticamente."
                    );
                } catch (PDOException) {
                    $erros++;
                }
            }
            // Ainda não chegou a hora limite — não fazer nada
            continue;
        }

        // Tem registo: verificar se está atrasado e notificar (apenas uma vez)
        if ($registo['estado'] === 'atrasado') {
            // Verificar se já existe notificação de atraso hoje para este funcionário
            $checkNotif = $pdo->prepare("
                SELECT id FROM notificacoes_admin
                WHERE tipo = 'atrasado'
                  AND funcionario_id = :fid
                  AND DATE(criado_em) = :d
                LIMIT 1
            ");
            try {
                $checkNotif->execute([':fid' => $fid, ':d' => $hoje]);
                if (!$checkNotif->fetch()) {
                    criarNotificacao(
                        $pdo,
                        'atrasado',
                        $fid,
                        $fnome,
                        "{$fnome} chegou atrasado",
                        "Entrada registada após o horário limite (" . HORA_ATRASO . ")."
                    );
                    $atrasadosNotif++;
                }
            } catch (Throwable) { /* tabela pode não existir ainda */ }
        }

        // Tem presença válida
        $jaRegistados++;
    }

    $resultado = [
        'success'           => true,
        'data'              => $hoje,
        'hora_execucao'     => substr($agora, 0, 5),
        'hora_limite'       => $horaLimite,
        'total_funcionarios'=> count($funcs),
        'marcados_ausentes' => $marcadosAusentes,
        'ja_registados'     => $jaRegistados,
        'notif_atrasados'   => $atrasadosNotif,
        'erros'             => $erros,
        'message'           => $marcadosAusentes > 0
            ? "{$marcadosAusentes} funcionário(s) marcado(s) como ausente(s)."
            : "Nenhum funcionário marcado. Todos registados ou hora limite não atingida.",
    ];

    jsonResponse($resultado);

} catch (PDOException $e) {
    error_log('Cron Auto-Presenças: ' . $e->getMessage());
    jsonResponse([
        'success' => false,
        'message' => APP_DEBUG ? $e->getMessage() : 'Erro interno no processamento automático.',
    ], 500);
}
