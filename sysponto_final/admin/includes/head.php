<?php
/**
 * admin/includes/head.php — <head> Universal do Painel Admin
 * Importa fontes, CSS, meta tags e variáveis JS globais.
 */
$pageTitle = $pageTitle ?? 'Dashboard';
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#0f1117">
<title><?= e($pageTitle) ?> — <?= APP_NAME ?></title>

<!-- Favicon -->
<link rel="shortcut icon" href="<?= APP_URL ?>/assets/images/logo.png" type="image/x-icon">

<!-- Google Fonts: Outfit (UI) + JetBrains Mono (código) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

<!-- Font Awesome 6 -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
      integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A=="
      crossorigin="anonymous" referrerpolicy="no-referrer">

<!-- CSS Principal do Admin -->
<link rel="stylesheet" href="<?= APP_URL ?>/assets/icons/css/admin.css">
<!-- Patch ERP (componentes extra do dashboard) -->
<link rel="stylesheet" href="<?= APP_URL ?>/assets/icons/css/admin-erp-patch.css">
<!-- Funcionalidades adicionadas (notificações, etc.) -->
<link rel="stylesheet" href="<?= APP_URL ?>/assets/icons/css/addons.css">

<!-- Tema: aplicar antes do render para evitar flash de tema errado -->
<script>
(function(){
    var t = localStorage.getItem('sysponto_theme') || 'dark';
    document.documentElement.setAttribute('data-theme', t);
})();
</script>

<!-- CSRF Token para fetch() do JavaScript -->
<meta name="csrf-token" content="<?= csrfToken() ?>">

<!-- Variáveis globais para o JavaScript -->
<script>
window.SYS = {
    url:       '<?= APP_URL ?>',
    adminUrl:  '<?= ADMIN_URL ?>',
    funcUrl:   '<?= FUNC_URL ?>',
    apiUrl:    '<?= APP_URL ?>/api',
    uploadUrl: '<?= UPLOAD_URL ?>',
    csrf:      '<?= csrfToken() ?>',
    user: {
        id:       <?= (int) currentUserField('id', 0) ?>,
        nome:     '<?= e(currentUserField('nome', 'Utilizador')) ?>',
        cargo:    '<?= e(currentUserField('cargo', '')) ?>',
        iniciais: '<?= e(currentUserField('iniciais', 'U')) ?>',
        role:     '<?= e(currentUserField('role', 'viewer')) ?>',
    },
    page: '<?= e($currentPage ?? 'dashboard') ?>',
    debug: <?= APP_DEBUG ? 'true' : 'false' ?>,
};
</script>
