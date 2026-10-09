<?php
/**
 * admin/pages/cargos.php — Gestão de Cargos e Funções
 */

$cargos        = [];
$departamentos = [];

try {
    $pdo = db();

    $departamentos = $pdo->query(
        "SELECT id, nome FROM departamentos WHERE estado='activo' ORDER BY nome"
    )->fetchAll();

    $cargos = $pdo->query("
        SELECT c.*, d.nome AS dept_nome,
               COUNT(f.id) AS total_func
        FROM cargos c
        LEFT JOIN departamentos d ON c.departamento_id = d.id
        LEFT JOIN funcionarios  f ON f.cargo_id = c.id AND f.estado = 'activo'
        GROUP BY c.id
        ORDER BY c.nome ASC
    ")->fetchAll();

} catch (PDOException $e) {
    if (APP_DEBUG) error_log('Cargos: ' . $e->getMessage());
}
?>

<div class="page-section">

    <div class="card">
        <div class="card-hd">
            <div class="card-title"><i class="fa-solid fa-briefcase"></i> Cargos e Funções
                <span class="badge badge-gray" style="margin-left:8px"><?= count($cargos) ?></span>
            </div>
            <button class="btn-primary" onclick="CargoModule.abrirForm()">
                <i class="fa-solid fa-plus"></i> Novo Cargo
            </button>
        </div>
    </div>

    <?php if (empty($cargos)): ?>
    <div class="card">
        <div class="empty-state">
            <i class="fa-solid fa-briefcase"></i>
            <h3>Sem cargos registados</h3>
            <p>Adicione o primeiro cargo para organizar os funcionários por função.</p>
            <button class="btn-primary" onclick="CargoModule.abrirForm()" style="margin-top:12px">
                <i class="fa-solid fa-plus"></i> Criar Primeiro Cargo
            </button>
        </div>
    </div>
    <?php else: ?>
    <div class="card">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Departamento</th>
                        <th>Nível</th>
                        <th>Funcionários</th>
                        <th>Estado</th>
                        <th style="width:110px">Acções</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($cargos as $c): ?>
                <tr>
                    <td><strong><?= e($c['nome']) ?></strong>
                        <?php if ($c['descricao']): ?>
                        <div class="small text-muted"><?= e(mb_strimwidth($c['descricao'], 0, 50, '…')) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= e($c['dept_nome'] ?? '—') ?></td>
                    <td>
                        <?php
                        $nivelMap = [
                            'operacional' => ['badge-gray',   'Operacional'],
                            'tecnico'     => ['badge-blue',   'Técnico'],
                            'gestor'      => ['badge-purple', 'Gestor'],
                            'director'    => ['badge-amber',  'Director'],
                        ];
                        [$cls, $lbl] = $nivelMap[$c['nivel']] ?? ['badge-gray', ucfirst($c['nivel'])];
                        echo "<span class=\"badge {$cls}\">{$lbl}</span>";
                        ?>
                    </td>
                    <td>
                        <span class="badge badge-green"><?= (int)$c['total_func'] ?></span>
                    </td>
                    <td>
                        <?= $c['estado'] === 'activo'
                            ? '<span class="badge badge-green">Activo</span>'
                            : '<span class="badge badge-red">Inactivo</span>' ?>
                    </td>
                    <td>
                        <div class="row-actions">
                            <button class="btn-icon" title="Editar"
                                onclick="CargoModule.editar(<?= $c['id'] ?>, <?= htmlspecialchars(json_encode($c), ENT_QUOTES) ?>)">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <button class="btn-icon btn-icon-red" title="Desactivar"
                                onclick="CargoModule.desactivar(<?= $c['id'] ?>, '<?= e($c['nome']) ?>')">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

</div>

<!-- Modal de criação/edição de cargo -->
<div class="modal-backdrop" id="cargoModalBackdrop" style="display:none" onclick="CargoModule.fechar()"></div>
<div class="modal" id="cargoModal" style="display:none">
    <div class="modal-hd">
        <div class="modal-title" id="cargoModalTitle"><i class="fa-solid fa-briefcase"></i> Novo Cargo</div>
        <button class="modal-close" onclick="CargoModule.fechar()"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-body">
        <input type="hidden" id="cargoId">
        <div class="field-group">
            <div class="field">
                <label>Nome do Cargo *</label>
                <input type="text" id="cargoNome" placeholder="Ex: Professor de Matemática" class="field-input">
            </div>
            <div class="field">
                <label>Departamento</label>
                <select id="cargoDept" class="field-input">
                    <option value="">— Nenhum —</option>
                    <?php foreach ($departamentos as $d): ?>
                    <option value="<?= $d['id'] ?>"><?= e($d['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="field-group">
            <div class="field">
                <label>Nível</label>
                <select id="cargoNivel" class="field-input">
                    <option value="operacional">Operacional</option>
                    <option value="tecnico">Técnico</option>
                    <option value="gestor">Gestor</option>
                    <option value="director">Director</option>
                </select>
            </div>
            <div class="field">
                <label>Estado</label>
                <select id="cargoEstado" class="field-input">
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                </select>
            </div>
        </div>
        <div class="field">
            <label>Descrição</label>
            <textarea id="cargoDescricao" class="field-input" rows="2" placeholder="Descreva as responsabilidades..."></textarea>
        </div>
    </div>
    <div class="modal-ft">
        <button class="btn-secondary" onclick="CargoModule.fechar()">Cancelar</button>
        <button class="btn-primary" onclick="CargoModule.guardar()">
            <i class="fa-solid fa-floppy-disk"></i> Guardar
        </button>
    </div>
</div>

<script>
const CargoModule = {
    editandoId: null,

    abrirForm() {
        this.editandoId = null;
        document.getElementById('cargoId').value = '';
        document.getElementById('cargoNome').value = '';
        document.getElementById('cargoDept').value = '';
        document.getElementById('cargoNivel').value = 'operacional';
        document.getElementById('cargoEstado').value = 'activo';
        document.getElementById('cargoDescricao').value = '';
        document.getElementById('cargoModalTitle').innerHTML = '<i class="fa-solid fa-briefcase"></i> Novo Cargo';
        document.getElementById('cargoModal').style.display = '';
        document.getElementById('cargoModalBackdrop').style.display = '';
        document.getElementById('cargoNome').focus();
    },

    editar(id, dados) {
        this.editandoId = id;
        document.getElementById('cargoId').value = id;
        document.getElementById('cargoNome').value = dados.nome || '';
        document.getElementById('cargoDept').value = dados.departamento_id || '';
        document.getElementById('cargoNivel').value = dados.nivel || 'operacional';
        document.getElementById('cargoEstado').value = dados.estado || 'activo';
        document.getElementById('cargoDescricao').value = dados.descricao || '';
        document.getElementById('cargoModalTitle').innerHTML = '<i class="fa-solid fa-pen"></i> Editar Cargo';
        document.getElementById('cargoModal').style.display = '';
        document.getElementById('cargoModalBackdrop').style.display = '';
    },

    fechar() {
        document.getElementById('cargoModal').style.display = 'none';
        document.getElementById('cargoModalBackdrop').style.display = 'none';
    },

    async guardar() {
        const nome = document.getElementById('cargoNome').value.trim();
        if (!nome) { AdminApp.toast('O nome do cargo é obrigatório.', 'error'); return; }

        const payload = {
            nome,
            departamento_id: document.getElementById('cargoDept').value || null,
            nivel:           document.getElementById('cargoNivel').value,
            estado:          document.getElementById('cargoEstado').value,
            descricao:       document.getElementById('cargoDescricao').value.trim(),
        };

        const id  = this.editandoId;
        const url = id
            ? `${window.SYS.apiUrl}/cargos/index.php?id=${id}`
            : `${window.SYS.apiUrl}/cargos/index.php`;
        const method = id ? 'PUT' : 'POST';

        const { ok, data } = await api(url, { method, body: JSON.stringify(payload) });

        if (ok && data.success) {
            AdminApp.toast(data.message || 'Guardado com sucesso.', 'success');
            this.fechar();
            setTimeout(() => location.reload(), 800);
        } else {
            AdminApp.toast(data.message || 'Erro ao guardar.', 'error');
        }
    },

    async desactivar(id, nome) {
        if (!confirm(`Desactivar o cargo "${nome}"?`)) return;
        const { ok, data } = await api(`${window.SYS.apiUrl}/cargos/index.php?id=${id}`, { method: 'DELETE' });
        if (ok && data.success) {
            AdminApp.toast('Cargo desactivado.', 'success');
            setTimeout(() => location.reload(), 800);
        } else {
            AdminApp.toast(data.message || 'Erro ao desactivar.', 'error');
        }
    },
};
</script>
