<?php
/**
 * admin/pages/presencas.php — Controlo de Presenças
 * Registo, listagem por data, marcação rápida e auto-ausentes.
 */

$hoje       = date('Y-m-d');
$dataFiltro = $_GET['data'] ?? $hoje;
$presencas  = [];
$resumo     = ['presente' => 0, 'ausente' => 0, 'atrasado' => 0, 'saiu_cedo' => 0, 'total_activos' => 0];
$semRegisto = [];

try {
    $pdo = db();

    $resumo['total_activos'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM funcionarios WHERE estado='activo'"
    )->fetchColumn();

    $s = $pdo->prepare("
        SELECT p.*,
               f.nome AS func_nome, f.cargo AS func_cargo,
               f.departamento AS func_dept, f.foto AS func_foto,
               CASE WHEN p.hora_entrada IS NOT NULL AND p.hora_saida IS NOT NULL
                    THEN ROUND(TIME_TO_SEC(TIMEDIFF(p.hora_saida, p.hora_entrada))/3600, 1)
                    ELSE NULL END AS horas
        FROM presencas p
        JOIN funcionarios f ON p.funcionario_id = f.id
        WHERE p.data = :d
        ORDER BY p.hora_entrada DESC, f.nome ASC
    ");
    $s->execute([':d' => $dataFiltro]);
    $presencas = $s->fetchAll();

    foreach ($presencas as $r) {
        $k = $r['estado'];
        $resumo[$k] = ($resumo[$k] ?? 0) + 1;
    }

    // Funcionários activos sem registo nesta data
    $s2 = $pdo->prepare("
        SELECT f.id, f.nome, f.cargo, f.departamento, f.turno, f.foto
        FROM funcionarios f
        WHERE f.estado = 'activo'
          AND f.id NOT IN (SELECT funcionario_id FROM presencas WHERE data = :d)
        ORDER BY f.nome
        LIMIT 50
    ");
    $s2->execute([':d' => $dataFiltro]);
    $semRegisto = $s2->fetchAll();

} catch (PDOException $e) {
    if (APP_DEBUG) error_log('Presenças: ' . $e->getMessage());
}

$semRegistoCount = count($semRegisto);

function badgeEstado(string $est): string {
    return match ($est) {
        'presente'  => '<span class="badge badge-green">Presente</span>',
        'ausente'   => '<span class="badge badge-red">Ausente</span>',
        'atrasado'  => '<span class="badge badge-amber">Atrasado</span>',
        'saiu_cedo' => '<span class="badge badge-blue">Saiu cedo</span>',
        default     => '<span class="badge">—</span>',
    };
}
?>

<div class="page-section">

    <!-- KPI resumo do dia -->
    <div class="kpi-grid kpi-grid-4">
        <div class="kpi-card kpi-sm">
            <div class="kpi-top"><div class="kpi-ico ico-blue"><i class="fa-solid fa-users"></i></div></div>
            <div class="kpi-num"><?= $resumo['total_activos'] ?></div>
            <div class="kpi-lbl">Total Activos</div>
        </div>
        <div class="kpi-card kpi-sm">
            <div class="kpi-top"><div class="kpi-ico ico-green"><i class="fa-solid fa-user-check"></i></div></div>
            <div class="kpi-num green"><?= $resumo['presente'] ?></div>
            <div class="kpi-lbl">Presentes</div>
        </div>
        <div class="kpi-card kpi-sm">
            <div class="kpi-top"><div class="kpi-ico ico-amber"><i class="fa-solid fa-clock"></i></div></div>
            <div class="kpi-num amber"><?= $resumo['atrasado'] ?></div>
            <div class="kpi-lbl">Atrasados</div>
        </div>
        <div class="kpi-card kpi-sm">
            <div class="kpi-top"><div class="kpi-ico ico-red"><i class="fa-solid fa-user-xmark"></i></div></div>
            <div class="kpi-num red"><?= $resumo['ausente'] ?></div>
            <div class="kpi-lbl">Ausentes</div>
        </div>
    </div>

    <!-- Barra de controlo -->
    <div class="card">
        <div class="card-hd">
            <div class="card-title"><i class="fa-solid fa-clock-rotate-left"></i> Controlo de Presenças</div>
            <div class="card-actions">
                <form method="GET" style="display:flex;gap:8px;align-items:center;">
                    <input type="hidden" name="page" value="presencas">
                    <input type="date" name="data" value="<?= e($dataFiltro) ?>"
                           max="<?= date('Y-m-d') ?>"
                           onchange="this.form.submit()"
                           class="filter-date">
                </form>
                <?php if ($dataFiltro === $hoje): ?>
                <button class="btn-amber" onclick="PresencaModule.autoAusentes()"
                        title="Marcar como ausentes os funcionários sem registo hoje">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> Auto-Ausentes
                </button>
                <button class="btn-primary" onclick="PresencaModule.abrirForm()">
                    <i class="fa-solid fa-plus"></i> Registar
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="presencas-layout">

        <!-- Coluna esquerda: Lista de presenças -->
        <div class="card card-expand">
            <div class="card-hd">
                <div class="card-title">
                    Registos de <?= date('d/m/Y', strtotime($dataFiltro)) ?>
                    <span class="badge badge-gray"><?= count($presencas) ?></span>
                </div>
            </div>

            <?php if (empty($presencas)): ?>
            <div class="empty-state">
                <i class="fa-solid fa-fingerprint"></i>
                <h3>Sem registos nesta data</h3>
                <p>Nenhum funcionário tem presença registada em <?= date('d/m/Y', strtotime($dataFiltro)) ?>.</p>
                <?php if ($dataFiltro === $hoje): ?>
                <button class="btn-primary" onclick="PresencaModule.abrirForm()">
                    <i class="fa-solid fa-plus"></i> Registar presença
                </button>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Funcionário</th>
                            <th>Entrada</th>
                            <th>Saída</th>
                            <th>Horas</th>
                            <th>Estado</th>
                            <th class="th-actions">Acções</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($presencas as $p):
                            $fotoSrc = $p['func_foto'] ? UPLOAD_URL . e($p['func_foto']) : null;
                            $ini     = strtoupper(substr($p['func_nome'], 0, 1));
                        ?>
                        <tr data-id="<?= $p['id'] ?>">
                            <td>
                                <div class="func-cell">
                                    <div class="func-av sm"
                                         <?= $fotoSrc ? "style=\"background-image:url('{$fotoSrc}');background-size:cover;\"" : '' ?>>
                                        <?= $fotoSrc ? '' : e($ini) ?>
                                    </div>
                                    <div>
                                        <div class="func-nome"><?= e($p['func_nome']) ?></div>
                                        <div class="func-bi small text-muted"><?= e($p['func_dept'] ?: $p['func_cargo'] ?: '—') ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="mono"><?= $p['hora_entrada'] ? substr($p['hora_entrada'], 0, 5) : '—' ?></td>
                            <td class="mono"><?= $p['hora_saida']   ? substr($p['hora_saida'],   0, 5) : '—' ?></td>
                            <td class="mono"><?= $p['horas'] !== null ? $p['horas'] . 'h' : '—' ?></td>
                            <td><?= badgeEstado($p['estado']) ?></td>
                            <td>
                                <div class="row-actions">
                                    <?php if (!$p['hora_saida'] && $p['hora_entrada'] && $dataFiltro === $hoje): ?>
                                    <button class="icon-btn-sm ico-green" title="Registar saída"
                                            onclick="PresencaModule.registarSaida(<?= $p['id'] ?>, '<?= e($p['func_nome']) ?>')">
                                        <i class="fa-solid fa-right-from-bracket"></i>
                                    </button>
                                    <?php endif; ?>
                                    <button class="icon-btn-sm ico-amber" title="Editar"
                                            onclick="PresencaModule.editar(<?= $p['id'] ?>, <?= htmlspecialchars(json_encode($p), ENT_QUOTES) ?>)">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <button class="icon-btn-sm ico-red" title="Eliminar"
                                            onclick="PresencaModule.eliminar(<?= $p['id'] ?>, '<?= e($p['func_nome']) ?>')">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- Coluna direita: Sem registo (apenas hoje) -->
        <?php if ($dataFiltro === $hoje && !empty($semRegisto)): ?>
        <div class="card presencas-sidebar">
            <div class="card-hd">
                <div class="card-title">
                    <i class="fa-solid fa-user-clock"></i> Sem Registo
                    <span class="badge badge-amber"><?= $semRegistoCount ?></span>
                </div>
            </div>
            <div class="sem-registo-list">
                <?php foreach ($semRegisto as $f):
                    $ini     = strtoupper(substr($f['nome'], 0, 1));
                    $fotoSrc = $f['foto'] ? UPLOAD_URL . e($f['foto']) : null;
                ?>
                <div class="sem-reg-item">
                    <div class="func-av sm"
                         <?= $fotoSrc ? "style=\"background-image:url('{$fotoSrc}');background-size:cover;\"" : '' ?>>
                        <?= $fotoSrc ? '' : e($ini) ?>
                    </div>
                    <div style="flex:1;min-width:0">
                        <div class="func-nome truncate"><?= e($f['nome']) ?></div>
                        <div class="small text-muted truncate"><?= e($f['turno'] ?: $f['cargo'] ?: '—') ?></div>
                    </div>
                    <button class="icon-btn-sm ico-green" title="Registar entrada"
                            onclick="PresencaModule.registarRapido(<?= $f['id'] ?>, '<?= e($f['nome']) ?>')">
                        <i class="fa-solid fa-fingerprint"></i>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

    </div><!-- /presencas-layout -->

</div>

<!-- Drawer de registo de presença -->
<div class="drawer-overlay" id="presDrawerOverlay"></div>
<div class="drawer" id="presDrawer">
    <div class="drawer-hd">
        <div class="drawer-title" id="presDrawerTitle">
            <i class="fa-solid fa-fingerprint"></i> Registar Presença
        </div>
        <button class="drawer-close" onclick="PresencaModule.fecharForm()">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <form id="presForm" novalidate>
        <input type="hidden" id="presId" name="id" value="">
        <div class="drawer-body">
            <div class="form-section">
                <div class="form-grid">
                    <div class="field field-full">
                        <label>Funcionário <span class="req">*</span></label>
                        <select name="funcionario_id" id="presFuncId" required>
                            <option value="">Seleccionar funcionário...</option>
                            <?php
                            try {
                                $funcs = db()->query("SELECT id, nome, cargo FROM funcionarios WHERE estado='activo' ORDER BY nome")->fetchAll();
                                foreach ($funcs as $f) {
                                    echo '<option value="' . $f['id'] . '">' . e($f['nome']) . ' — ' . e($f['cargo'] ?: '—') . '</option>';
                                }
                            } catch (Exception) {}
                            ?>
                        </select>
                    </div>
                    <div class="field">
                        <label>Data</label>
                        <input type="date" name="data" id="presData"
                               value="<?= $hoje ?>" max="<?= $hoje ?>">
                    </div>
                    <div class="field">
                        <label>Hora de Entrada</label>
                        <input type="time" name="hora_entrada" id="presHoraEnt"
                               value="<?= date('H:i') ?>">
                    </div>
                    <div class="field">
                        <label>Estado</label>
                        <select name="estado" id="presEstado">
                            <option value="presente">Presente</option>
                            <option value="atrasado">Atrasado</option>
                            <option value="ausente">Ausente</option>
                            <option value="saiu_cedo">Saiu cedo</option>
                        </select>
                    </div>
                    <div class="field field-full">
                        <label>Observações</label>
                        <textarea name="observacoes" id="presObs" rows="2" placeholder="Notas opcionais..."></textarea>
                    </div>
                </div>
            </div>
        </div>
        <div class="drawer-foot">
            <button type="button" class="btn-secondary" onclick="PresencaModule.fecharForm()">Cancelar</button>
            <button type="submit" class="btn-primary" id="presSubmitBtn">
                <i class="fa-solid fa-floppy-disk"></i> Guardar
            </button>
        </div>
    </form>
</div>
