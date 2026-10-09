<?php
/**
 * admin/pages/departamentos.php — Gestão de Departamentos
 */
$departamentos = [];
try {
    $pdo = db();
    $departamentos = $pdo->query("
        SELECT d.*,
               COUNT(f.id) AS total_func
        FROM departamentos d
        LEFT JOIN funcionarios f ON f.departamento_id = d.id AND f.estado = 'activo'
        GROUP BY d.id
        ORDER BY d.nome ASC
    ")->fetchAll();
} catch (PDOException $e) {
    if (APP_DEBUG) error_log('Departamentos: ' . $e->getMessage());
}
?>

<div class="page-section">
    <div class="card">
        <div class="card-hd">
            <div class="card-title"><i class="fa-solid fa-sitemap"></i> Departamentos</div>
            <button class="btn-primary" onclick="DeptModule.abrirForm()">
                <i class="fa-solid fa-plus"></i> Novo Departamento
            </button>
        </div>
    </div>

    <div class="cards-grid">
        <?php foreach ($departamentos as $d): ?>
        <div class="dept-card <?= $d['estado'] === 'inactivo' ? 'dept-inactive' : '' ?>">
            <div class="dept-card-hd">
                <div class="dept-card-ico"><i class="fa-solid fa-sitemap"></i></div>
                <div>
                    <div class="dept-card-nome"><?= e($d['nome']) ?></div>
                    <div class="dept-card-estado">
                        <?= $d['estado'] === 'activo'
                            ? '<span class="badge badge-green">Activo</span>'
                            : '<span class="badge badge-red">Inactivo</span>' ?>
                    </div>
                </div>
                <div style="margin-left:auto;display:flex;gap:4px;">
                    <button class="icon-btn-sm ico-amber" onclick="DeptModule.editar(<?= $d['id'] ?>, <?= htmlspecialchars(json_encode($d), ENT_QUOTES) ?>)" title="Editar">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </button>
                </div>
            </div>
            <?php if ($d['descricao']): ?>
            <div class="dept-card-desc"><?= e($d['descricao']) ?></div>
            <?php endif; ?>
            <div class="dept-card-ft">
                <span><i class="fa-solid fa-users"></i> <?= (int)$d['total_func'] ?> funcionário(s)</span>
                <span class="text-muted small"><?= date('d/m/Y', strtotime($d['criado_em'])) ?></span>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($departamentos)): ?>
        <div class="empty-state" style="grid-column:1/-1">
            <i class="fa-solid fa-sitemap"></i>
            <h3>Nenhum departamento</h3>
            <button class="btn-primary" onclick="DeptModule.abrirForm()">
                <i class="fa-solid fa-plus"></i> Criar Departamento
            </button>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Drawer departamento -->
<div class="drawer-overlay" id="deptDrawerOverlay"></div>
<div class="drawer" id="deptDrawer">
    <div class="drawer-hd">
        <div class="drawer-title" id="deptDrawerTitle"><i class="fa-solid fa-sitemap"></i> Novo Departamento</div>
        <button class="drawer-close" onclick="DeptModule.fecharForm()"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <form id="deptForm" novalidate>
        <input type="hidden" id="deptId" name="id" value="">
        <div class="drawer-body">
            <div class="form-section">
                <div class="form-grid">
                    <div class="field field-full">
                        <label>Nome do Departamento <span class="req">*</span></label>
                        <input type="text" name="nome" id="deptNome" required placeholder="Ex: Professores, Administração">
                    </div>
                    <div class="field field-full">
                        <label>Descrição</label>
                        <textarea name="descricao" id="deptDesc" rows="3" placeholder="Breve descrição do departamento..."></textarea>
                    </div>
                    <div class="field">
                        <label>Estado</label>
                        <select name="estado" id="deptEstado">
                            <option value="activo">Activo</option>
                            <option value="inactivo">Inactivo</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <div class="drawer-foot">
            <button type="button" class="btn-secondary" onclick="DeptModule.fecharForm()">Cancelar</button>
            <button type="submit" class="btn-primary"><i class="fa-solid fa-floppy-disk"></i> Guardar</button>
        </div>
    </form>
</div>
