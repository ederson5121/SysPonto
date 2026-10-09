<?php
/**
 * admin/includes/topbar.php — Barra de topo do painel admin
 */
$pageLabels = [
    'dashboard'    => 'Dashboard',
    'funcionarios' => 'Gestão de Funcionários',
    'presencas'    => 'Controlo de Presenças',
    'actividades'  => 'Actividades em Tempo Real',
    'relatorios'   => 'Relatórios RH',
    'departamentos'=> 'Departamentos',
    'cargos'       => 'Cargos e Funções',
    'faltas'       => 'Gestão de Faltas',
    'turnos'       => 'Gestão de Turnos',
    'configuracoes'=> 'Configurações do Sistema',
    'logs'         => 'Logs do Sistema',
    'permissoes'   => 'Gestão de Permissões',
];
$currentLabel = $pageLabels[$currentPage ?? 'dashboard'] ?? ucfirst($currentPage ?? '');
?>
<header class="topbar">

    <!-- Botão hamburger (mobile) -->
    <button class="hamburger" id="hamburgerBtn" aria-label="Abrir menu">
        <i class="fa-solid fa-bars"></i>
    </button>

    <!-- Título da página corrente -->
    <div class="topbar-title-wrap">
        <div class="topbar-title"><?= e($currentLabel) ?></div>
        <div class="topbar-sub">
            <?= (new DateTime())->format('l, d \d\e F \d\e Y') ?>
        </div>
    </div>

    <!-- Direita: pesquisa + acções -->
    <div class="topbar-right">

        <!-- Pesquisa global -->
        <div class="topbar-search" id="searchWrap">
            <i class="fa-solid fa-magnifying-glass search-icon"></i>
            <input type="text"
                   id="globalSearch"
                   placeholder="Pesquisar funcionário, BI, email..."
                   autocomplete="off"
                   aria-label="Pesquisa global">
            <div class="search-dropdown" id="searchDropdown"></div>
        </div>

        <!-- Link para o dashboard do funcionário -->
        <a href="<?= FUNC_URL ?>/" class="topbar-btn" title="Abrir dashboard do funcionário" target="_blank">
            <i class="fa-solid fa-person-walking"></i>
        </a>

        <!-- ══ SINO DE NOTIFICAÇÕES (novo) ══ -->
        <div class="notif-wrap" id="notifWrap">
            <button class="topbar-btn notif-btn" id="notifBtn" title="Notificações">
                <i class="fa-solid fa-bell"></i>
                <span class="notif-badge" id="notifBadge" style="display:none">0</span>
            </button>
            <!-- Dropdown de notificações -->
            <div class="notif-dropdown" id="notifDropdown">
                <div class="notif-hd">
                    <span class="notif-hd-title"><i class="fa-solid fa-bell"></i> Notificações</span>
                    <button class="notif-marcar-todas" id="notifMarcarTodas" title="Marcar todas como lidas">
                        <i class="fa-solid fa-check-double"></i>
                    </button>
                </div>
                <div class="notif-list" id="notifList">
                    <div class="notif-loading"><i class="fa-solid fa-spinner fa-spin"></i></div>
                </div>
                <div class="notif-footer">
                    <span id="notifFooterTxt">A carregar...</span>
                </div>
            </div>
        </div>
        <!-- ══ FIM NOTIFICAÇÕES ══ -->

        <!-- Toggle de tema dark/light -->
        <button class="topbar-btn theme-toggle" id="themeToggle" title="Alternar tema">
            <i class="fa-solid fa-moon" id="themeIcon"></i>
        </button>

        <!-- Logout do admin -->
        <a href="<?= APP_URL ?>/auth/logout.php"
           class="topbar-btn topbar-logout"
           title="Terminar sessão"
           onclick="return confirm('Deseja terminar a sessão?')">
            <i class="fa-solid fa-right-from-bracket"></i>
        </a>

    </div>
</header>
