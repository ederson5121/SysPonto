<?php
/**
 * funcionario/index.php — Dashboard Principal do Funcionário
 * SysPonto v3 — Dados reais da mesma BD do painel admin.
 */
define('SYSPONTO_CONTEXT', 'func');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/session.php';

requireFuncAuth();

$func   = currentFuncionario();
$funcId = (int) $func['id'];
$hoje   = date('Y-m-d');
$mes    = date('Y-m');

$kpis    = ['presencas' => 0, 'faltas' => 0, 'horas' => 0.0, 'taxa' => 0];
$perfil  = [];
$hojeReg = null;
$historico = [];

try {
    $pdo = db();

    // Dados frescos do funcionário (pode ter sido editado pelo admin)
    $s = $pdo->prepare("
        SELECT f.*,
               d.nome AS dept_nome, c.nome AS cargo_nome,
               t.nome AS turno_nome, t.hora_inicio, t.hora_fim
        FROM funcionarios f
        LEFT JOIN departamentos d ON f.departamento_id = d.id
        LEFT JOIN cargos        c ON f.cargo_id        = c.id
        LEFT JOIN turnos        t ON f.turno_id        = t.id
        WHERE f.id = :id LIMIT 1
    ");
    $s->execute([':id' => $funcId]);
    $perfil = $s->fetch() ?: [];

    // Sincronizar sessão
    if ($perfil) {
        $_SESSION['funcionario']['nome']        = $perfil['nome'];
        $_SESSION['funcionario']['email']       = $perfil['email'];
        $_SESSION['funcionario']['cargo']       = $perfil['cargo_nome'] ?? $perfil['cargo'] ?? 'Funcionário';
        $_SESSION['funcionario']['departamento']= $perfil['dept_nome']  ?? $perfil['departamento'] ?? '';
        $_SESSION['funcionario']['foto']        = $perfil['foto'];
        $func = currentFuncionario();
    }

    // KPIs: presenças este mês
    $s = $pdo->prepare("SELECT COUNT(*) FROM presencas WHERE funcionario_id=:fid AND estado IN('presente','atrasado','saiu_cedo') AND DATE_FORMAT(data,'%Y-%m')=:m");
    $s->execute([':fid' => $funcId, ':m' => $mes]);
    $kpis['presencas'] = (int) $s->fetchColumn();

    // KPIs: faltas este mês
    $s = $pdo->prepare("SELECT COUNT(*) FROM presencas WHERE funcionario_id=:fid AND estado='ausente' AND DATE_FORMAT(data,'%Y-%m')=:m");
    $s->execute([':fid' => $funcId, ':m' => $mes]);
    $kpis['faltas'] = (int) $s->fetchColumn();

    // KPIs: horas trabalhadas
    $s = $pdo->prepare("
        SELECT ROUND(COALESCE(SUM(
            CASE WHEN hora_entrada IS NOT NULL AND hora_saida IS NOT NULL
                 THEN TIME_TO_SEC(TIMEDIFF(hora_saida,hora_entrada))/3600
                 ELSE 0 END
        ),0),1) FROM presencas
        WHERE funcionario_id=:fid AND DATE_FORMAT(data,'%Y-%m')=:m
    ");
    $s->execute([':fid' => $funcId, ':m' => $mes]);
    $kpis['horas'] = (float) $s->fetchColumn();

    // Taxa de presença
    $total = $kpis['presencas'] + $kpis['faltas'];
    $kpis['taxa'] = $total > 0 ? round($kpis['presencas'] / $total * 100) : 0;

    // Registo de hoje
    $s = $pdo->prepare("SELECT hora_entrada,hora_saida,estado,observacoes FROM presencas WHERE funcionario_id=:fid AND data=:d LIMIT 1");
    $s->execute([':fid' => $funcId, ':d' => $hoje]);
    $hojeReg = $s->fetch() ?: null;

    // Histórico dos últimos 30 dias
    $s = $pdo->prepare("
        SELECT data, hora_entrada, hora_saida, estado, observacoes,
               CASE WHEN hora_entrada IS NOT NULL AND hora_saida IS NOT NULL
                    THEN ROUND(TIME_TO_SEC(TIMEDIFF(hora_saida,hora_entrada))/3600,1)
                    ELSE NULL END AS horas
        FROM presencas
        WHERE funcionario_id=:fid
        ORDER BY data DESC LIMIT 30
    ");
    $s->execute([':fid' => $funcId]);
    $historico = $s->fetchAll();

} catch (PDOException $e) {
    if (APP_DEBUG) error_log('Func Dashboard: ' . $e->getMessage());
}

$hojeEstado   = $hojeReg['estado']      ?? null;
$hojeEntrada  = $hojeReg['hora_entrada'] ?? null;
$hojeSaida    = $hojeReg['hora_saida']   ?? null;
$fotoUrl      = $func['foto'] ? UPLOAD_URL . htmlspecialchars($func['foto'], ENT_QUOTES) : null;
$iniciais     = funcIniciais();

function badgeEstadoFunc(string $est): string {
    return match ($est) {
        'presente'  => '<span class="f-badge f-green">Presente</span>',
        'ausente'   => '<span class="f-badge f-red">Ausente</span>',
        'atrasado'  => '<span class="f-badge f-amber">Atrasado</span>',
        'saiu_cedo' => '<span class="f-badge f-blue">Saiu cedo</span>',
        default     => '<span class="f-badge">—</span>',
    };
}
?>
<!DOCTYPE html>
<html lang="pt" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Dashboard — <?= APP_NAME ?></title>
    <!-- Tema: aplicar antes do render para evitar flash de tema errado -->
    <script>(function(){var t=localStorage.getItem('sysponto_func_theme')||'dark';document.documentElement.setAttribute('data-theme',t);})();</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/icons/css/funcionario.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/icons/css/addons.css">
    <meta name="csrf-token" content="<?= csrfToken() ?>">
    <script>
    window.FUNC_APP = {
        url:     '<?= APP_URL ?>',
        funcUrl: '<?= FUNC_URL ?>',
        apiUrl:  '<?= APP_URL ?>/api',
        csrf:    '<?= csrfToken() ?>',
        funcId:  <?= $funcId ?>,
        hoje:    '<?= $hoje ?>',
    };
    </script>
</head>
<body>

<!-- ══ SIDEBAR FUNCIONÁRIO ══ -->
<aside class="f-sidebar" id="fSidebar">
    <div class="f-sidebar-logo">
        <div class="f-sidebar-icon"><i class="fa-solid fa-fingerprint"></i></div>
        <div class="f-sidebar-brand">
            <strong>SysPonto</strong>
            <span>Área Pessoal</span>
        </div>
    </div>

    <!-- Avatar do funcionário -->
    <div class="f-user-card">
        <div class="f-user-av" <?= $fotoUrl ? "style=\"background-image:url('{$fotoUrl}');background-size:cover;\"" : '' ?>>
            <?= $fotoUrl ? '' : e($iniciais) ?>
        </div>
        <div class="f-user-info">
            <div class="f-user-nome"><?= e($func['nome']) ?></div>
            <div class="f-user-cargo"><?= e($func['cargo'] ?? 'Funcionário') ?></div>
        </div>
    </div>

    <nav class="f-nav">
        <a class="f-nav-item active" href="#" data-section="dashboard">
            <i class="fa-solid fa-gauge-high"></i> Dashboard
        </a>
        <a class="f-nav-item" href="#" data-section="presencas">
            <i class="fa-solid fa-clock-rotate-left"></i> Presenças
        </a>
        <a class="f-nav-item" href="#" data-section="faltas">
            <i class="fa-solid fa-calendar-xmark"></i> Faltas
        </a>
        <a class="f-nav-item" href="#" data-section="perfil">
            <i class="fa-solid fa-user-circle"></i> Meu Perfil
        </a>
        <!-- Secção Sobre (nova) -->
        <a class="f-nav-item" href="#" data-section="sobre">
            <i class="fa-solid fa-info-circle"></i> Sobre
        </a>
    </nav>

    <div class="f-sidebar-foot">
        <button class="f-theme-btn" id="fThemeToggle" title="Alternar tema">
            <i class="fa-solid fa-moon" id="fThemeIcon"></i>
            <span>Tema</span>
        </button>
        <a href="<?= FUNC_URL ?>/auth/logout.php" class="f-logout-btn"
           onclick="return confirm('Deseja terminar a sessão?')">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Sair</span>
        </a>
    </div>
</aside>

<!-- Overlay mobile -->
<div class="f-overlay" id="fOverlay"></div>

<!-- ══ CONTEÚDO PRINCIPAL ══ -->
<div class="f-main" id="fMain">

    <!-- Topbar -->
    <header class="f-topbar">
        <button class="f-hamburger" id="fHamburger">
            <i class="fa-solid fa-bars"></i>
        </button>
        <div class="f-topbar-title" id="fPageTitle">Dashboard</div>
        <div class="f-topbar-right">
            <div class="f-topbar-date">
                <?= (new DateTime())->format('d/m/Y') ?>
            </div>
            <button class="topbar-btn theme-toggle" id="fThemeToggleTop" title="Alternar tema claro/escuro"
                    style="display:flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:8px;border:1px solid var(--border);color:var(--text2);transition:all .18s ease;background:transparent;"
                    onclick="document.getElementById('fThemeToggle').click()">
                <i class="fa-solid fa-moon" id="fThemeIconTop"></i>
            </button>
        </div>
    </header>

    <!-- ══ SECÇÃO: DASHBOARD ══ -->
    <section class="f-section active" id="sec-dashboard">
        <div class="f-section-hd">
            <h2>Olá, <?= e(explode(' ', $func['nome'])[0]) ?>! 👋</h2>
            <p><?= (new DateTime())->format('l, d \d\e F \d\e Y') ?></p>
        </div>

        <!-- Status de hoje + Botões de Ponto -->
        <div class="f-today-card <?= $hojeEstado === 'presente' ? 'today-present' : ($hojeEstado === 'ausente' ? 'today-absent' : ($hojeEstado === 'atrasado' ? 'today-late' : 'today-none')) ?>" id="todayCard">
            <div class="f-today-left">
                <div class="f-today-label">Hoje — <?= date('d/m/Y') ?></div>
                <div class="f-today-status" id="todayStatus">
                    <?php if ($hojeEstado): ?>
                        <?= badgeEstadoFunc($hojeEstado) ?>
                    <?php else: ?>
                        <span class="f-badge f-gray">Sem registo</span>
                    <?php endif; ?>
                </div>
                <div class="f-today-times" id="todayTimes" <?= !$hojeEntrada ? 'style="display:none"' : '' ?>>
                    <span><i class="fa-solid fa-sign-in-alt"></i> <span id="spanEntrada"><?= $hojeEntrada ? substr($hojeEntrada, 0, 5) : '' ?></span></span>
                    <span id="spanSaidaWrap" <?= !$hojeSaida ? 'style="display:none"' : '' ?>>
                        <i class="fa-solid fa-sign-out-alt"></i> <span id="spanSaida"><?= $hojeSaida ? substr($hojeSaida, 0, 5) : '' ?></span>
                    </span>
                </div>

                <!-- Botões de Registo de Ponto -->
                <div class="f-ponto-btns" id="pontoBtns">
                    <?php if (!$hojeEntrada): ?>
                    <button class="f-btn-ponto f-btn-entrada" id="btnEntrada" onclick="PontoApp.registar('entrada')">
                        <i class="fa-solid fa-right-to-bracket"></i> Registar Entrada
                    </button>
                    <?php elseif (!$hojeSaida): ?>
                    <button class="f-btn-ponto f-btn-saida" id="btnSaida" onclick="PontoApp.registar('saida')">
                        <i class="fa-solid fa-right-from-bracket"></i> Registar Saída
                    </button>
                    <?php else: ?>
                    <span class="f-ponto-done"><i class="fa-solid fa-circle-check"></i> Dia completo registado</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="f-today-ico" id="todayIco">
                <?php if ($hojeEstado === 'presente'): ?>
                    <i class="fa-solid fa-user-check"></i>
                <?php elseif ($hojeEstado === 'ausente'): ?>
                    <i class="fa-solid fa-user-xmark"></i>
                <?php elseif ($hojeEstado === 'atrasado'): ?>
                    <i class="fa-solid fa-clock"></i>
                <?php else: ?>
                    <i class="fa-solid fa-user-clock"></i>
                <?php endif; ?>
            </div>
        </div>

        <!-- KPI Cards -->
        <div class="f-kpi-grid">
            <div class="f-kpi-card">
                <div class="f-kpi-ico f-ico-green"><i class="fa-solid fa-user-check"></i></div>
                <div class="f-kpi-num green"><?= $kpis['presencas'] ?></div>
                <div class="f-kpi-lbl">Presenças este mês</div>
            </div>
            <div class="f-kpi-card">
                <div class="f-kpi-ico f-ico-red"><i class="fa-solid fa-user-xmark"></i></div>
                <div class="f-kpi-num red"><?= $kpis['faltas'] ?></div>
                <div class="f-kpi-lbl">Faltas este mês</div>
            </div>
            <div class="f-kpi-card">
                <div class="f-kpi-ico f-ico-blue"><i class="fa-solid fa-clock"></i></div>
                <div class="f-kpi-num"><?= $kpis['horas'] ?>h</div>
                <div class="f-kpi-lbl">Horas trabalhadas</div>
            </div>
            <div class="f-kpi-card">
                <div class="f-kpi-ico f-ico-purple"><i class="fa-solid fa-chart-pie"></i></div>
                <div class="f-kpi-num"><?= $kpis['taxa'] ?>%</div>
                <div class="f-kpi-lbl">Taxa de presença</div>
            </div>
        </div>

        <!-- Histórico recente (mini) -->
        <div class="f-card">
            <div class="f-card-hd">
                <div class="f-card-title"><i class="fa-solid fa-history"></i> Últimos 7 dias</div>
                <button class="f-link" onclick="FuncApp.irPara('presencas')">Ver tudo</button>
            </div>
            <div class="f-hist-mini">
                <?php
                $ultimos7 = array_slice($historico, 0, 7);
                if (empty($ultimos7)):
                ?>
                <div class="f-empty"><i class="fa-solid fa-calendar"></i><p>Sem registos recentes.</p></div>
                <?php else: foreach ($ultimos7 as $h): ?>
                <div class="f-hist-item">
                    <div class="f-hist-data"><?= date('D d/m', strtotime($h['data'])) ?></div>
                    <div><?= badgeEstadoFunc($h['estado']) ?></div>
                    <div class="f-hist-horas mono">
                        <?php if ($h['hora_entrada']): ?>
                        <?= substr($h['hora_entrada'],0,5) ?>
                        <?= $h['hora_saida'] ? '→ ' . substr($h['hora_saida'],0,5) : '' ?>
                        <?php else: ?>—<?php endif; ?>
                    </div>
                    <div class="f-hist-h mono text-muted">
                        <?= $h['horas'] !== null ? $h['horas'].'h' : '' ?>
                    </div>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </section>

    <!-- ══ SECÇÃO: PRESENÇAS ══ -->
    <section class="f-section" id="sec-presencas">
        <div class="f-section-hd">
            <h2>As Minhas Presenças</h2>
            <p>Histórico completo de presenças e ausências</p>
        </div>

        <div class="f-card">
            <div class="f-card-hd">
                <div class="f-card-title"><i class="fa-solid fa-clock-rotate-left"></i> Histórico do Mês</div>
                <span class="f-badge f-gray"><?= date('F Y') ?></span>
            </div>
            <div class="f-table-wrap">
                <table class="f-table">
                    <thead>
                        <tr><th>Data</th><th>Entrada</th><th>Saída</th><th>Horas</th><th>Estado</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($historico)): ?>
                        <tr><td colspan="5" class="f-empty-td"><i class="fa-solid fa-calendar"></i> Sem registos.</td></tr>
                        <?php else: foreach ($historico as $h): ?>
                        <tr>
                            <td class="mono"><?= date('d/m/Y', strtotime($h['data'])) ?></td>
                            <td class="mono"><?= $h['hora_entrada'] ? substr($h['hora_entrada'],0,5) : '—' ?></td>
                            <td class="mono"><?= $h['hora_saida']   ? substr($h['hora_saida'],  0,5) : '—' ?></td>
                            <td class="mono"><?= $h['horas'] !== null ? $h['horas'].'h' : '—' ?></td>
                            <td><?= badgeEstadoFunc($h['estado']) ?></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- ══ SECÇÃO: FALTAS ══ -->
    <section class="f-section" id="sec-faltas">
        <div class="f-section-hd">
            <h2>As Minhas Faltas</h2>
            <p>Registo de ausências e justificações</p>
        </div>

        <!-- Formulário de pedido de justificação -->
        <div class="f-card" id="faltaFormCard">
            <div class="f-card-hd">
                <div class="f-card-title"><i class="fa-solid fa-file-pen"></i> Pedir Justificação de Falta</div>
                <button class="f-link" id="btnToggleFaltaForm" onclick="PontoApp.toggleFaltaForm()">
                    <i class="fa-solid fa-plus"></i> Novo pedido
                </button>
            </div>
            <div id="faltaFormBody" style="display:none; padding:16px 20px; border-top:1px solid var(--border);">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                    <div>
                        <label class="f-label">Data da falta</label>
                        <input type="date" id="faltaData" class="f-input" max="<?= date('Y-m-d') ?>">
                    </div>
                    <div>
                        <label class="f-label">Tipo</label>
                        <select id="faltaTipo" class="f-input">
                            <option value="justificada">Justificada</option>
                            <option value="baixa_medica">Baixa Médica</option>
                            <option value="ferias">Férias</option>
                            <option value="licenca">Licença</option>
                        </select>
                    </div>
                </div>
                <div style="margin-bottom:12px;">
                    <label class="f-label">Motivo <span class="text-muted">(obrigatório)</span></label>
                    <textarea id="faltaMotivo" class="f-input" rows="3" placeholder="Descreva o motivo da falta..."></textarea>
                </div>
                <div style="display:flex;gap:10px;">
                    <button class="f-btn-ponto f-btn-entrada" onclick="PontoApp.submeterFalta()" style="font-size:13px;">
                        <i class="fa-solid fa-paper-plane"></i> Submeter pedido
                    </button>
                    <button class="f-btn-ghost" onclick="PontoApp.toggleFaltaForm(false)" style="font-size:13px;">Cancelar</button>
                </div>
            </div>
        </div>

        <!-- Lista de faltas -->
        <div class="f-card" id="faltasContent">
            <div class="f-loading"><i class="fa-solid fa-spinner fa-spin"></i></div>
        </div>
    </section>

    <!-- ══ SECÇÃO: PERFIL ══ -->
    <section class="f-section" id="sec-perfil">
        <div class="f-section-hd">
            <h2>O Meu Perfil</h2>
            <p>Dados pessoais e laborais</p>
        </div>

        <div class="f-card f-perfil-card">
            <div class="f-perfil-av-wrap">
                <div class="f-perfil-av" <?= $fotoUrl ? "style=\"background-image:url('{$fotoUrl}');background-size:cover;\"" : '' ?>>
                    <?= $fotoUrl ? '' : e($iniciais) ?>
                </div>
                <div class="f-perfil-nome-wrap">
                    <div class="f-perfil-nome"><?= e($func['nome']) ?></div>
                    <div class="f-perfil-cargo"><?= e($func['cargo'] ?? '—') ?></div>
                    <span class="f-badge f-green">Activo</span>
                </div>
            </div>

            <div class="f-perfil-grid">
                <div class="f-perfil-item">
                    <div class="f-perfil-label"><i class="fa-regular fa-envelope"></i> E-mail</div>
                    <div class="f-perfil-val"><?= e($perfil['email'] ?? '—') ?></div>
                </div>
                <div class="f-perfil-item">
                    <div class="f-perfil-label"><i class="fa-solid fa-phone"></i> Telefone</div>
                    <div class="f-perfil-val"><?= e($perfil['telefone'] ?? '—') ?></div>
                </div>
                <div class="f-perfil-item">
                    <div class="f-perfil-label"><i class="fa-solid fa-id-card"></i> BI</div>
                    <div class="f-perfil-val"><?= e($perfil['bi'] ?? '—') ?></div>
                </div>
                <div class="f-perfil-item">
                    <div class="f-perfil-label"><i class="fa-solid fa-sitemap"></i> Departamento</div>
                    <div class="f-perfil-val"><?= e($perfil['dept_nome'] ?? $perfil['departamento'] ?? '—') ?></div>
                </div>
                <div class="f-perfil-item">
                    <div class="f-perfil-label"><i class="fa-solid fa-rotate"></i> Turno</div>
                    <div class="f-perfil-val"><?= e($perfil['turno_nome'] ?? $perfil['turno'] ?? '—') ?>
                        <?php if ($perfil['hora_inicio'] ?? null): ?>
                        <span class="text-muted small"><?= substr($perfil['hora_inicio'],0,5) ?>–<?= substr($perfil['hora_fim'],0,5) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="f-perfil-item">
                    <div class="f-perfil-label"><i class="fa-solid fa-calendar-plus"></i> Admissão</div>
                    <div class="f-perfil-val">
                        <?= $perfil['data_admissao'] ? date('d/m/Y', strtotime($perfil['data_admissao'])) : '—' ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ══ SECÇÃO: SOBRE (nova) ══ -->
    <section class="f-section" id="sec-sobre">
        <div class="f-section-hd">
            <h2>Sobre o SysPonto</h2>
            <p>Equipa de desenvolvimento — Grupo 7</p>
        </div>

        <div class="f-card">
            <div class="f-card-hd">
                <div class="f-card-title">
                    <i class="fa-solid fa-people-group"></i>
                    Grupo 7 — Equipa de Desenvolvimento do SysPonto
                </div>
            </div>
            <div style="padding: 20px;">
                <div class="sobre-grid">

                    <!-- Líder -->
                    <div class="sobre-membro lider">
                        <div class="sobre-av">MS</div>
                        <div class="sobre-nome">Malanda Serafim</div>
                        <div class="sobre-role role-lider">
                            <i class="fa-solid fa-crown" style="font-size:9px;margin-right:3px;"></i>
                            Líder do Grupo 7
                        </div>
                        <div class="sobre-desc">
                            Responsável pela organização do projecto, JavaScript e Backend.
                        </div>
                    </div>

                    <!-- Coordenador -->
                    <div class="sobre-membro">
                        <div class="sobre-av" style="background:rgba(167,139,250,.12);color:#a78bfa;border-color:#a78bfa;">MN</div>
                        <div class="sobre-nome">Marcelino Neto</div>
                        <div class="sobre-role role-coord">
                            <i class="fa-solid fa-sitemap" style="font-size:9px;margin-right:3px;"></i>
                            Coordenador do Grupo
                        </div>
                        <div class="sobre-desc">
                            Responsável pelo UI/UX e experiência do utilizador.
                        </div>
                    </div>

                    <!-- Frontend 1 -->
                    <div class="sobre-membro">
                        <div class="sobre-av" style="background:rgba(52,212,123,.12);color:#34d47b;border-color:#34d47b;">YM</div>
                        <div class="sobre-nome">Yamba Marta</div>
                        <div class="sobre-role role-frontend">
                            <i class="fa-solid fa-code" style="font-size:9px;margin-right:3px;"></i>
                            Desenvolvedora Frontend 1
                        </div>
                        <div class="sobre-desc">
                            Responsável pelo desenvolvimento de interfaces e componentes visuais.
                        </div>
                    </div>

                    <!-- Frontend 2 -->
                    <div class="sobre-membro">
                        <div class="sobre-av" style="background:rgba(242,90,90,.12);color:#f25a5a;border-color:#f25a5a;">MM</div>
                        <div class="sobre-nome">Maravilhosa Manganzi</div>
                        <div class="sobre-role role-frontend">
                            <i class="fa-solid fa-code" style="font-size:9px;margin-right:3px;"></i>
                            Desenvolvedora Frontend 2
                        </div>
                        <div class="sobre-desc">
                            Responsável pelo desenvolvimento de componentes e responsividade mobile.
                        </div>
                    </div>

                </div><!-- /sobre-grid -->

                <!-- Bloco de info do projecto -->
                <div class="sobre-projeto">
                    <div class="sobre-projeto-ico">
                        <i class="fa-solid fa-fingerprint"></i>
                    </div>
                    <div class="sobre-projeto-info">
                        <h4>SysPonto v3.0 — Sistema de Gestão de Presenças</h4>
                        <p>
                            Desenvolvido para o <strong>Complexo Escolar A Luz do Mundo</strong>.
                            Sistema completo de controlo de presenças, gestão de funcionários
                            e relatórios de RH. Stack: PHP 8+, MySQL, JavaScript ES2022.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

</div><!-- /f-main -->

<!-- funcionario.js já se auto-inicializa no seu próprio DOMContentLoaded
     (chama FuncApp.init() e PontoApp.init()), por isso NÃO repetir aqui —
     isso duplicava os listeners (botão de tema, hambúrguer mobile, etc.). -->
<script src="<?= APP_URL ?>/assets/js/funcionario.js"></script>
</body>
</html>
