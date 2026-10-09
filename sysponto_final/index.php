<?php
/**
 * index.php — Ponto de entrada raiz do SysPonto
 *
 * Se o utilizador já está autenticado → redireciona para o seu painel.
 * Se não está autenticado → mostra a Landing Page.
 */

define('SYSPONTO_CONTEXT', 'admin');
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/core/session.php';

// ── 1. Admin autenticado ─────────────────────────────────────────
if (isLoggedIn()) {
    header('Location: ' . ADMIN_URL . '/');
    exit;
}

// ── 2. Funcionário autenticado ───────────────────────────────────
if (!empty($_COOKIE[SESSION_FUNC])) {
    header('Location: ' . FUNC_URL . '/');
    exit;
}

// ── 3. Ninguém autenticado → Landing Page ────────────────────────
require_once __DIR__ . '/landing.php';
exit;
