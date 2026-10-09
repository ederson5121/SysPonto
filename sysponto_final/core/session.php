<?php
/**
 * ╔══════════════════════════════════════════════════════════════╗
 *  core/session.php — Sistema Central de Sessões SysPonto
 *  Versão 3.1 — Compatível com KSWeb (Android) e Termux
 * ╚══════════════════════════════════════════════════════════════╝
 *
 *  REGRAS DE USO:
 *  Definir SYSPONTO_CONTEXT ANTES de fazer require deste ficheiro:
 *
 *    define('SYSPONTO_CONTEXT', 'admin');   // painel admin
 *    define('SYSPONTO_CONTEXT', 'func');    // dashboard funcionário
 *
 *  Este ficheiro deve ser o ÚNICO ponto de session_start() em todo
 *  o projecto. Nunca chamar session_start() noutros ficheiros.
 *
 *  ARQUITECTURA:
 *  - Uma única sessão PHP por request (um cookie, um nome)
 *  - Admin usa cookie 'sysponto_admin' → $_SESSION['admin']
 *  - Funcionário usa cookie 'sysponto_func' → $_SESSION['funcionario']
 *  - Sessões guardadas em /sessions/ dentro do projecto
 *    (evita /tmp e /data/data — proibidos no Android)
 */

// ── Protecção contra inclusão directa ───────────────────────────
if (!defined('SYSPONTO_LOADED')) {
    http_response_code(403);
    exit('Acesso directo não permitido.');
}

// ── Evitar dupla inicialização ───────────────────────────────────
// Se a sessão já está activa (ex: include duplicado), não recomeçar.
if (session_status() === PHP_SESSION_ACTIVE) {
    return; // Sessão já iniciada — não fazer nada
}

// ── Determinar o contexto ────────────────────────────────────────
if (!defined('SYSPONTO_CONTEXT')) {
    define('SYSPONTO_CONTEXT', 'admin');
}

// ── Directório de sessões interno ao projecto ────────────────────
// Usar __DIR__  (que aponta para /core/) e subir um nível para
// criar /sessions/ na raiz do projecto.
// NUNCA usar /tmp, /storage, /data/data — não existem ou são
// inacessíveis no Android (KSWeb / Termux).
$_SYSPONTO_SESSION_DIR = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'sessions';

if (!is_dir($_SYSPONTO_SESSION_DIR)) {
    // Criar directório se ainda não existe.
    // 0750 → só o utilizador do servidor pode ler/escrever.
    @mkdir($_SYSPONTO_SESSION_DIR, 0750, true);
}

// Só usar este path se o directório for gravável.
// Caso contrário, deixar o PHP usar o seu default (protecção de fallback).
if (is_dir($_SYSPONTO_SESSION_DIR) && is_writable($_SYSPONTO_SESSION_DIR)) {
    session_save_path($_SYSPONTO_SESSION_DIR);
}

// ── Nome do cookie de sessão consoante contexto ──────────────────
$_SYSPONTO_COOKIE_NAME = (SYSPONTO_CONTEXT === 'func')
    ? SESSION_FUNC    // 'sysponto_func'
    : SESSION_ADMIN;  // 'sysponto_admin'

session_name($_SYSPONTO_COOKIE_NAME);

// ── Parâmetros do cookie ─────────────────────────────────────────
// 'secure' apenas em produção (HTTPS). Em KSWeb/Termux é sempre HTTP.
// 'samesite' = Strict previne CSRF via cookie.
session_set_cookie_params([
    'lifetime' => SESSION_LIFETIME,       // 8 horas (definido em database.php)
    'path'     => '/',
    'domain'   => '',                      // vazio = domínio actual, funciona em localhost
    'secure'   => (APP_ENV === 'production'),
    'httponly' => true,                    // não acessível por JavaScript
    'samesite' => 'Strict',
]);

// ── Iniciar sessão (único ponto em todo o projecto) ──────────────
session_start();

// ── Protecção contra Session Fixation ───────────────────────────
// Regenerar o ID de sessão a cada hora.
// Protege contra ataques de fixação sem degradar a experiência.
$_SYSPONTO_REGEN_KEY = SYSPONTO_CONTEXT . '_last_regen';

if (!isset($_SESSION[$_SYSPONTO_REGEN_KEY])) {
    // Primeira visita nesta sessão
    session_regenerate_id(true);
    $_SESSION[$_SYSPONTO_REGEN_KEY] = time();
} elseif ((time() - $_SESSION[$_SYSPONTO_REGEN_KEY]) > 3600) {
    // Passaram mais de 60 minutos → regenerar
    session_regenerate_id(true);
    $_SESSION[$_SYSPONTO_REGEN_KEY] = time();
}

// Limpar variáveis temporárias do escopo global
unset($_SYSPONTO_SESSION_DIR, $_SYSPONTO_COOKIE_NAME, $_SYSPONTO_REGEN_KEY);


// ════════════════════════════════════════════════════════════════
//  FUNÇÕES DO PAINEL ADMIN
// ════════════════════════════════════════════════════════════════

/** Exige autenticação de admin. Redireciona se não autenticado. */
function requireAuth(): void
{
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '/';
        header('Location: ' . APP_URL . '/auth/login.php');
        exit;
    }

    if (isset($_SESSION['admin_last_activity']) &&
        (time() - $_SESSION['admin_last_activity']) > SESSION_LIFETIME) {
        logout('Sessão expirada. Por favor, autentique-se novamente.');
    }

    $_SESSION['admin_last_activity'] = time();
}

