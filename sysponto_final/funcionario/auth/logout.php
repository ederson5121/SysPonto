<?php
define('SYSPONTO_CONTEXT', 'func');
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/session.php';

if (isFuncLoggedIn()) {
    $fid   = funcField('id');
    $fnome = funcField('nome', 'Funcionário');
    logAccao('logout', 'Logout do funcionário', $fid, 'funcionario');

    // ── Notificação admin: logout do funcionário (novo) ──────────
    try {
        $pdo = db();
        $chkT = $pdo->query("SHOW TABLES LIKE 'notificacoes_admin'")->fetchColumn();
        if ($chkT) {
            $nStmt = $pdo->prepare("
                INSERT INTO notificacoes_admin
                    (tipo, funcionario_id, funcionario_nome, titulo, mensagem)
                VALUES ('logout_func', :fid, :fn, :ti, :m)
            ");
            $nStmt->execute([
                ':fid' => $fid,
                ':fn'  => $fnome,
                ':ti'  => $fnome . ' fez logout',
                ':m'   => 'Logout às ' . date('H:i') . ' de ' . date('d/m/Y') . '.',
            ]);
        }
    } catch (Throwable) {}
}

funcLogout('Sessão terminada. Até breve!');

