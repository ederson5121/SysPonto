<?php
/**
 * admin/pages/permissoes.php — Gestão de Utilizadores e Permissões Admin
 */
requirePermission('*');

$utilizadores = [];
$perfis       = [];

try {
    $pdo = db();
    $utilizadores = $pdo->query("
        SELECT id, nome, email, cargo, perfil, estado, ultimo_acesso, criado_em
        FROM utilizadores
        ORDER BY perfil ASC, nome ASC
    ")->fetchAll();

    $perfis = $pdo->query("SELECT perfil, descricao FROM perfis_permissoes ORDER BY perfil")->fetchAll();

} catch (PDOException $e) {
    if (APP_DEBUG) error_log('Permissões: ' . $e->getMessage());
}

$perfilBadge = [
    'super_admin' => 'badge-red',
    'admin'       => 'badge-purple',
    'rh'          => 'badge-blue',
    'viewer'      => 'badge-gray',
];
$perfilLabel = [
    'super_admin' => 'Super Admin',
    'admin'       => 'Admin',
    'rh'          => 'Recursos Humanos',
    'viewer'      => 'Visualizador',
];
?>

<div class="page-section">

    <div class="card">
        <div class="card-hd">
            <div class="card-title"><i class="fa-solid fa-shield-halved"></i> Utilizadores do Painel Admin
                <span class="badge badge-gray" style="margin-left:8px"><?= count($utilizadores) ?></span>
            </div>
            <button class="btn-primary" onclick="PermModule.abrirForm()">
                <i class="fa-solid fa-user-plus"></i> Novo Utilizador
            </button>
        </div>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Cargo</th>
                        <th>Perfil</th>
                        <th>Estado</th>
                        <th>Último Acesso</th>
                        <th style="width:90px">Acções</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($utilizadores as $u):
                    $pCls = $perfilBadge[$u['perfil']] ?? 'badge-gray';
                    $pLbl = $perfilLabel[$u['perfil']] ?? ucfirst($u['perfil']);
                    $eCls = $u['estado'] === 'activo' ? 'badge-green' : ($u['estado'] === 'bloqueado' ? 'badge-red' : 'badge-amber');
                ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px">
                            <div class="func-av-sm" style="background:var(--accent-bg);color:var(--accent);font-size:11px;font-weight:700">
                                <?= strtoupper(substr($u['nome'],0,2)) ?>
                            </div>
                            <strong><?= e($u['nome']) ?></strong>
                        </div>
                    </td>
                    <td class="small mono"><?= e($u['email']) ?></td>
                    <td class="small"><?= e($u['cargo'] ?? '—') ?></td>
                    <td><span class="badge <?= $pCls ?>"><?= $pLbl ?></span></td>
                    <td><span class="badge <?= $eCls ?>"><?= ucfirst($u['estado']) ?></span></td>
                    <td class="small text-muted">
                        <?= $u['ultimo_acesso'] ? date('d/m/Y H:i', strtotime($u['ultimo_acesso'])) : '—' ?>
                    </td>
                    <td>
                        <div class="row-actions">
                            <button class="btn-icon" title="Editar"
                                onclick="PermModule.editar(<?= $u['id'] ?>, <?= htmlspecialchars(json_encode($u), ENT_QUOTES) ?>)">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <?php if ($u['id'] !== (int) currentUserField('id')): ?>
                            <button class="btn-icon btn-icon-red" title="Desactivar"
                                onclick="PermModule.desactivar(<?= $u['id'] ?>, '<?= e($u['nome']) ?>')">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tabela de perfis e permissões -->
    <div class="card">
        <div class="card-hd"><div class="card-title"><i class="fa-solid fa-list-check"></i> Perfis e Permissões</div></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Perfil</th><th>Descrição</th></tr></thead>
                <tbody>
                <?php foreach ($perfis as $p): ?>
                <tr>
                    <td><span class="badge <?= $perfilBadge[$p['perfil']] ?? 'badge-gray' ?>"><?= $perfilLabel[$p['perfil']] ?? ucfirst($p['perfil']) ?></span></td>
                    <td class="small"><?= e($p['descricao'] ?? '—') ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Modal -->
<div class="modal-backdrop" id="permModalBackdrop" style="display:none" onclick="PermModule.fechar()"></div>
<div class="modal" id="permModal" style="display:none">
    <div class="modal-hd">
        <div class="modal-title" id="permModalTitle"><i class="fa-solid fa-user-plus"></i> Novo Utilizador</div>
        <button class="modal-close" onclick="PermModule.fechar()"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-body">
        <input type="hidden" id="permId">
        <div class="field-group">
            <div class="field">
                <label>Nome *</label>
                <input type="text" id="permNome" class="field-input" placeholder="Nome completo">
            </div>
            <div class="field">
                <label>E-mail *</label>
                <input type="email" id="permEmail" class="field-input" placeholder="utilizador@escola.ao">
            </div>
        </div>
        <div class="field-group">
            <div class="field">
                <label>Cargo</label>
                <input type="text" id="permCargo" class="field-input" placeholder="Ex: Diretor RH">
            </div>
            <div class="field">
                <label>Perfil *</label>
                <select id="permPerfil" class="field-input">
                    <option value="viewer">Visualizador</option>
                    <option value="rh">Recursos Humanos</option>
                    <option value="admin">Admin</option>
                    <option value="super_admin">Super Admin</option>
                </select>
            </div>
        </div>
        <div class="field-group">
            <div class="field">
                <label>Palavra-passe <span id="passHint" class="small text-muted">(obrigatória para novo)</span></label>
                <div class="pass-wrap">
                    <input type="password" id="permPass" class="field-input" placeholder="Mínimo 8 caracteres">
                    <button type="button" class="pass-toggle" onclick="this.previousElementSibling.type=this.previousElementSibling.type==='password'?'text':'password'">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>
            <div class="field">
                <label>Estado</label>
                <select id="permEstado" class="field-input">
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                    <option value="bloqueado">Bloqueado</option>
                </select>
            </div>
        </div>
    </div>
    <div class="modal-ft">
        <button class="btn-secondary" onclick="PermModule.fechar()">Cancelar</button>
        <button class="btn-primary" onclick="PermModule.guardar()">
            <i class="fa-solid fa-floppy-disk"></i> Guardar
        </button>
    </div>
</div>

<script>
const PermModule = {
    editandoId: null,

    abrirForm() {
        this.editandoId = null;
        ['permId','permNome','permEmail','permCargo','permPass'].forEach(id => { const el=document.getElementById(id); if(el) el.value=''; });
        document.getElementById('permPerfil').value = 'viewer';
        document.getElementById('permEstado').value = 'activo';
        document.getElementById('passHint').textContent = '(obrigatória para novo)';
        document.getElementById('permModalTitle').innerHTML = '<i class="fa-solid fa-user-plus"></i> Novo Utilizador';
        document.getElementById('permModal').style.display = '';
        document.getElementById('permModalBackdrop').style.display = '';
        document.getElementById('permNome').focus();
    },

    editar(id, dados) {
        this.editandoId = id;
        document.getElementById('permId').value     = id;
        document.getElementById('permNome').value   = dados.nome  || '';
        document.getElementById('permEmail').value  = dados.email || '';
        document.getElementById('permCargo').value  = dados.cargo || '';
        document.getElementById('permPerfil').value = dados.perfil || 'viewer';
        document.getElementById('permEstado').value = dados.estado || 'activo';
        document.getElementById('permPass').value   = '';
        document.getElementById('passHint').textContent = '(deixar vazio para não alterar)';
        document.getElementById('permModalTitle').innerHTML = '<i class="fa-solid fa-pen"></i> Editar Utilizador';
        document.getElementById('permModal').style.display = '';
        document.getElementById('permModalBackdrop').style.display = '';
    },

    fechar() {
        document.getElementById('permModal').style.display = 'none';
        document.getElementById('permModalBackdrop').style.display = 'none';
    },

    async guardar() {
        const nome  = document.getElementById('permNome').value.trim();
        const email = document.getElementById('permEmail').value.trim();
        const pass  = document.getElementById('permPass').value;

        if (!nome)  { AdminApp.toast('O nome é obrigatório.', 'error'); return; }
        if (!email) { AdminApp.toast('O e-mail é obrigatório.', 'error'); return; }
        if (!this.editandoId && !pass) { AdminApp.toast('A palavra-passe é obrigatória para novos utilizadores.', 'error'); return; }
        if (pass && pass.length < 8) { AdminApp.toast('A palavra-passe deve ter pelo menos 8 caracteres.', 'error'); return; }

        const payload = {
            nome, email,
            cargo:  document.getElementById('permCargo').value.trim(),
            perfil: document.getElementById('permPerfil').value,
            estado: document.getElementById('permEstado').value,
        };
        if (pass) payload.password = pass;

        const id     = this.editandoId;
        const url    = id ? `${window.SYS.apiUrl}/auth/utilizadores.php?id=${id}` : `${window.SYS.apiUrl}/auth/utilizadores.php`;
        const method = id ? 'PUT' : 'POST';

        const { ok, data } = await api(url, { method, body: JSON.stringify(payload) });
        if (ok && data.success) {
            AdminApp.toast(data.message || 'Guardado!', 'success');
            this.fechar();
            setTimeout(() => location.reload(), 800);
        } else {
            AdminApp.toast(data.message || 'Erro ao guardar.', 'error');
        }
    },

    async desactivar(id, nome) {
        if (!confirm(`Desactivar o utilizador "${nome}"?`)) return;
        const { ok, data } = await api(`${window.SYS.apiUrl}/auth/utilizadores.php?id=${id}`, { method: 'DELETE' });
        if (ok && data.success) {
            AdminApp.toast('Utilizador desactivado.', 'success');
            setTimeout(() => location.reload(), 800);
        } else {
            AdminApp.toast(data.message || 'Erro.', 'error');
        }
    },
};
</script>
