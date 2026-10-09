<?php
/**
 * admin/pages/actividades.php — Actividades em Tempo Real
 * Feed ao vivo de presenças de hoje e últimas acções do sistema.
 */

$hoje        = date('Y-m-d');
$presHoje    = [];
$semRegisto  = [];
$resumoHoje  = ['total' => 0, 'presentes' => 0, 'atrasados' => 0, 'ausentes' => 0];

try {
    $pdo = db();

    $resumoHoje['total'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM funcionarios WHERE estado='activo'"
    )->fetchColumn();

    $s = $pdo->prepare("
        SELECT p.*, f.nome AS func_nome, f.cargo AS func_cargo,
               f.departamento AS func_dept, f.foto AS func_foto,
               CASE WHEN p.hora_entrada IS NOT NULL AND p.hora_saida IS NOT NULL
                    THEN ROUND(TIME_TO_SEC(TIMEDIFF(p.hora_saida, p.hora_entrada))/3600,1)
                    ELSE NULL END AS horas
        FROM presencas p
        JOIN funcionarios f ON p.funcionario_id = f.id
        WHERE p.data = :d
        ORDER BY p.hora_entrada DESC, f.nome ASC
    ");
    $s->execute([':d' => $hoje]);
    $presHoje = $s->fetchAll();

    foreach ($presHoje as $r) {
        if ($r['estado'] === 'presente')  $resumoHoje['presentes']++;
        elseif ($r['estado'] === 'atrasado') $resumoHoje['atrasados']++;
        elseif ($r['estado'] === 'ausente')  $resumoHoje['ausentes']++;
    }

    $s2 = $pdo->prepare("
        SELECT f.id, f.nome, f.cargo, f.departamento, f.turno, f.foto
        FROM funcionarios f
        WHERE f.estado = 'activo'
          AND f.id NOT IN (SELECT funcionario_id FROM presencas WHERE data = :d)
        ORDER BY f.nome
    ");
    $s2->execute([':d' => $hoje]);
    $semRegisto = $s2->fetchAll();

} catch (PDOException $e) {
    if (APP_DEBUG) error_log('Actividades: ' . $e->getMessage());
}

$semRegistoCount = count($semRegisto);
?>

<div class="page-section">

    <!-- Cabeçalho com refresh -->
    <div class="card">
        <div class="card-hd">
            <div class="card-title">
                <i class="fa-solid fa-bolt"></i> Actividades — Hoje, <?= date('d/m/Y') ?>
                <span class="badge badge-green" style="margin-left:8px">Ao vivo</span>
            </div>
            <div class="card-actions">
                <button class="btn-secondary" onclick="location.reload()">
                    <i class="fa-solid fa-rotate-right"></i> Actualizar
                </button>
            </div>
        </div>
    </div>

    <!-- KPIs de hoje -->
    <div class="kpi-grid kpi-grid-4">
        <div class="kpi-card kpi-sm">
            <div class="kpi-top"><div class="kpi-ico ico-blue"><i class="fa-solid fa-users"></i></div></div>
            <div class="kpi-num"><?= $resumoHoje['total'] ?></div>
            <div class="kpi-lbl">Total activos</div>
        </div>
        <div class="kpi-card kpi-sm">
            <div class="kpi-top"><div class="kpi-ico ico-green"><i class="fa-solid fa-user-check"></i></div></div>
            <div class="kpi-num green"><?= $resumoHoje['presentes'] ?></div>
            <div class="kpi-lbl">Presentes</div>
        </div>
        <div class="kpi-card kpi-sm">
            <div class="kpi-top"><div class="kpi-ico ico-amber"><i class="fa-solid fa-clock"></i></div></div>
            <div class="kpi-num amber"><?= $resumoHoje['atrasados'] ?></div>
            <div class="kpi-lbl">Atrasados</div>
        </div>
        <div class="kpi-card kpi-sm">
            <div class="kpi-top"><div class="kpi-ico ico-red"><i class="fa-solid fa-user-xmark"></i></div></div>
            <div class="kpi-num red"><?= $resumoHoje['ausentes'] + $semRegistoCount ?></div>
            <div class="kpi-lbl">Ausentes / Sem registo</div>
        </div>
    </div>

    <div class="dash-row">

        <!-- Presenças registadas hoje -->
        <div class="card card-expand">
            <div class="card-hd">
                <div class="card-title"><i class="fa-solid fa-clock-rotate-left"></i> Presenças Hoje</div>
                <span class="badge badge-gray"><?= count($presHoje) ?></span>
            </div>
            <?php if (empty($presHoje)): ?>
            <div class="empty-state"><i class="fa-solid fa-calendar"></i><p>Nenhuma presença registada ainda.</p></div>
            <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Funcionário</th><th>Entrada</th><th>Saída</th><th>Horas</th><th>Estado</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($presHoje as $p):
                        $badgeMap = [
                            'presente'  => 'badge-green',
                            'atrasado'  => 'badge-amber',
                            'ausente'   => 'badge-red',
                            'saiu_cedo' => 'badge-blue',
                        ];
                        $badgeCls = $badgeMap[$p['estado']] ?? 'badge-gray';
                        $estadoLabel = ucfirst(str_replace('_', ' ', $p['estado']));
                    ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <div class="func-av-sm">
                                    <?= $p['func_foto'] ? "<img src=\"" . UPLOAD_URL . e($p['func_foto']) . "\" style=\"width:32px;height:32px;border-radius:50%;object-fit:cover\">" : '<i class="fa-solid fa-user"></i>' ?>
                                </div>
                                <div>
                                    <div style="font-weight:600;font-size:13px"><?= e($p['func_nome']) ?></div>
                                    <div class="small text-muted"><?= e($p['func_dept'] ?? '—') ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="mono"><?= $p['hora_entrada'] ? substr($p['hora_entrada'],0,5) : '—' ?></td>
                        <td class="mono"><?= $p['hora_saida'] ? substr($p['hora_saida'],0,5) : '—' ?></td>
                        <td class="mono"><?= $p['horas'] !== null ? $p['horas'].'h' : '—' ?></td>
                        <td><span class="badge <?= $badgeCls ?>"><?= $estadoLabel ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- Funcionários sem registo hoje -->
        <?php if (!empty($semRegisto)): ?>
        <div class="card" style="min-width:260px">
            <div class="card-hd">
                <div class="card-title"><i class="fa-solid fa-user-clock"></i> Sem Registo</div>
                <span class="badge badge-amber"><?= $semRegistoCount ?></span>
            </div>
            <div class="func-mini-list" style="max-height:420px;overflow-y:auto">
                <?php foreach ($semRegisto as $f): ?>
                <div class="func-mini-item">
                    <div class="func-mini-av" style="background:var(--amber-bg,rgba(245,158,11,.12));color:var(--amber,#f59e0b)">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                    <div class="func-mini-info">
                        <div class="func-mini-nome"><?= e($f['nome']) ?></div>
                        <div class="func-mini-cargo"><?= e($f['departamento'] ?: $f['cargo'] ?: '—') ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div style="padding:12px 16px;border-top:1px solid var(--border)">
                <button class="btn-secondary" style="width:100%;font-size:12px"
                    onclick="PresencaModule.marcarAusentes()">
                    <i class="fa-solid fa-calendar-xmark"></i> Marcar todos como ausentes
                </button>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>
