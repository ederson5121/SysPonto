<?php
/**
 * admin/includes/sidebar.php — Barra lateral do painel admin
 * Badges dinâmicos buscados da base de dados.
 */
$currentPage = $currentPage ?? 'dashboard';

// Badges com contagens reais
$badges = ['funcionarios' => 0, 'faltas' => 0];
try {
    $pdo = db();
    $badges['funcionarios'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM funcionarios WHERE estado='activo'"
    )->fetchColumn();
    $badges['faltas'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM faltas WHERE estado='pendente'"
    )->fetchColumn();
} catch (Exception) { /* silencioso */ }

/**
 * Gera item de navegação com classe "active" automática.
 */
function navItem(string $page, string $icon, string $label, ?array $badge = null): string
{
    global $currentPage;
    $active    = ($page === $currentPage) ? ' active' : '';
    $badgeHtml = '';
    if ($badge && ($badge['count'] ?? 0) > 0) {
        $cls       = $badge['class'] ?? '';
        $count     = (int) $badge['count'];
        $badgeHtml = "<span class=\"nav-badge {$cls}\">{$count}</span>";
    }
    return <<<HTML
    <a class="nav-item{$active}" href="?page={$page}" data-page="{$page}">
        <span class="nav-icon"><i class="{$icon}"></i></span>
        <span class="nav-label">{$label}</span>
        {$badgeHtml}
    </a>
    HTML;
}
?>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="sidebar" id="sidebar">

    <!-- Logo / Marca -->
    <div class="sidebar-logo">
        <div class="sidebar-logo-icon">
            <i class="fa-solid fa-fingerprint"></i>
        </div>
        <div class="sidebar-logo-text">
            <strong>SysPonto</strong>
            <span>A Luz do Mundo</span>
        </div>
    </div>

    <!-- Navegação -->
    <nav class="sidebar-nav">

        <div class="nav-group">
            <div class="nav-group-label">Principal</div>
            <?= navItem('dashboard',    'fa-solid fa-gauge-high',        'Dashboard') ?>
            <?= navItem('funcionarios', 'fa-solid fa-id-card',           'Funcionários',
                ['count' => $badges['funcionarios'], 'class' => 'badge-green']) ?>
            <?= navItem('presencas',    'fa-solid fa-clock-rotate-left', 'Presenças') ?>
            <?= navItem('actividades',  'fa-solid fa-bolt',              'Actividades') ?>
            <?= navItem('relatorios',   'fa-solid fa-chart-column',      'Relatórios') ?>
        </div>

        <div class="nav-group">
            <div class="nav-group-label">Gestão RH</div>
            <?= navItem('departamentos', 'fa-solid fa-sitemap',         'Departamentos') ?>
            <?= navItem('cargos',        'fa-solid fa-briefcase',       'Cargos') ?>
            <?= navItem('faltas',        'fa-solid fa-calendar-xmark',  'Faltas',
                ['count' => $badges['faltas'], 'class' => 'badge-red']) ?>
            <?= navItem('turnos',        'fa-solid fa-rotate',          'Turnos') ?>
        </div>

        <div class="nav-group">
            <div class="nav-group-label">Sistema</div>
            <?= navItem('configuracoes', 'fa-solid fa-gear',            'Configurações') ?>
            <?= navItem('logs',          'fa-solid fa-terminal',        'Logs') ?>
            <?= navItem('permissoes',    'fa-solid fa-shield-halved',   'Permissões') ?>
        </div>

    </nav>

    <!-- Rodapé do sidebar: utilizador autenticado -->
    <div class="sidebar-foot">
        <div class="sidebar-user">
            <div class="sidebar-user-av">
                <?= e(currentUserField('iniciais', 'AD')) ?>
            </div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name"><?= e(currentUserField('nome', 'Administrador')) ?></div>
                <div class="sidebar-user-role"><?= e(currentUserField('cargo', 'Admin')) ?></div>
            </div>
            <a href="<?= APP_URL ?>/auth/logout.php"
               class="sidebar-logout"
               title="Terminar sessão"
               onclick="return confirm('Deseja terminar a sessão?')">
                <i class="fa-solid fa-right-from-bracket"></i>
            </a>
        </div>
    </div>

</aside>
