<?php
/**
 * admin/pages/faltas.php — Gestão de Faltas
 */
$hoje   = date('Y-m-d');
$faltas = [];
$filtEstado = $_GET['estado'] ?? '';
try {
    $pdo = db();
    $where  = [];
    $params = [];
    if (in_array($filtEstado, ['pendente','aprovada','rejeitada'], true)) {
        $where[]           = 'f.estado = :est';
        $params[':est']    = $filtEstado;
    }
    $sql = $where ? implode(' AND ', $where) : '1=1';
    $stmt = $pdo->prepare("
        SELECT f.*,
               fu.nome AS func_nome, fu.cargo, fu.departamento, fu.foto
        FROM faltas f
        JOIN funcionarios fu ON f.funcionario_id = fu.id
        WHERE {$sql}
        ORDER BY f.criado_em DESC
        LIMIT 50
    ");
    $stmt->execute($params);
    $faltas = $stmt->fetchAll();
} catch (PDOException $e) { if (APP_DEBUG) error_log($e->getMessage()); }

function badgeFalta(string $est): string {
    return match ($est) {
        'pendente'  => '<span class="badge badge-amber">Pendente</span>',
        'aprovada'  => '<span class="badge badge-green">Aprovada</span>',
        'rejeitada' => '<span class="badge badge-red">Rejeitada</span>',
        default     => '<span class="badge">—</span>',
    };
}
function badgeTipo(string $t): string {
    return match ($t) {
        'justificada'    => '<span class="badge badge-blue">Justificada</span>',
        'injustificada'  => '<span class="badge badge-red">Injustificada</span>',
        'baixa_medica'   => '<span class="badge badge-purple">Baixa Médica</span>',
        'ferias'         => '<span class="badge badge-teal">Férias</span>',
        'licenca'        => '<span class="badge badge-gray">Licença</span>',
        default          => '<span class="badge">' . htmlspecialchars($t) . '</span>',
    };
}
?>
<div class="page-section">
    <div class="card">
        <div class="card-hd">
            <div class="card-title"><i class="fa-solid fa-calendar-xmark"></i> Gestão de Faltas</div>
            <div class="card-actions">
                <form method="GET" style="display:flex;gap:8px;">
                    <input type="hidden" name="page" value="faltas">
                    <select name="estado" class="filter-select" onchange="this.form.submit()">
                        <option value="">Todos os estados</option>
                        <option value="pendente"  <?= $filtEstado==='pendente'  ?'selected':'' ?>>Pendentes</option>
                        <option value="aprovada"  <?= $filtEstado==='aprovada'  ?'selected':'' ?>>Aprovadas</option>
                        <option value="rejeitada" <?= $filtEstado==='rejeitada' ?'selected':'' ?>>Rejeitadas</option>
                    </select>
                </form>
                <button class="btn-primary" onclick="FaltaModule.abrirForm()">
                    <i class="fa-solid fa-plus"></i> Registar Falta
                </button>
            </div>
        </div>
    </div>
    <div class="card">
        <?php if (empty($faltas)): ?>
        <div class="empty-state">
            <i class="fa-solid fa-calendar-check"></i>
            <h3>Sem faltas registadas</h3>
        </div>
        <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr><th>Funcionário</th><th>Data</th><th>Tipo</th><th>Motivo</th><th>Estado</th><th class="th-actions">Acções</th></tr>
                </thead>
                <tbody>
                <?php foreach ($faltas as $f): ?>
                <tr data-id="<?= $f['id'] ?>">
                    <td>
                        <div class="func-cell">
                            <div class="func-av sm"><?= strtoupper(substr($f['func_nome'], 0, 1)) ?></div>
                            <div>
                                <div class="func-nome"><?= e($f['func_nome']) ?></div>
                                <div class="small text-muted"><?= e($f['departamento'] ?: $f['cargo'] ?: '—') ?></div>
                            </div>
                        </div>
                    </td>
                    <td class="mono"><?= date('d/m/Y', strtotime($f['data_falta'])) ?></td>
                    <td><?= badgeTipo($f['tipo']) ?></td>
                    <td class="small text-muted"><?= e(mb_strimwidth($f['motivo'] ?? '—', 0, 40, '…')) ?></td>
                    <td><?= badgeFalta($f['estado']) ?></td>
                    <td>
                        <div class="row-actions">
                            <?php if ($f['estado'] === 'pendente'): ?>
                            <button class="icon-btn-sm ico-green" title="Aprovar"
                                    onclick="FaltaModule.aprovar(<?= $f['id'] ?>)">
                                <i class="fa-solid fa-check"></i>
                            </button>
                            <button class="icon-btn-sm ico-red" title="Rejeitar"
                                    onclick="FaltaModule.rejeitar(<?= $f['id'] ?>)">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                            <?php endif; ?>
                            <button class="icon-btn-sm ico-amber" title="Editar"
                                    onclick="FaltaModule.editar(<?= $f['id'] ?>, <?= htmlspecialchars(json_encode($f), ENT_QUOTES) ?>)">
                                <i class="fa-solid fa-pen-to-square"></i>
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
</div>

<!-- Drawer falta -->
<div class="drawer-overlay" id="faltaDrawerOverlay"></div>
<div class="drawer" id="faltaDrawer">
    <div class="drawer-hd">
        <div class="drawer-title"><i class="fa-solid fa-calendar-xmark"></i> Registar Falta</div>
        <button class="drawer-close" onclick="FaltaModule.fecharForm()"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <form id="faltaForm" novalidate>
        <input type="hidden" id="faltaId" name="id" value="">
        <div class="drawer-body">
            <div class="form-section"><div class="form-grid">
                <div class="field field-full">
                    <label>Funcionário <span class="req">*</span></label>
                    <select name="funcionario_id" id="faltaFuncId" required>
                        <option value="">Seleccionar...</option>
                        <?php try { foreach (db()->query("SELECT id, nome FROM funcionarios WHERE estado='activo' ORDER BY nome")->fetchAll() as $f) echo '<option value="'.$f['id'].'">'.e($f['nome']).'</option>'; } catch(Exception $e){} ?>
                    </select>
                </div>
                <div class="field">
                    <label>Data da Falta <span class="req">*</span></label>
                    <input type="date" name="data_falta" id="faltaData" required value="<?= $hoje ?>">
                </div>
                <div class="field">
                    <label>Tipo</label>
                    <select name="tipo" id="faltaTipo">
                        <option value="injustificada">Injustificada</option>
                        <option value="justificada">Justificada</option>
                        <option value="baixa_medica">Baixa Médica</option>
                        <option value="ferias">Férias</option>
                        <option value="licenca">Licença</option>
                    </select>
                </div>
                <div class="field">
                    <label>Estado</label>
                    <select name="estado" id="faltaEstado">
                        <option value="pendente">Pendente</option>
                        <option value="aprovada">Aprovada</option>
                        <option value="rejeitada">Rejeitada</option>
                    </select>
                </div>
                <div class="field field-full">
                    <label>Motivo / Observações</label>
                    <textarea name="motivo" id="faltaMotivo" rows="3" placeholder="Descreva o motivo da falta..."></textarea>
                </div>
            </div></div>
        </div>
        <div class="drawer-foot">
            <button type="button" class="btn-secondary" onclick="FaltaModule.fecharForm()">Cancelar</button>
            <button type="submit" class="btn-primary"><i class="fa-solid fa-floppy-disk"></i> Guardar</button>
        </div>
    </form>
</div>
