<?php
/**
 * admin/pages/funcionarios.php — Gestão Completa de Funcionários
 * CRUD: listar, cadastrar, editar, desactivar, ver detalhes
 */

$search     = trim($_GET['search']  ?? '');
$filtDept   = (int) ($_GET['dept']  ?? 0);
$filtEstado = trim($_GET['estado']  ?? 'activo');
$pagAtual   = max(1, (int) ($_GET['pag'] ?? 1));
$perPage    = 15;
$offset     = ($pagAtual - 1) * $perPage;

$funcionarios  = [];
$totalReg      = 0;
$departamentos = [];
$turnos        = [];

try {
    $pdo = db();
    $departamentos = $pdo->query(
        "SELECT id, nome FROM departamentos WHERE estado='activo' ORDER BY nome"
    )->fetchAll();
    $turnos = $pdo->query(
        "SELECT id, nome FROM turnos WHERE estado='activo' ORDER BY nome"
    )->fetchAll();

    // ── Construir WHERE dinâmico ──────────────────────────────
    $where  = ['1=1'];
    $params = [];

    if ($search !== '') {
        $where[]      = '(f.nome LIKE :s OR f.bi LIKE :s OR f.email LIKE :s OR f.cargo LIKE :s OR f.telefone LIKE :s)';
        $params[':s'] = '%' . $search . '%';
    }
    if ($filtDept > 0) {
        $where[]          = 'f.departamento_id = :dept';
        $params[':dept']  = $filtDept;
    }
    if (in_array($filtEstado, ['activo','inactivo','licenca','ferias'], true)) {
        $where[]           = 'f.estado = :estado';
        $params[':estado'] = $filtEstado;
    }

    $sql = implode(' AND ', $where);

    // Contar total para paginação
    $cnt = $pdo->prepare("SELECT COUNT(*) FROM funcionarios f WHERE {$sql}");
    $cnt->execute($params);
    $totalReg = (int) $cnt->fetchColumn();

    // Buscar registos paginados
    $params[':limit']  = $perPage;
    $params[':offset'] = $offset;
    $stmt = $pdo->prepare("
        SELECT f.id, f.nome, f.cargo, f.departamento, f.email,
               f.telefone, f.turno, f.estado, f.data_admissao,
               f.bi, f.foto, f.criado_em,
               d.nome AS dept_nome
        FROM funcionarios f
        LEFT JOIN departamentos d ON f.departamento_id = d.id
        WHERE {$sql}
        ORDER BY f.nome ASC
        LIMIT :limit OFFSET :offset
    ");
    $stmt->execute($params);
    $funcionarios = $stmt->fetchAll();

} catch (PDOException $e) {
    if (APP_DEBUG) error_log('Funcionários: ' . $e->getMessage());
}

$totalPags = max(1, (int) ceil($totalReg / $perPage));

// ── Helpers de exibição ──────────────────────────────────────
function estadoBadge(string $estado): string {
    return match ($estado) {
        'activo'   => '<span class="badge badge-green">Activo</span>',
        'inactivo' => '<span class="badge badge-red">Inactivo</span>',
        'licenca'  => '<span class="badge badge-amber">Licença</span>',
        'ferias'   => '<span class="badge badge-blue">Férias</span>',
        default    => '<span class="badge">—</span>',
    };
}
?>

<div class="page-section">

    <!-- Cabeçalho -->
    <div class="card">
        <div class="card-hd">
            <div class="card-title">
                <i class="fa-solid fa-id-card"></i> Gestão de Funcionários
                <span class="badge badge-gray" style="margin-left:8px;"><?= $totalReg ?></span>
            </div>
            <button class="btn-primary" onclick="FuncModule.abrirForm()">
                <i class="fa-solid fa-user-plus"></i> Novo Funcionário
            </button>
        </div>

        <!-- Filtros de pesquisa -->
        <form method="GET" class="filters-bar">
            <input type="hidden" name="page" value="funcionarios">
            <div class="filter-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search"
                       value="<?= e($search) ?>"
                       placeholder="Pesquisar por nome, BI, email, cargo...">
            </div>
            <select name="dept" class="filter-select">
                <option value="0">Todos os departamentos</option>
                <?php foreach ($departamentos as $d): ?>
                <option value="<?= $d['id'] ?>" <?= $filtDept == $d['id'] ? 'selected' : '' ?>>
                    <?= e($d['nome']) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <select name="estado" class="filter-select">
                <option value="">Todos os estados</option>
                <option value="activo"   <?= $filtEstado === 'activo'   ? 'selected' : '' ?>>Activos</option>
                <option value="inactivo" <?= $filtEstado === 'inactivo' ? 'selected' : '' ?>>Inactivos</option>
                <option value="licenca"  <?= $filtEstado === 'licenca'  ? 'selected' : '' ?>>Licença</option>
                <option value="ferias"   <?= $filtEstado === 'ferias'   ? 'selected' : '' ?>>Férias</option>
            </select>
            <button type="submit" class="btn-secondary">
                <i class="fa-solid fa-filter"></i> Filtrar
            </button>
            <?php if ($search || $filtDept || ($filtEstado && $filtEstado !== 'activo')): ?>
            <a href="?page=funcionarios" class="btn-ghost">
                <i class="fa-solid fa-xmark"></i> Limpar
            </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Tabela de funcionários -->
    <?php if (empty($funcionarios)): ?>
    <div class="empty-state card">
        <i class="fa-solid fa-users-slash"></i>
        <h3>Nenhum funcionário encontrado</h3>
        <p><?= $search ? 'Tente uma pesquisa diferente.' : 'Clique em "Novo Funcionário" para cadastrar o primeiro.' ?></p>
        <?php if (!$search): ?>
        <button class="btn-primary" onclick="FuncModule.abrirForm()">
            <i class="fa-solid fa-user-plus"></i> Cadastrar Funcionário
        </button>
        <?php endif; ?>
    </div>
    <?php else: ?>

    <div class="card">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Funcionário</th>
                        <th>Cargo / Departamento</th>
                        <th>Contactos</th>
                        <th>Turno</th>
                        <th>Admissão</th>
                        <th>Estado</th>
                        <th class="th-actions">Acções</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($funcionarios as $f):
                        $fotoSrc = $f['foto'] ? UPLOAD_URL . e($f['foto']) : null;
                        $ini     = strtoupper(substr($f['nome'], 0, 1));
                    ?>
                    <tr data-id="<?= $f['id'] ?>">
                        <td>
                            <div class="func-cell">
                                <div class="func-av"
                                     <?= $fotoSrc ? "style=\"background-image:url('{$fotoSrc}');background-size:cover;\"" : '' ?>>
                                    <?= $fotoSrc ? '' : e($ini) ?>
                                </div>
                                <div>
                                    <div class="func-nome"><?= e($f['nome']) ?></div>
                                    <div class="func-bi">BI: <?= e($f['bi'] ?: '—') ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div><?= e($f['cargo'] ?: '—') ?></div>
                            <div class="text-muted small"><?= e($f['dept_nome'] ?: $f['departamento'] ?: '—') ?></div>
                        </td>
                        <td>
                            <div class="small"><?= e($f['email'] ?: '—') ?></div>
                            <div class="small text-muted"><?= e($f['telefone'] ?: '—') ?></div>
                        </td>
                        <td><span class="badge badge-gray"><?= e($f['turno'] ?: '—') ?></span></td>
                        <td class="small"><?= $f['data_admissao'] ? date('d/m/Y', strtotime($f['data_admissao'])) : '—' ?></td>
                        <td><?= estadoBadge($f['estado']) ?></td>
                        <td>
                            <div class="row-actions">
                                <button class="icon-btn-sm ico-blue" title="Ver detalhes"
                                        onclick="FuncModule.ver(<?= $f['id'] ?>)">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                                <button class="icon-btn-sm ico-amber" title="Editar"
                                        onclick="FuncModule.editar(<?= $f['id'] ?>)">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <button class="icon-btn-sm ico-red" title="Desactivar"
                                        onclick="FuncModule.desactivar(<?= $f['id'] ?>, '<?= e($f['nome']) ?>')">
                                    <i class="fa-solid fa-user-slash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Paginação -->
        <?php if ($totalPags > 1): ?>
        <div class="pagination">
            <div class="pag-info">
                Mostrando <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalReg) ?> de <?= $totalReg ?>
            </div>
            <div class="pag-btns">
                <?php if ($pagAtual > 1): ?>
                <a href="?page=funcionarios&pag=<?= $pagAtual - 1 ?>&search=<?= urlencode($search) ?>&dept=<?= $filtDept ?>&estado=<?= $filtEstado ?>"
                   class="pag-btn">
                    <i class="fa-solid fa-chevron-left"></i>
                </a>
                <?php endif; ?>
                <?php for ($p = max(1, $pagAtual - 2); $p <= min($totalPags, $pagAtual + 2); $p++): ?>
                <a href="?page=funcionarios&pag=<?= $p ?>&search=<?= urlencode($search) ?>&dept=<?= $filtDept ?>&estado=<?= $filtEstado ?>"
                   class="pag-btn <?= $p === $pagAtual ? 'active' : '' ?>">
                    <?= $p ?>
                </a>
                <?php endfor; ?>
                <?php if ($pagAtual < $totalPags): ?>
                <a href="?page=funcionarios&pag=<?= $pagAtual + 1 ?>&search=<?= urlencode($search) ?>&dept=<?= $filtDept ?>&estado=<?= $filtEstado ?>"
                   class="pag-btn">
                    <i class="fa-solid fa-chevron-right"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <?php endif; ?>

