<?php
/**
 * admin/pages/turnos.php — Gestão de Turnos de Trabalho
 */

$turnos = [];

try {
    $pdo    = db();
    $turnos = $pdo->query("
        SELECT t.*,
               COUNT(f.id) AS total_func
        FROM turnos t
        LEFT JOIN funcionarios f ON f.turno_id = t.id AND f.estado = 'activo'
        GROUP BY t.id
        ORDER BY t.hora_inicio ASC
    ")->fetchAll();
} catch (PDOException $e) {
    if (APP_DEBUG) error_log('Turnos: ' . $e->getMessage());
}

$corMap = [
    'blue'   => ['#3b82f6', 'Azul'],
    'green'  => ['#22c55e', 'Verde'],
    'amber'  => ['#f59e0b', 'Âmbar'],
    'red'    => ['#ef4444', 'Vermelho'],
    'purple' => ['#a855f7', 'Roxo'],
    'teal'   => ['#14b8a6', 'Teal'],
    'gray'   => ['#6b7280', 'Cinza'],
];
?>

<div class="page-section">

    <div class="card">
        <div class="card-hd">
            <div class="card-title"><i class="fa-solid fa-rotate"></i> Turnos de Trabalho
                <span class="badge badge-gray" style="margin-left:8px"><?= count($turnos) ?></span>
            </div>
            <button class="btn-primary" onclick="TurnoModule.abrirForm()">
                <i class="fa-solid fa-plus"></i> Novo Turno
            </button>
        </div>
    </div>

    <div class="cards-grid" style="grid-template-columns:repeat(auto-fill,minmax(280px,1fr))">
    <?php foreach ($turnos as $t):
        [$hexCor, $corLabel] = $corMap[$t['cor']] ?? ['#6b7280', 'Cinza'];
        $durMin = (strtotime($t['hora_fim']) - strtotime($t['hora_inicio'])) / 60;
        if ($durMin < 0) $durMin += 1440; // turno nocturno que passa meia-noite
        $durH = round($durMin / 60, 1);
    ?>
    <div class="dept-card <?= $t['estado'] === 'inactivo' ? 'dept-inactive' : '' ?>">
        <div class="dept-card-hd">
            <div class="dept-card-ico" style="background:<?= $hexCor ?>22;color:<?= $hexCor ?>">
                <i class="fa-solid fa-rotate"></i>
            </div>
            <div>
                <div class="dept-card-nome"><?= e($t['nome']) ?></div>
                <div class="dept-card-estado">
                    <?= $t['estado'] === 'activo'
                        ? '<span class="badge badge-green">Activo</span>'
                        : '<span class="badge badge-red">Inactivo</span>' ?>
                </div>
            </div>
        </div>
        <div class="dept-card-stats">
            <div class="dept-stat">
                <div class="dept-stat-num"><?= substr($t['hora_inicio'],0,5) ?></div>
                <div class="dept-stat-lbl">Entrada</div>
            </div>
            <div class="dept-stat">
                <div class="dept-stat-num"><?= substr($t['hora_fim'],0,5) ?></div>
                <div class="dept-stat-lbl">Saída</div>
            </div>
            <div class="dept-stat">
                <div class="dept-stat-num"><?= $durH ?>h</div>
                <div class="dept-stat-lbl">Duração</div>
            </div>
            <div class="dept-stat">
                <div class="dept-stat-num"><?= (int)$t['total_func'] ?></div>
                <div class="dept-stat-lbl">Funcionários</div>
            </div>
        </div>
        <div class="dept-card-ft">
            <button class="btn-ghost btn-sm" onclick="TurnoModule.editar(<?= $t['id'] ?>, <?= htmlspecialchars(json_encode($t), ENT_QUOTES) ?>)">
                <i class="fa-solid fa-pen"></i> Editar
            </button>
            <button class="btn-ghost btn-sm btn-ghost-red" onclick="TurnoModule.desactivar(<?= $t['id'] ?>, '<?= e($t['nome']) ?>')">
                <i class="fa-solid fa-trash"></i>
            </button>
        </div>
    </div>
    <?php endforeach; ?>

    <?php if (empty($turnos)): ?>
    <div class="card" style="grid-column:1/-1">
        <div class="empty-state">
            <i class="fa-solid fa-rotate"></i>
            <h3>Sem turnos registados</h3>
            <p>Crie turnos para organizar os horários dos funcionários.</p>
            <button class="btn-primary" onclick="TurnoModule.abrirForm()" style="margin-top:12px">
                <i class="fa-solid fa-plus"></i> Criar Primeiro Turno
            </button>
        </div>
    </div>
    <?php endif; ?>
    </div>

</div>

<!-- Modal -->
<div class="modal-backdrop" id="turnoModalBackdrop" style="display:none" onclick="TurnoModule.fechar()"></div>
<div class="modal" id="turnoModal" style="display:none">
    <div class="modal-hd">
        <div class="modal-title" id="turnoModalTitle"><i class="fa-solid fa-rotate"></i> Novo Turno</div>
        <button class="modal-close" onclick="TurnoModule.fechar()"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-body">
        <input type="hidden" id="turnoId">
        <div class="field">
            <label>Nome do Turno *</label>
            <input type="text" id="turnoNome" placeholder="Ex: Turno da Manhã" class="field-input">
        </div>
        <div class="field-group">
            <div class="field">
                <label>Hora de Entrada *</label>
                <input type="time" id="turnoInicio" class="field-input" value="07:00">
            </div>
            <div class="field">
                <label>Hora de Saída *</label>
                <input type="time" id="turnoFim" class="field-input" value="13:00">
            </div>
        </div>
        <div class="field-group">
            <div class="field">
                <label>Cor identificadora</label>
                <select id="turnoCor" class="field-input">
                    <option value="blue">Azul</option>
                    <option value="green">Verde</option>
                    <option value="amber">Âmbar</option>
                    <option value="red">Vermelho</option>
                    <option value="purple">Roxo</option>
                    <option value="teal">Teal</option>
                    <option value="gray">Cinza</option>
                </select>
            </div>
            <div class="field">
                <label>Estado</label>
                <select id="turnoEstado" class="field-input">
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                </select>
            </div>
        </div>
    </div>
    <div class="modal-ft">
        <button class="btn-secondary" onclick="TurnoModule.fechar()">Cancelar</button>
        <button class="btn-primary" onclick="TurnoModule.guardar()">
            <i class="fa-solid fa-floppy-disk"></i> Guardar
        </button>
    </div>
</div>

<script>
const TurnoModule = {
    editandoId: null,

    abrirForm() {
        this.editandoId = null;
        document.getElementById('turnoId').value = '';
        document.getElementById('turnoNome').value = '';
        document.getElementById('turnoInicio').value = '07:00';
        document.getElementById('turnoFim').value = '13:00';
        document.getElementById('turnoCor').value = 'blue';
        document.getElementById('turnoEstado').value = 'activo';
        document.getElementById('turnoModalTitle').innerHTML = '<i class="fa-solid fa-rotate"></i> Novo Turno';
        this._mostrar();
    },

    editar(id, dados) {
        this.editandoId = id;
        document.getElementById('turnoNome').value    = dados.nome || '';
        document.getElementById('turnoInicio').value  = (dados.hora_inicio || '07:00:00').substring(0,5);
        document.getElementById('turnoFim').value     = (dados.hora_fim    || '13:00:00').substring(0,5);
        document.getElementById('turnoCor').value     = dados.cor   || 'blue';
        document.getElementById('turnoEstado').value  = dados.estado || 'activo';
        document.getElementById('turnoModalTitle').innerHTML = '<i class="fa-solid fa-pen"></i> Editar Turno';
        this._mostrar();
    },

    _mostrar() {
        document.getElementById('turnoModal').style.display = '';
        document.getElementById('turnoModalBackdrop').style.display = '';
        document.getElementById('turnoNome').focus();
    },

    fechar() {
        document.getElementById('turnoModal').style.display = 'none';
        document.getElementById('turnoModalBackdrop').style.display = 'none';
    },

    async guardar() {
        const nome   = document.getElementById('turnoNome').value.trim();
        const inicio = document.getElementById('turnoInicio').value;
        const fim    = document.getElementById('turnoFim').value;
        if (!nome)  { AdminApp.toast('O nome do turno é obrigatório.', 'error'); return; }
        if (!inicio || !fim) { AdminApp.toast('Defina as horas de entrada e saída.', 'error'); return; }

        const payload = {
            nome,
            hora_inicio: inicio + ':00',
            hora_fim:    fim    + ':00',
            cor:    document.getElementById('turnoCor').value,
            estado: document.getElementById('turnoEstado').value,
        };

        const id     = this.editandoId;
        const url    = id ? `${window.SYS.apiUrl}/turnos/index.php?id=${id}` : `${window.SYS.apiUrl}/turnos/index.php`;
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
        if (!confirm(`Desactivar o turno "${nome}"?`)) return;
        const { ok, data } = await api(`${window.SYS.apiUrl}/turnos/index.php?id=${id}`, { method: 'DELETE' });
        if (ok && data.success) {
            AdminApp.toast('Turno desactivado.', 'success');
            setTimeout(() => location.reload(), 800);
        } else {
            AdminApp.toast(data.message || 'Erro.', 'error');
        }
    },
};
</script>
