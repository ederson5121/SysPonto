<?php
/**
 * ╔══════════════════════════════════════════════════════════════╗
 *  config/database.php — Configuração Central Unificada
 *  SysPonto — Complexo Escolar A Luz do Mundo
 *  Versão 3.0 — Sistema Unificado Admin + Funcionário
 * ╚══════════════════════════════════════════════════════════════╝
 *
 *  ESTE É O ÚNICO FICHEIRO DE CONFIGURAÇÃO DO SISTEMA.
 *  Tanto o painel admin como o dashboard do funcionário
 *  carregam este ficheiro. Não existem configs duplicadas.
 */

// ── Segurança: Impedir acesso directo ───────────────────────────
if (!defined('SYSPONTO_LOADED')) {
    define('SYSPONTO_LOADED', true);
}

// ── Credenciais da base de dados ────────────────────────────────
// Em produção, definir como variáveis de ambiente no servidor.
// Em desenvolvimento (XAMPP), os valores padrão funcionam directamente.
define('DB_HOST',    getenv('DB_HOST')    ?: 'localhost');
define('DB_PORT',    getenv('DB_PORT')    ?: '3306');
define('DB_NAME',    getenv('DB_NAME')    ?: 'escola_rh');
define('DB_USER',    getenv('DB_USER')    ?: 'root');
define('DB_PASS',    getenv('DB_PASS')    ?: '');
define('DB_CHARSET', 'utf8mb4');

// ── Informações da aplicação ─────────────────────────────────────
define('APP_NAME',    'Complexo Escolar A Luz do Mundo');
define('APP_SHORT',   'SysPonto');
define('APP_VERSION', '3.0.0');
define('APP_ENV',     getenv('APP_ENV') ?: 'development');
define('APP_DEBUG',   APP_ENV === 'development');

// ── URLs base ─────────────────────────────────────────────────────
// APP_URL        → raiz do sistema unificado  (ex: http://localhost/sysponto)
// ADMIN_URL      → painel administrativo      (ex: http://localhost/sysponto/admin)
// FUNC_URL       → dashboard do funcionário   (ex: http://localhost/sysponto/funcionario)
define('APP_URL',   getenv('APP_URL')   ?: 'http://localhost/sysponto');
define('ADMIN_URL', APP_URL . '/admin');
define('FUNC_URL',  APP_URL . '/funcionario');

// ── Fuso horário ──────────────────────────────────────────────────
// Sem isto, o PHP assume UTC quando 'date.timezone' não está definido
// no php.ini do servidor (comum em XAMPP/Termux/KSWeb por defeito).
// Angola não observa horário de verão, por isso Africa/Luanda é fixo
// em UTC+1 o ano todo — mas fixar explicitamente evita que os
// registos de presença (hora_entrada/hora_saida) e o cálculo de
// atraso (HORA_ATRASO) fiquem sistematicamente errados em relação à
// hora local. Ajustável via variável de ambiente, se necessário.
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Africa/Luanda');

// ── Upload de fotos ───────────────────────────────────────────────
// Directório físico (caminho absoluto no servidor)
define('UPLOAD_DIR',    __DIR__ . '/../uploads/fotos/');
// URL pública para exibir as fotos no browser
define('UPLOAD_URL',    APP_URL . '/uploads/fotos/');
define('UPLOAD_MAX_MB', 2);

// ── Sessões ───────────────────────────────────────────────────────
// Dois nomes de sessão distintos para isolar admin e funcionário.
// Assim podem ambos estar abertos no mesmo browser sem conflito.
define('SESSION_ADMIN',    'sysponto_admin');
define('SESSION_FUNC',     'sysponto_func');
define('SESSION_LIFETIME', 28800); // 8 horas

// ── Regras de negócio ─────────────────────────────────────────────
// Hora a partir da qual um funcionário é marcado como "atrasado" vs "ausente"
define('HORA_ATRASO',   '07:30'); // Após esta hora → atrasado
define('HORA_AUSENCIA', '09:00'); // Após esta hora sem registo → ausente automático

// ── Singleton PDO ─────────────────────────────────────────────────
/**
 * Classe Database — Padrão Singleton.
 * Garante uma única ligação PDO por request PHP.
 * Thread-safe para PHP tradicional (uma instância por processo).
 */
class Database
{
    private static ?PDO $instance = null;

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                if (APP_DEBUG) {
                    // Em desenvolvimento: mostrar erro detalhado
                    throw new PDOException('Erro de ligação PDO: ' . $e->getMessage());
                }
                // Em produção: mensagem genérica (não revelar detalhes internos)
                throw new PDOException('Erro de ligação à base de dados. Contacte o administrador.');
            }
        }

        return self::$instance;
    }

    // Impedir instanciação e clonagem externas
    private function __construct() {}
    private function __clone()    {}
}

/**
 * Atalho global para obter a instância PDO.
 * Uso: $pdo = db();
 */
function db(): PDO
{
    return Database::getInstance();
}

/**
 * Resposta JSON padronizada para APIs.
 * Uso: jsonResponse(['key' => 'value'], 200)
 */
function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Sanitiza string para saída HTML.
 */
function e(mixed $val): string
{
    return htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
}
