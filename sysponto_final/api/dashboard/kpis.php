<?php
/**
 * api/dashboard/kpis.php — KPIs em tempo real para o dashboard admin
 * Retorna JSON com todos os contadores e dados dinâmicos.
 */
define('SYSPONTO_CONTEXT', 'admin');
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/session.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Não autenticado.'], 401);
}

$hoje = date('Y-m-d');

try {
    $pdo = db();

    // ── KPIs principais ──────────────────────────────────────────
    $funcs = (int) $pdo->query("SELECT COUNT(*) FROM funcionarios WHERE estado='activo'")->fetchColumn();

    $s = $pdo->prepare("SELECT COUNT(*) FROM presencas WHERE data=:d AND estado='presente'");
    $s->execute([':d' => $hoje]);
    $presentes = (int) $s->fetchColumn();

    $s = $pdo->prepare("SELECT COUNT(*) FROM presencas WHERE data=:d AND estado='atrasado'");
    $s->execute([':d' => $hoje]);
    $atrasados = (int) $s->fetchColumn();

    $ausentes = max(0, $funcs - $presentes - $atrasados);

    $depts = (int) $pdo->query("SELECT COUNT(*) FROM departamentos WHERE estado='activo'")->fetchColumn();

    $novosMes = (int) $pdo->query(
        "SELECT COUNT(*) FROM funcionarios WHERE YEAR(criado_em)=YEAR(NOW()) AND MONTH(criado_em)=MONTH(NOW())"
    )->fetchColumn();

    $faltasPendentes = (int) $pdo->query(
        "SELECT COUNT(*) FROM faltas WHERE estado='pendente'"
    )->fetchColumn();

    // ── Actividade recente ────────────────────────────────────────
    $atividade = $pdo->query("
        SELECT l.accao, l.descricao, l.tipo_actor, l.criado_em,
               COALESCE(u.nome, f.nome, 'Sistema') AS actor_nome
        FROM logs_sistema l
        LEFT JOIN utilizadores u ON l.utilizador_id  = u.id
        LEFT JOIN funcionarios  f ON l.funcionario_id = f.id
        ORDER BY l.criado_em DESC
        LIMIT 10
    ")->fetchAll();

    // ── Distribuição por departamento ─────────────────────────────
    $porDept = $pdo->query("
        SELECT d.nome, COUNT(f.id) AS total
        FROM departamentos d
        LEFT JOIN funcionarios f ON f.departamento_id = d.id AND f.estado='activo'
        WHERE d.estado='activo'
        GROUP BY d.id, d.nome
        ORDER BY total DESC
        LIMIT 6
    ")->fetchAll();

    // ── Últimos funcionários cadastrados ──────────────────────────
    $novosFuncs = $pdo->query("
        SELECT id, nome, cargo, departamento, foto, criado_em
        FROM funcionarios
        ORDER BY criado_em DESC
        LIMIT 5
    ")->fetchAll();
    foreach ($novosFuncs as &$f) {
        $f['foto_url'] = $f['foto'] ? UPLOAD_URL . $f['foto'] : null;
    }

    jsonResponse([
        'success'          => true,
        'kpis'             => [
            'funcionarios'    => $funcs,
            'presentes'       => $presentes,
            'ausentes'        => $ausentes,
            'atrasados'       => $atrasados,
            'departamentos'   => $depts,
            'novos_mes'       => $novosMes,
            'faltas_pendentes'=> $faltasPendentes,
            'taxa_presenca'   => $funcs > 0 ? round($presentes / $funcs * 100) : 0,
        ],
        'atividade'        => $atividade,
        'por_dept'         => $porDept,
        'novos_funcs'      => $novosFuncs,
        'timestamp'        => date('H:i:s'),
    ]);

} catch (PDOException $e) {
    error_log('API KPIs: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => APP_DEBUG ? $e->getMessage() : 'Erro interno.'], 500);
}
