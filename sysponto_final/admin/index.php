<?php
/**
 * ╔══════════════════════════════════════════════════════════════╗
 *  admin/index.php — Front Controller do Painel Administrativo
 *  SysPonto v3 — Complexo Escolar A Luz do Mundo
 * ╚══════════════════════════════════════════════════════════════╝
 *
 *  Routing: ?page=dashboard | funcionarios | presencas | ...
 */
define('SYSPONTO_CONTEXT', 'admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/session.php';

// Autenticação obrigatória para todas as páginas do admin
requireAuth();

// ── Routing ──────────────────────────────────────────────────────
$allowedPages = [
    'dashboard', 'funcionarios', 'presencas', 'actividades',
    'relatorios', 'departamentos', 'cargos', 'faltas', 'turnos',
    'configuracoes', 'logs', 'permissoes',
];

$requestedPage = strtolower(trim($_GET['page'] ?? 'dashboard', '/'));
$currentPage   = in_array($requestedPage, $allowedPages, true) ? $requestedPage : 'dashboard';

// ── Permissões por página ─────────────────────────────────────────
$pagePermissions = [
    'logs'         => 'logs.view',
    'permissoes'   => 'permissoes.manage',
];
if (isset($pagePermissions[$currentPage])) {
    requirePermission($pagePermissions[$currentPage]);
}

// ── Títulos das páginas ───────────────────────────────────────────
$pageTitles = [
    'dashboard'    => 'Dashboard',
    'funcionarios' => 'Funcionários',
    'presencas'    => 'Presenças',
    'actividades'  => 'Actividades',
    'relatorios'   => 'Relatórios RH',
    'departamentos'=> 'Departamentos',
    'cargos'       => 'Cargos e Funções',
    'faltas'       => 'Gestão de Faltas',
    'turnos'       => 'Gestão de Turnos',
    'configuracoes'=> 'Configurações',
    'logs'         => 'Logs do Sistema',
    'permissoes'   => 'Permissões',
];
$pageTitle = $pageTitles[$currentPage] ?? 'SysPonto Admin';

?>
<!DOCTYPE html>
<html lang="pt" data-theme="dark">
<head>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="main-wrap" id="mainWrap">

    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="main-content" id="mainContent">
        <?php

        // Carregar a página solicitada
        $pagePath = __DIR__ . '/pages/' . $currentPage . '.php';
        if (file_exists($pagePath)) {
            require $pagePath;
        } else {
            // Páginas em construção
            ?>
            <div class="coming-soon-wrap">
                <div class="coming-soon-ico"><i class="fa-solid fa-wrench"></i></div>
                <h2>Em Construção</h2>
                <p>A página <strong><?= e($pageTitle) ?></strong> está a ser desenvolvida.</p>
                <a href="<?= ADMIN_URL ?>/?page=dashboard" class="btn-primary" style="margin-top:16px;display:inline-flex;gap:8px;align-items:center;">
                    <i class="fa-solid fa-gauge-high"></i> Voltar ao Dashboard
                </a>
            </div>
            <?php
        }
        ?>
    </main>

</div>

<?php require_once __DIR__ . '/includes/modal.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