</div><!-- /page-section -->

<!-- ════════════ FORMULÁRIO DE CADASTRO / EDIÇÃO ════════════ -->
<div class="drawer-overlay" id="funcDrawerOverlay"></div>
<div class="drawer" id="funcDrawer">
    <div class="drawer-hd">
        <div class="drawer-title" id="funcDrawerTitle">
            <i class="fa-solid fa-user-plus"></i> Novo Funcionário
        </div>
        <button class="drawer-close" onclick="FuncModule.fecharForm()">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <form id="funcForm" novalidate>
        <input type="hidden" id="funcId" name="id" value="">

        <div class="drawer-body">

            <!-- Secção: Dados Pessoais -->
            <div class="form-section">
                <div class="form-section-title">
                    <i class="fa-solid fa-user"></i> Dados Pessoais
                </div>
                <div class="form-grid">
                    <div class="field field-full">
                        <label>Nome Completo <span class="req">*</span></label>
                        <input type="text" name="nome" id="fNome" required placeholder="Nome completo do funcionário">
                    </div>
                    <div class="field">
                        <label>E-mail</label>
                        <input type="email" name="email" id="fEmail" placeholder="email@escola.ao">
                    </div>
                    <div class="field">
                        <label>Telefone</label>
                        <input type="text" name="telefone" id="fTelefone" placeholder="+244 9XX XXX XXX">
                    </div>
                    <div class="field">
                        <label>Bilhete de Identidade (BI)</label>
                        <input type="text" name="bi" id="fBi" placeholder="000000000LA000">
                    </div>
                </div>
            </div>

            <!-- Secção: Vínculo Laboral -->
            <div class="form-section">
                <div class="form-section-title">
                    <i class="fa-solid fa-briefcase"></i> Vínculo Laboral
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label>Departamento</label>
                        <select name="departamento_id" id="fDept">
                            <option value="">Seleccionar departamento</option>
                            <?php foreach ($departamentos as $d): ?>
                            <option value="<?= $d['id'] ?>"><?= e($d['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label>Cargo / Função</label>
                        <input type="text" name="cargo" id="fCargo" placeholder="Ex: Professor, Coordenador">
                    </div>
                    <div class="field">
                        <label>Turno</label>
                        <select name="turno_id" id="fTurno">
                            <option value="">Seleccionar turno</option>
                            <?php foreach ($turnos as $t): ?>
                            <option value="<?= $t['id'] ?>"><?= e($t['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label>Data de Admissão</label>
                        <input type="date" name="data_admissao" id="fAdmissao"
                               max="<?= date('Y-m-d') ?>">
                    </div>
                </div>
            </div>

            <!-- Secção: Acesso ao Sistema -->
            <div class="form-section">
                <div class="form-section-title">
                    <i class="fa-solid fa-key"></i> Acesso ao Dashboard
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label>Senha <span class="req" id="senhaReqLabel">*</span></label>
                        <div class="pass-wrap">
                            <input type="password" name="senha" id="fSenha" placeholder="Mínimo 6 caracteres">
                            <button type="button" class="pass-toggle" onclick="togglePassField(this)">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                        <div class="field-hint" id="senhaHint">
                            Na edição, deixe em branco para manter a senha actual.
                        </div>
                    </div>
                    <div class="field">
                        <label>Estado</label>
                        <select name="estado" id="fEstado">
                            <option value="activo">Activo</option>
                            <option value="inactivo">Inactivo</option>
                            <option value="licenca">Licença</option>
                            <option value="ferias">Férias</option>
                        </select>
                    </div>
                    <div class="field">
                        <label>Tipo de Utilizador</label>
                        <select name="tipo_usuario" id="fTipo">
                            <option value="funcionario">Funcionário</option>
                            <option value="supervisor">Supervisor</option>
                            <option value="gestor">Gestor</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Secção: Foto -->
            <div class="form-section">
                <div class="form-section-title">
                    <i class="fa-solid fa-camera"></i> Fotografia (opcional)
                </div>
                <div class="foto-upload-area" id="fotoArea" onclick="document.getElementById('fFoto').click()">
                    <div class="foto-preview" id="fotoPreview">
                        <i class="fa-solid fa-camera"></i>
                    </div>
                    <div>
                        <div class="foto-upload-label">Clique para seleccionar foto</div>
                        <div class="foto-upload-hint">JPG, PNG ou WEBP — máx. 2MB</div>
                    </div>
                </div>
                <input type="file" id="fFoto" name="foto" accept="image/*" style="display:none">
                <input type="hidden" id="fFotoExistente" name="foto_existente" value="">
            </div>

        </div><!-- /drawer-body -->

        <div class="drawer-foot">
            <button type="button" class="btn-secondary" onclick="FuncModule.fecharForm()">
                Cancelar
            </button>
            <button type="submit" class="btn-primary" id="funcSubmitBtn">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Guardar Funcionário</span>
            </button>
        </div>

    </form>
</div><!-- /drawer -->

<!-- Drawer de detalhes (view) -->
<div class="drawer drawer-right" id="funcViewDrawer">
    <div class="drawer-hd">
        <div class="drawer-title"><i class="fa-solid fa-eye"></i> Detalhes do Funcionário</div>
        <button class="drawer-close" onclick="FuncModule.fecharView()">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <div class="drawer-body" id="funcViewBody">
        <div class="loading-spinner"><i class="fa-solid fa-spinner fa-spin"></i></div>
    </div>
</div>

<script>
// Módulo de gestão de funcionários
// A lógica completa está em assets/js/pages/funcionarios.js
// Este bloco apenas inicializa com os dados PHP necessários
window.FUNC_DATA = {
    departamentos: <?= json_encode(array_column($departamentos, 'nome', 'id'), JSON_UNESCAPED_UNICODE) ?>,
    turnos: <?= json_encode(array_column($turnos, 'nome', 'id'), JSON_UNESCAPED_UNICODE) ?>
};

function togglePassField(btn) {
    const inp = btn.closest('.pass-wrap').querySelector('input');
    const ico = btn.querySelector('i');
    if (inp.type === 'password') {
        inp.type = 'text';
        ico.className = 'fa-regular fa-eye-slash';
    } else {
        inp.type = 'password';
        ico.className = 'fa-regular fa-eye';
    }
}

// Preview da foto seleccionada
document.getElementById('fFoto').addEventListener('change', function() {
    const file = this.files[0];
    if (!file) return;
    if (file.size > 2 * 1024 * 1024) {
        AdminApp.toast('Foto demasiado grande. Máximo 2MB.', 'error');
        this.value = '';
        return;
    }
    const reader = new FileReader();
    reader.onload = e => {
        const prev = document.getElementById('fotoPreview');
        prev.innerHTML = '';
        prev.style.backgroundImage = `url(${e.target.result})`;
        prev.style.backgroundSize  = 'cover';
        prev.style.backgroundPosition = 'center';
    };
    reader.readAsDataURL(file);
});
</script>
