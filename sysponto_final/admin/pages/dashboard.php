<?php
/**
 * admin/pages/dashboard.php — Painel Principal (ERP Style)
 * Dados 100% reais vindos da base de dados MySQL.
 * UI reestruturada: layout de tabelas corporativas (ERP).
 */

$hoje   = date('Y-m-d');
$mes    = date('Y-m');
$kpis   = ['funcionarios' => 0, 'presentes' => 0, 'ausentes' => 0, 'atrasados' => 0,
           'departamentos' => 0, 'novos_mes' => 0, 'faltas_pendentes' => 0];
$actividadesRecentes = [];
$ultFuncionarios     = [];
$presencasPorDept    = [];

try {
    $pdo = db();

    // ── KPIs ──────────────────────────────────────────────────────
    $kpis['funcionarios'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM funcionarios WHERE estado='activo'"
    )->fetchColumn();

    $s = $pdo->prepare("SELECT COUNT(*) FROM presencas WHERE data=:d AND estado='presente'");
    $s->execute([':d' => $hoje]);
    $kpis['presentes'] = (int) $s->fetchColumn();

    $s = $pdo->prepare("SELECT COUNT(*) FROM presencas WHERE data=:d AND estado='atrasado'");
    $s->execute([':d' => $hoje]);
    $kpis['atrasados'] = (int) $s->fetchColumn();

    $kpis['ausentes'] = max(0, $kpis['funcionarios'] - $kpis['presentes'] - $kpis['atrasados']);

    $kpis['departamentos'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM departamentos WHERE estado='activo'"
    )->fetchColumn();

    $kpis['novos_mes'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM funcionarios
         WHERE YEAR(criado_em)=YEAR(NOW()) AND MONTH(criado_em)=MONTH(NOW())"
    )->fetchColumn();

    $kpis['faltas_pendentes'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM faltas WHERE estado='pendente'"
    )->fetchColumn();

    // ── Actividade recente ──────────────────────────────────────
    $actividadesRecentes = $pdo->query("
        SELECT l.accao, l.descricao, l.tipo_actor, l.criado_em,
               COALESCE(u.nome, f.nome, 'Sistema') AS actor_nome
        FROM logs_sistema l
        LEFT JOIN utilizadores u ON l.utilizador_id = u.id AND l.tipo_actor = 'admin'
        LEFT JOIN funcionarios  f ON l.funcionario_id = f.id AND l.tipo_actor = 'funcionario'
        ORDER BY l.criado_em DESC
        LIMIT 8
    ")->fetchAll();

    // ── Últimos funcionários cadastrados ─────────────────────────
    $ultFuncionarios = $pdo->query("
        SELECT id, nome, cargo, departamento, foto, criado_em
        FROM funcionarios
        ORDER BY criado_em DESC
        LIMIT 10
    ")->fetchAll();

    // ── Presenças por departamento hoje ──────────────────────────
    $presencasPorDept = $pdo->query("
        SELECT d.nome,
               COUNT(f.id)          AS total,
               SUM(CASE WHEN p.estado='presente' THEN 1 ELSE 0 END) AS presentes,
               SUM(CASE WHEN p.estado='ausente'  THEN 1 ELSE 0 END) AS ausentes
        FROM departamentos d
        LEFT JOIN funcionarios f ON f.departamento_id = d.id AND f.estado='activo'
        LEFT JOIN presencas    p ON p.funcionario_id  = f.id AND p.data = CURDATE()
        WHERE d.estado='activo'
        GROUP BY d.id, d.nome
        ORDER BY total DESC
        LIMIT 6
    ")->fetchAll();

} catch (PDOException $e) {
    if (APP_DEBUG) error_log('Dashboard: ' . $e->getMessage());
}

// ── Helpers ─────────────────────────────────────────────────────
function kpiPct(int $val, int $total): int {
    return $total > 0 ? min(100, (int) round($val / $total * 100)) : 0;
}
function actIcon(string $accao): array {
    return match ($accao) {
        'login'          => ['fa-right-to-bracket', 'ico-blue'],
        'logout'         => ['fa-right-from-bracket','ico-gray'],
        'criar_func'     => ['fa-user-plus',         'ico-blue'],
        'editar_func'    => ['fa-pen-to-square',     'ico-amber'],
        'presenca'       => ['fa-fingerprint',       'ico-green'],
        'falta'          => ['fa-calendar-xmark',    'ico-red'],
        'criar_dept'     => ['fa-sitemap',           'ico-blue'],
        default          => ['fa-bolt',              'ico-amber'],
    };
}
function actLabel(string $accao): string {
    return match ($accao) {
        'login'          => 'Login',
        'logout'         => 'Logout',
        'criar_func'     => 'Criar Funcionário',
        'editar_func'    => 'Editar Funcionário',
        'presenca'       => 'Registo de Presença',
        'falta'          => 'Registo de Falta',
        'criar_dept'     => 'Criar Departamento',
        default          => ucfirst(str_replace('_', ' ', $accao)),
    };
}
function tempoRelativo(string $dt): string {
    $diff = time() - strtotime($dt);
    if ($diff < 60)    return 'há '    . $diff . 's';
    if ($diff < 3600)  return 'há '    . floor($diff/60) . 'min';
    if ($diff < 86400) return 'há '    . floor($diff/3600) . 'h';
    return date('d/m/Y H:i', strtotime($dt));
}

$taxaPresenca = kpiPct($kpis['presentes'], $kpis['funcionarios']);
?>

<!-- ══════════════════════════════════════════════════════════════
     ERP DASHBOARD — Estilos isolados
     ══════════════════════════════════════════════════════════════ -->
<style>
/* ─── Wrapper principal ──────────────────────────────────────── */
.erp-wrap {
  max-width: 1400px;
}

/* ─── Barra de sumário (substitui KPI cards) ─────────────────── */
.erp-summary {
  display: flex;
  border: 1px solid var(--border);
  border-radius: var(--r-md);
  background: var(--bg2);
  margin-bottom: 20px;
  overflow: hidden;
}
.erp-summary-cell {
  flex: 1;
  padding: 14px 20px;
  border-right: 1px solid var(--border);
  min-width: 110px;
}
.erp-summary-cell:last-child { border-right: none; }
.erp-sc-label {
  font-size: 10px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: .07em;
  color: var(--text3);
  margin-bottom: 5px;
  white-space: nowrap;
}
.erp-sc-val {
  font-size: 26px;
  font-weight: 700;
  line-height: 1;
  color: var(--text1);
}
.erp-sc-sub {
  font-size: 11px;
  color: var(--text3);
  margin-top: 3px;
}
.erp-sc-val.c-blue  { color: #2563eb; }
.erp-sc-val.c-green { color: #16a34a; }
.erp-sc-val.c-red   { color: #dc2626; }
.erp-sc-val.c-amber { color: #d97706; }

/* ─── Barra de acções rápidas ─────────────────────────────────── */
.erp-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 20px;
  flex-wrap: wrap;
  padding: 10px 14px;
  background: var(--bg2);
  border: 1px solid var(--border);
  border-radius: var(--r-md);
}
.erp-actions-label {
  font-size: 10px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .07em;
  color: var(--text3);
  margin-right: 4px;
  flex-shrink: 0;
}
.erp-act-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 7px 13px;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 600;
  border: 1px solid var(--border);
  background: var(--bg3);
  color: var(--text2);
  cursor: pointer;
  transition: background .15s, color .15s, border-color .15s;
  white-space: nowrap;
}
.erp-act-btn:hover {
  background: var(--bg4);
  color: var(--text1);
  border-color: var(--border2);
}
.erp-act-btn.primary {
  background: #2563eb;
  color: #fff;
  border-color: #2563eb;
}
.erp-act-btn.primary:hover { background: #1d4ed8; border-color: #1d4ed8; }
.erp-act-btn i { font-size: 11px; }

/* ─── Secção (substitui .card) ───────────────────────────────── */
.erp-section {
  background: var(--bg2);
  border: 1px solid var(--border);
  border-radius: var(--r-md);
  margin-bottom: 20px;
  overflow: hidden;
}
.erp-section-hd {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 11px 16px;
  background: var(--bg3);
  border-bottom: 2px solid var(--border);
  gap: 12px;
}
.erp-section-title {
  font-size: 12px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .06em;
  display: flex;
  align-items: center;
  gap: 8px;
  color: var(--text1);
}
.erp-section-title i {
  color: #2563eb;
  font-size: 12px;
}
.erp-section-meta {
  font-size: 11px;
  color: var(--text3);
  flex-shrink: 0;
}
.erp-section-link {
  font-size: 11px;
  font-weight: 600;
  color: #2563eb;
  display: flex;
  align-items: center;
  gap: 4px;
  white-space: nowrap;
}
.erp-section-link:hover { text-decoration: underline; }

/* ─── Tabela ERP ──────────────────────────────────────────────── */
.erp-table-wrap { overflow-x: auto; }
.erp-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}
.erp-table thead tr {
  background: var(--bg3);
}
.erp-table th {
  padding: 9px 14px;
  text-align: left;
  font-size: 10px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .07em;
  color: var(--text3);
  border-bottom: 1px solid var(--border);
  white-space: nowrap;
}
.erp-table th.center,
.erp-table td.center { text-align: center; }
.erp-table th.right,
.erp-table td.right  { text-align: right; }

.erp-table td {
  padding: 11px 14px;
  border-bottom: 1px solid var(--border);
  vertical-align: middle;
  color: var(--text1);
}
.erp-table tbody tr:last-child td { border-bottom: none; }
.erp-table tbody tr:hover { background: var(--bg3); }

/* ─── Célula com avatar ───────────────────────────────────────── */
.erp-av {
  display: flex;
  align-items: center;
  gap: 9px;
}
.erp-av-circle {
  width: 30px; height: 30px;
  border-radius: 50%;
  background: rgba(37,99,235,.12);
  color: #2563eb;
  display: flex; align-items: center; justify-content: center;
  font-size: 11px; font-weight: 700;
  flex-shrink: 0;
  text-transform: uppercase;
}
.erp-av-name  { font-size: 13px; font-weight: 600; line-height: 1.3; }
.erp-av-sub   { font-size: 11px; color: var(--text3); line-height: 1.3; }

/* ─── Badges de estado ────────────────────────────────────────── */
.erp-badge {
  display: inline-block;
  padding: 2px 8px;
  border-radius: 3px;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: .03em;
  text-transform: uppercase;
  white-space: nowrap;
}
.erp-badge-green  { background: rgba(22,163,74,.12);   color: #16a34a; }
.erp-badge-red    { background: rgba(220,38,38,.12);   color: #dc2626; }
.erp-badge-amber  { background: rgba(217,119,6,.12);   color: #d97706; }
.erp-badge-blue   { background: rgba(37,99,235,.12);   color: #2563eb; }
.erp-badge-gray   { background: rgba(107,114,128,.10); color: var(--text3); }

/* ─── Progress bar neutral ────────────────────────────────────── */
.erp-progress-wrap {
  display: flex;
  align-items: center;
  gap: 8px;
}
.erp-progress {
  height: 5px;
  background: var(--bg4);
  border-radius: 3px;
  overflow: hidden;
  min-width: 70px;
  flex: 1;
}
.erp-progress-fill {
  height: 100%;
  border-radius: 3px;
  background: #2563eb;
  transition: width .4s ease;
}
.erp-progress-fill.high  { background: #16a34a; }
.erp-progress-fill.low   { background: #dc2626; }
.erp-progress-pct {
  font-size: 11px;
  font-weight: 600;
  color: var(--text2);
  white-space: nowrap;
  min-width: 34px;
  text-align: right;
}

/* ─── Ícone de acção em tabela ───────────────────────────────── */
.erp-act-ico {
  width: 26px; height: 26px;
  border-radius: 4px;
  display: inline-flex; align-items: center; justify-content: center;
  font-size: 11px;
  flex-shrink: 0;
}
.erp-act-ico.ico-blue   { background: rgba(37,99,235,.12);  color: #2563eb; }
.erp-act-ico.ico-green  { background: rgba(22,163,74,.12);  color: #16a34a; }
.erp-act-ico.ico-red    { background: rgba(220,38,38,.12);  color: #dc2626; }
.erp-act-ico.ico-amber  { background: rgba(217,119,6,.12);  color: #d97706; }
.erp-act-ico.ico-gray   { background: rgba(107,114,128,.10); color: var(--text3); }
.erp-act-ico.ico-purple { background: rgba(124,58,237,.12); color: #7c3aed; }

/* ─── Linha vazia ─────────────────────────────────────────────── */
.erp-empty-row td {
  text-align: center;
  padding: 32px 16px;
  color: var(--text3);
  font-size: 13px;
}
.erp-empty-ico {
  font-size: 24px;
  margin-bottom: 8px;
  color: var(--border2);
}

/* ─── Nota de alerta pendente ─────────────────────────────────── */
.erp-alert-strip {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 16px;
  background: rgba(217,119,6,.08);
  border-bottom: 1px solid rgba(217,119,6,.2);
  font-size: 12px;
  color: #d97706;
  font-weight: 600;
}

/* ─── Responsivo ──────────────────────────────────────────────── */
@media (max-width: 700px) {
  .erp-summary { flex-wrap: wrap; }
  .erp-summary-cell {
    flex: 0 0 50%;
    border-right: none;
    border-bottom: 1px solid var(--border);
  }
  .erp-summary-cell:nth-child(odd) { border-right: 1px solid var(--border); }
  .erp-summary-cell:last-child, 
  .erp-summary-cell:nth-last-child(2):nth-child(odd) { border-bottom: none; }
  .erp-sc-val { font-size: 22px; }
}
@media (max-width: 500px) {
  .erp-summary-cell { flex: 0 0 100%; border-right: none; }
}
</style>

<div class="erp-wrap">

<!-- ══ BARRA DE SUMÁRIO (substitui KPI cards) ══ -->
<div class="erp-summary">

    <div class="erp-summary-cell">
        <div class="erp-sc-label">Funcionários Activos</div>
        <div class="erp-sc-val c-blue"><?= $kpis['funcionarios'] ?></div>
        <div class="erp-sc-sub">
            <?php if ($kpis['novos_mes'] > 0): ?>
                +<?= $kpis['novos_mes'] ?> este mês
            <?php else: ?>
                Nenhum novo este mês
            <?php endif; ?>
        </div>
    </div>

    <div class="erp-summary-cell">
        <div class="erp-sc-label">Presentes Hoje</div>
        <div class="erp-sc-val c-green"><?= $kpis['presentes'] ?></div>
        <div class="erp-sc-sub">Taxa de presença: <?= $taxaPresenca ?>%</div>
    </div>

    <div class="erp-summary-cell">
        <div class="erp-sc-label">Ausentes Hoje</div>
        <div class="erp-sc-val c-red"><?= $kpis['ausentes'] ?></div>
        <div class="erp-sc-sub"><?= kpiPct($kpis['ausentes'], $kpis['funcionarios']) ?>% do total</div>
    </div>

    <div class="erp-summary-cell">
        <div class="erp-sc-label">Atrasados</div>
        <div class="erp-sc-val c-amber"><?= $kpis['atrasados'] ?></div>
        <div class="erp-sc-sub">Registados hoje</div>
    </div>

    <div class="erp-summary-cell">
        <div class="erp-sc-label">Departamentos</div>
        <div class="erp-sc-val"><?= $kpis['departamentos'] ?></div>
        <div class="erp-sc-sub">Em actividade</div>
    </div>

    <div class="erp-summary-cell">
        <div class="erp-sc-label">Faltas Pendentes</div>
        <div class="erp-sc-val <?= $kpis['faltas_pendentes'] > 0 ? 'c-amber' : '' ?>"><?= $kpis['faltas_pendentes'] ?></div>
        <div class="erp-sc-sub">Aguardam aprovação</div>
    </div>

</div><!-- /erp-summary -->


<!-- ══ ACÇÕES RÁPIDAS ══ -->
<div class="erp-actions">
    <span class="erp-actions-label"><i class="fa-solid fa-bolt"></i> Acções:</span>
    <button class="erp-act-btn primary" onclick="AdminApp.nav('funcionarios'); AdminApp.abrirFormFunc()">
        <i class="fa-solid fa-user-plus"></i> Novo Funcionário
    </button>
    <button class="erp-act-btn" onclick="AdminApp.nav('presencas')">
        <i class="fa-solid fa-fingerprint"></i> Registar Presença
    </button>
    <button class="erp-act-btn" onclick="AdminApp.marcarAusentes()">
        <i class="fa-solid fa-wand-magic-sparkles"></i> Auto-Ausentes
    </button>
    <button class="erp-act-btn" onclick="AdminApp.nav('relatorios')">
        <i class="fa-solid fa-file-export"></i> Relatórios
    </button>
    <button class="erp-act-btn" onclick="AdminApp.nav('faltas')">
        <i class="fa-solid fa-calendar-xmark"></i> Gestão de Faltas
    </button>
</div>


<!-- ══ TABELA 1: ÚLTIMOS FUNCIONÁRIOS CADASTRADOS ══ -->
<div class="erp-section">
    <div class="erp-section-hd">
        <div class="erp-section-title">
            <i class="fa-solid fa-id-card"></i>
            Últimos Funcionários Cadastrados
        </div>
        <div style="display:flex;align-items:center;gap:16px;">
            <span class="erp-section-meta"><?= date('d/m/Y') ?></span>
            <a href="?page=funcionarios" class="erp-section-link">
                Ver todos <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>
    </div>

    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nome</th>
                    <th>Cargo</th>
                    <th>Departamento</th>
                    <th>Data de Cadastro</th>
                    <th class="center">Estado</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($ultFuncionarios)): ?>
                <tr class="erp-empty-row">
                    <td colspan="6">
                        <div class="erp-empty-ico"><i class="fa-solid fa-users"></i></div>
                        Nenhum funcionário cadastrado ainda.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($ultFuncionarios as $i => $f):
                    $ini = mb_strtoupper(mb_substr($f['nome'], 0, 1, 'UTF-8'), 'UTF-8');
                    $fotoUrl = $f['foto'] ? UPLOAD_URL . e($f['foto']) : null;
                ?>
                <tr>
                    <td class="text-muted" style="font-size:11px;"><?= $i + 1 ?></td>
                    <td>
                        <div class="erp-av">
                            <div class="erp-av-circle"
                                <?= $fotoUrl ? "style=\"background-image:url('" . $fotoUrl . "');background-size:cover;color:transparent;\"" : '' ?>>
                                <?= $fotoUrl ? '' : e($ini) ?>
                            </div>
                            <div>
                                <div class="erp-av-name"><?= e($f['nome']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?= $f['cargo'] ? e($f['cargo']) : '<span class="text-muted">—</span>' ?></td>
                    <td><?= $f['departamento'] ? e($f['departamento']) : '<span class="text-muted">—</span>' ?></td>
                    <td style="font-size:12px;">
                        <?= date('d/m/Y', strtotime($f['criado_em'])) ?>
                        <span class="text-muted" style="font-size:11px;">
                            <?= date('H:i', strtotime($f['criado_em'])) ?>
                        </span>
                    </td>
                    <td class="center">
                        <span class="erp-badge erp-badge-green">Activo</span>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div><!-- /erp-section funcionários -->


<!-- ══ TABELA 2: PRESENÇAS POR DEPARTAMENTO ══ -->
<div class="erp-section">
    <div class="erp-section-hd">
        <div class="erp-section-title">
            <i class="fa-solid fa-sitemap"></i>
            Presenças por Departamento
        </div>
        <div style="display:flex;align-items:center;gap:16px;">
            <span class="erp-section-meta">Hoje, <?= date('d/m/Y') ?></span>
            <a href="?page=presencas" class="erp-section-link">
                Ver presenças <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>
    </div>

    <?php if ($kpis['faltas_pendentes'] > 0): ?>
    <div class="erp-alert-strip">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <?= $kpis['faltas_pendentes'] ?> falta(s) pendente(s) de aprovação.
        <a href="?page=faltas" style="color:#d97706;text-decoration:underline;margin-left:4px;">Gerir agora</a>
    </div>
    <?php endif; ?>

    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Departamento</th>
                    <th class="center">Total Funcionários</th>
                    <th class="center">Presentes</th>
                    <th class="center">Ausentes</th>
                    <th>Taxa de Presença</th>
                    <th class="center">Estado</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($presencasPorDept)): ?>
                <tr class="erp-empty-row">
                    <td colspan="6">
                        <div class="erp-empty-ico"><i class="fa-solid fa-chart-bar"></i></div>
                        Sem dados de presença registados hoje.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($presencasPorDept as $dept):
                    $total    = (int) $dept['total'];
                    $pres     = (int) $dept['presentes'];
                    $aus      = (int) $dept['ausentes'];
                    $pct      = $total > 0 ? round($pres / $total * 100) : 0;
                    $fillClass = $pct >= 75 ? 'high' : ($pct < 40 ? 'low' : '');
                    $badgeClass = $pct >= 75 ? 'erp-badge-green' : ($pct < 40 ? 'erp-badge-red' : 'erp-badge-amber');
                    $badgeLabel = $pct >= 75 ? 'Normal' : ($pct < 40 ? 'Crítico' : 'Atenção');
                ?>
                <tr>
                    <td>
                        <span style="font-weight:600;"><?= e($dept['nome']) ?></span>
                    </td>
                    <td class="center">
                        <span style="font-weight:600;"><?= $total ?></span>
                    </td>
                    <td class="center">
                        <span style="color:#16a34a;font-weight:600;"><?= $pres ?></span>
                    </td>
                    <td class="center">
                        <span style="color:<?= $aus > 0 ? '#dc2626' : 'var(--text3)' ?>;font-weight:600;"><?= $aus ?></span>
                    </td>
                    <td style="min-width:160px;">
                        <div class="erp-progress-wrap">
                            <div class="erp-progress">
                                <div class="erp-progress-fill <?= $fillClass ?>" style="width:<?= $pct ?>%"></div>
                            </div>
                            <span class="erp-progress-pct"><?= $pct ?>%</span>
                        </div>
                    </td>
                    <td class="center">
                        <span class="erp-badge <?= $badgeClass ?>"><?= $badgeLabel ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div><!-- /erp-section presenças por dept -->


<!-- ══ TABELA 3: ACTIVIDADE RECENTE ══ -->
<div class="erp-section">
    <div class="erp-section-hd">
        <div class="erp-section-title">
            <i class="fa-solid fa-clock-rotate-left"></i>
            Actividade Recente do Sistema
        </div>
        <a href="?page=logs" class="erp-section-link">
            Ver todos os logs <i class="fa-solid fa-arrow-right"></i>
        </a>
    </div>

    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead>
                <tr>
                    <th style="width:36px;"></th>
                    <th>Acção</th>
                    <th>Utilizador</th>
                    <th>Tipo</th>
                    <th>Descrição</th>
                    <th class="right">Data / Hora</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($actividadesRecentes)): ?>
                <tr class="erp-empty-row">
                    <td colspan="6">
                        <div class="erp-empty-ico"><i class="fa-solid fa-terminal"></i></div>
                        Sem actividade registada ainda.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($actividadesRecentes as $act):
                    [$icon, $cls] = actIcon($act['accao']);
                    $tipoLabel = $act['tipo_actor'] === 'admin' ? 'Administrador' : 'Funcionário';
                    $tipoBadge = $act['tipo_actor'] === 'admin' ? 'erp-badge-blue' : 'erp-badge-gray';
                ?>
                <tr>
                    <td>
                        <span class="erp-act-ico <?= $cls ?>">
                            <i class="fa-solid <?= $icon ?>"></i>
                        </span>
                    </td>
                    <td>
                        <span style="font-weight:600;font-size:12px;"><?= actLabel($act['accao']) ?></span>
                    </td>
                    <td>
                        <span style="font-size:13px;"><?= e($act['actor_nome']) ?></span>
                    </td>
                    <td>
                        <span class="erp-badge <?= $tipoBadge ?>"><?= $tipoLabel ?></span>
                    </td>
                    <td style="color:var(--text2);font-size:12px;max-width:320px;">
                        <?= e($act['descricao'] ?: '—') ?>
                    </td>
                    <td class="right" style="white-space:nowrap;font-size:11px;color:var(--text3);">
                        <?= tempoRelativo($act['criado_em']) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div><!-- /erp-section actividade -->

</div><!-- /erp-wrap -->
