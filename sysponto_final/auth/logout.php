<?php
/**
 * auth/logout.php — Terminar sessão do Admin
 */
define('SYSPONTO_CONTEXT', 'admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/session.php';

if (isLoggedIn()) {
    logAccao('logout', 'Sessão terminada', null, 'admin');
}

logout('Sessão terminada com sucesso. Até breve!');