/** Exige uma permissão específica do admin. */
function requirePermission(string $permission): void
{
    requireAuth();
    $perms = $_SESSION['admin']['permissions'] ?? [];
    if (!in_array($permission, $perms, true) && !in_array('*', $perms, true)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Sem permissão para esta acção.']);
        exit;
    }
}

/** Verifica se o admin está autenticado. */
function isLoggedIn(): bool
{
    return !empty($_SESSION['admin']['id']);
}

/** Retorna os dados do admin autenticado. */
function currentUser(): ?array
{
    return $_SESSION['admin'] ?? null;
}

/** Retorna um campo do admin autenticado. */
function currentUserField(string $field, mixed $default = null): mixed
{
    return $_SESSION['admin'][$field] ?? $default;
}

/** Verifica o perfil do admin. */
function hasRole(string $role): bool
{
    return ($_SESSION['admin']['role'] ?? '') === $role;
}

/** Termina sessão do admin. */
function logout(string $message = ''): void
{
    unset($_SESSION['admin'], $_SESSION['admin_last_activity']);

    // Só destruir a sessão PHP se o funcionário também não estiver activo.
    // Caso contrário, apenas limpar os dados do admin mas manter a sessão.
    if (empty($_SESSION['funcionario'])) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    if ($message) {
        setcookie('logout_msg', $message, [
            'expires'  => time() + 10,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    }

    header('Location: ' . APP_URL . '/auth/login.php');
    exit;
}


// ════════════════════════════════════════════════════════════════
//  FUNÇÕES DO DASHBOARD DO FUNCIONÁRIO
// ════════════════════════════════════════════════════════════════

/** Exige autenticação de funcionário. Redireciona se não autenticado. */
function requireFuncAuth(): void
{
    if (!isFuncLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '/';
        header('Location: ' . APP_URL . '/funcionario/auth/login.php');
        exit;
    }

    if (isset($_SESSION['func_last_activity']) &&
        (time() - $_SESSION['func_last_activity']) > SESSION_LIFETIME) {
        funcLogout('Sessão expirada. Por favor, autentique-se novamente.');
    }

    $_SESSION['func_last_activity'] = time();
}

/** Verifica se o funcionário está autenticado. */
function isFuncLoggedIn(): bool
{
    return !empty($_SESSION['funcionario']['id']);
}

/** Retorna os dados do funcionário autenticado. */
function currentFuncionario(): ?array
{
    return $_SESSION['funcionario'] ?? null;
}

/** Retorna um campo do funcionário autenticado. */
function funcField(string $field, mixed $default = null): mixed
{
    return $_SESSION['funcionario'][$field] ?? $default;
}

/** Retorna as iniciais do nome do funcionário. */
function funcIniciais(): string
{
    $nome  = funcField('nome', '??');
    $parts = explode(' ', trim($nome));
    if (count($parts) >= 2) {
        return strtoupper(
            substr($parts[0], 0, 1) . substr($parts[count($parts) - 1], 0, 1)
        );
    }
    return strtoupper(substr($nome, 0, 2));
}

/** Termina sessão do funcionário. */
function funcLogout(string $message = ''): void
{
    unset($_SESSION['funcionario'], $_SESSION['func_last_activity']);

    if (empty($_SESSION['admin'])) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    if ($message) {
        setcookie('func_logout_msg', $message, [
            'expires'  => time() + 10,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    }

    header('Location: ' . APP_URL . '/funcionario/auth/login.php');
    exit;
}


// ════════════════════════════════════════════════════════════════
//  CSRF — Protecção contra Cross-Site Request Forgery
// ════════════════════════════════════════════════════════════════

/**
 * Gera (ou retorna) o token CSRF da sessão actual.
 * Uso no HTML: <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Valida o token CSRF recebido.
 * Uso: if (!csrfVerify($_POST['csrf_token'])) { ... }
 */
function csrfVerify(string $token): bool
{
    return !empty($_SESSION['csrf_token']) &&
           hash_equals($_SESSION['csrf_token'], $token);
}


// ════════════════════════════════════════════════════════════════
//  LOGGING DE ACÇÕES
// ════════════════════════════════════════════════════════════════

/**
 * Regista uma acção nos logs do sistema.
 * Chamado automaticamente em login, CRUD de funcionários, etc.
 */
function logAccao(
    string $accao,
    string $descricao = '',
    ?int $funcionarioId = null,
    string $tipoActor = 'admin'
): void {
    try {
        $pdo = db();
        $uid = SYSPONTO_CONTEXT === 'func'
            ? funcField('id')
            : currentUserField('id');

        $stmt = $pdo->prepare("
            INSERT INTO logs_sistema
                (utilizador_id, funcionario_id, tipo_actor, accao, descricao, ip, user_agent)
            VALUES
                (:uid, :fid, :tipo, :accao, :desc, :ip, :ua)
        ");
        $stmt->execute([
            ':uid'   => $uid,
            ':fid'   => $funcionarioId,
            ':tipo'  => $tipoActor,
            ':accao' => $accao,
            ':desc'  => $descricao,
            ':ip'    => $_SERVER['REMOTE_ADDR'] ?? '',
            ':ua'    => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 300),
        ]);
    } catch (Throwable) {
        // Logging nunca deve interromper a aplicação
    }
}
