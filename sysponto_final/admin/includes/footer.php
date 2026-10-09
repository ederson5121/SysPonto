<?php
/**
 * admin/includes/footer.php — Scripts JavaScript do admin
 */
?>
<!-- JS Principal do Admin (contém AdminApp, FuncModule, PresencaModule, DeptModule, FaltaModule, NotifModule) -->
<!-- admin.js já se auto-inicializa no seu próprio DOMContentLoaded (lê window.SYS.page),
     por isso NÃO chamar AdminApp.init() aqui de novo — isso duplicava todos os
     event listeners do topbar/sidebar/tema (ex.: o botão de tema alternava duas vezes
     por clique e voltava sempre ao estado anterior). -->
<script src="<?= APP_URL ?>/assets/js/admin.js"></script>
