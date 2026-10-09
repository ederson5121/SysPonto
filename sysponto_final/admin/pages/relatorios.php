<?php
/**
 * admin/pages/relatorios.php — Relatórios RH
 */
$mesAtual   = date('Y-m');
$mesLabel   = date('F Y');
$stats      = [];
$topPresenca= [];
$topFaltas  = [];

try {
    $pdo = db();

    // Presença geral do mês
    $stats['total_func']   = (int)$pdo->query("SELECT COUNT(*) FROM funcionarios WHERE estado='activo'")->fetchColumn();
    $stats['total_pres']   = (int)$pdo->query("SELECT COUNT(*) FROM presencas WHERE DATE_FORMAT(data,'%Y-%m')='$mesAtual' AND estado IN('presente','atrasado')")->fetchColumn();
    $stats['total_faltas'] = (int)$pdo->query("SELECT COUNT(*) FROM presencas WHERE DATE_FORMAT(data,'%Y-%m')='$mesAtual' AND estado='ausente'")->fetchColumn();
    $stats['total_horas']  = round((float)$pdo->query("
        SELECT COALESCE(SUM(TIME_TO_SEC(TIMEDIFF(hora_saida,hora_entrada))/3600),0)
        FROM presencas WHERE DATE_FORMAT(data,'%Y-%m')='$mesAtual'
          AND hora_entrada IS NOT NULL AND hora_saida IS NOT NULL
    ")->fetchColumn(), 1);

    // Top 5 mais presentes
    $topPresenca = $pdo->query("
        SELECT f.nome, f.cargo, f.departamento,
               COUNT(p.id) AS dias_presentes
        FROM presencas p
        JOIN funcionarios f ON p.funcionario_id = f.id
        WHERE DATE_FORMAT(p.data,'%Y-%m')='$mesAtual'
          AND p.estado IN('presente','atrasado')
        GROUP BY f.id ORDER BY dias_presentes DESC LIMIT 5
    ")->fetchAll();

    // Top 5 mais faltas
    $topFaltas = $pdo->query("
        SELECT f.nome, f.cargo, f.departamento,
               COUNT(p.id) AS dias_falta
        FROM presencas p
        JOIN funcionarios f ON p.funcionario_id = f.id
        WHERE DATE_FORMAT(p.data,'%Y-%m')='$mesAtual'
          AND p.estado='ausente'
        GROUP BY f.id ORDER BY dias_falta DESC LIMIT 5
    ")->fetchAll();

} catch (PDOException $e) { if (APP_DEBUG) error_log($e->getMessage()); }

$taxaGeral = $stats['total_func'] > 0
    ? round($stats['total_pres'] / max(1, $stats['total_pres'] + $stats['total_faltas']) * 100)
    : 0;
?>
<div class="page-section">
    <div class="card">
        <div class="card-hd">
            <div class="card-title"><i class="fa-solid fa-chart-column"></i> Relatórios RH — <?= $mesLabel ?></div>
            <div class="card-actions">
                <button class="btn-secondary" onclick="window.print()">
                    <i class="fa-solid fa-print"></i> Imprimir
                </button>
            </div>
        </div>
    </div>

    <!-- KPIs do mês -->
    <div class="kpi-grid kpi-grid-4">
        <div class="kpi-card kpi-sm">
            <div class="kpi-top"><div class="kpi-ico ico-blue"><i class="fa-solid fa-users"></i></div></div>
            <div class="kpi-num"><?= $stats['total_func'] ?></div>
            <div class="kpi-lbl">Funcionários Activos</div>
        </div>
        <div class="kpi-card kpi-sm">
            <div class="kpi-top"><div class="kpi-ico ico-green"><i class="fa-solid fa-user-check"></i></div></div>
            <div class="kpi-num green"><?= $stats['total_pres'] ?></div>
            <div class="kpi-lbl">Presenças no Mês</div>
        </div>
        <div class="kpi-card kpi-sm">
            <div class="kpi-top"><div class="kpi-ico ico-red"><i class="fa-solid fa-user-xmark"></i></div></div>
            <div class="kpi-num red"><?= $stats['total_faltas'] ?></div>
            <div class="kpi-lbl">Faltas no Mês</div>
        </div>
        <div class="kpi-card kpi-sm">
            <div class="kpi-top"><div class="kpi-ico ico-purple"><i class="fa-solid fa-clock"></i></div></div>
            <div class="kpi-num"><?= $stats['total_horas'] ?>h</div>
            <div class="kpi-lbl">Horas Trabalhadas</div>
        </div>
    </div>

    <div class="dash-row">
        <!-- Taxa geral -->
        <div class="card">
            <div class="card-hd"><div class="card-title"><i class="fa-solid fa-chart-pie"></i> Taxa de Presença Geral</div></div>
            <div style="padding:24px;text-align:center;">
                <div class="taxa-circle">
                    <svg viewBox="0 0 100 100" width="140" height="140">
                        <circle cx="50" cy="50" r="40" fill="none" stroke="var(--border)" stroke-width="12"/>
                        <circle cx="50" cy="50" r="40" fill="none" stroke="var(--green)" stroke-width="12"
                            stroke-dasharray="<?= round($taxaGeral * 2.513) ?> 251.3"
                            stroke-dashoffset="62.8" stroke-linecap="round"/>
                    </svg>
                    <div class="taxa-num"><?= $taxaGeral ?>%</div>
                </div>
                <div class="taxa-label">Taxa global de presença em <?= $mesLabel ?></div>
            </div>
        </div>

        <!-- Top mais presentes -->
        <div class="card card-expand">
            <div class="card-hd"><div class="card-title"><i class="fa-solid fa-medal"></i> Mais Presentes — <?= $mesLabel ?></div></div>
            <?php if (empty($topPresenca)): ?>
            <div class="empty-state"><i class="fa-solid fa-chart-bar"></i><p>Sem dados este mês.</p></div>
            <?php else: ?>
            <div class="func-mini-list">
            <?php foreach ($topPresenca as $i => $f): ?>
            <div class="func-mini-item">
                <div class="func-mini-av" style="background:var(--green-bg);color:var(--green);font-weight:700;"><?= $i+1 ?></div>
                <div class="func-mini-info">
                    <div class="func-mini-nome"><?= e($f['nome']) ?></div>
                    <div class="func-mini-cargo"><?= e($f['cargo'] ?: '—') ?></div>
                </div>
                <div class="func-mini-data green"><?= (int)$f['dias_presentes'] ?> dias</div>
            </div>
            <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Top mais faltas -->
        <div class="card card-expand">
            <div class="card-hd"><div class="card-title"><i class="fa-solid fa-triangle-exclamation"></i> Mais Faltas — <?= $mesLabel ?></div></div>
            <?php if (empty($topFaltas)): ?>
            <div class="empty-state"><i class="fa-solid fa-calendar-check"></i><p>Nenhuma falta registada.</p></div>
            <?php else: ?>
            <div class="func-mini-list">
            <?php foreach ($topFaltas as $i => $f): ?>
            <div class="func-mini-item">
                <div class="func-mini-av" style="background:var(--red-bg);color:var(--red);font-weight:700;"><?= $i+1 ?></div>
                <div class="func-mini-info">
                    <div class="func-mini-nome"><?= e($f['nome']) ?></div>
                    <div class="func-mini-cargo"><?= e($f['departamento'] ?: $f['cargo'] ?: '—') ?></div>
                </div>
                <div class="func-mini-data red"><?= (int)$f['dias_falta'] ?> dias</div>
            </div>
            <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
