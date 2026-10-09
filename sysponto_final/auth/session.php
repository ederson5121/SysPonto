<?php
/**
 * auth/session.php — FICHEIRO LEGADO (não usar directamente)
 *
 * Este ficheiro foi substituído por core/session.php na versão 3.1.
 * Mantido apenas para compatibilidade com dependências externas não mapeadas.
 *
 * NÃO incluir este ficheiro directamente nos teus scripts.
 * Usar sempre: require_once __DIR__ . '/../core/session.php';
 *
 * @deprecated Usar core/session.php
 */

// Redireccionamento automático para o ficheiro correcto.
// Se alguém incluir auth/session.php por engano, carrega o core correcto.
if (!defined('SYSPONTO_LOADED')) {
    // Só deve chegar aqui se database.php não foi carregado antes.
    // Isso indica uma inclusão errada — mostrar aviso em debug.
    if (defined('APP_DEBUG') && APP_DEBUG) {
        trigger_error(
            'auth/session.php está depreciado. Usar core/session.php',
            E_USER_DEPRECATED
        );
    }
    return;
}

// Se SYSPONTO_LOADED está definido, database.php foi carregado.
// Delegar para o sistema central de sessões.
require_once __DIR__ . '/../core/session.php';
