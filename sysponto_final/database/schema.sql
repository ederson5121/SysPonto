-- ╔══════════════════════════════════════════════════════════════╗
--  database/schema.sql — SysPonto v3 — Sistema Unificado
--  Complexo Escolar A Luz do Mundo
--
--  COMO EXECUTAR NO XAMPP:
--  Opção 1 (terminal): mysql -u root -p < database/schema.sql
--  Opção 2 (phpMyAdmin): Importar este ficheiro directamente
--
--  IMPORTANTE: Script idempotente — pode ser executado várias
--  vezes sem destruir dados existentes (usa IF NOT EXISTS / IGNORE)
-- ╚══════════════════════════════════════════════════════════════╝

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET time_zone = '+00:00';

-- ── Base de dados ─────────────────────────────────────────────────
CREATE DATABASE IF NOT EXISTS escola_rh
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE escola_rh;

-- ════════════════════════════════════════════════════════════════
--  TABELAS DE REFERÊNCIA (sem dependências)
-- ════════════════════════════════════════════════════════════════

-- ── Departamentos ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS departamentos (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome                VARCHAR(100) NOT NULL,
    descricao           TEXT,
    responsavel_id      INT UNSIGNED DEFAULT NULL,
    total_funcionarios  INT UNSIGNED DEFAULT 0,
    estado              ENUM('activo','inactivo') DEFAULT 'activo',
    criado_em           DATETIME DEFAULT CURRENT_TIMESTAMP,
    actualizado_em      DATETIME ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_estado    (estado),
    INDEX idx_nome      (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Departamentos do complexo escolar';

-- ── Cargos ────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS cargos (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome            VARCHAR(100) NOT NULL,
    departamento_id INT UNSIGNED,
    nivel           ENUM('operacional','tecnico','gestor','director') DEFAULT 'operacional',
    descricao       TEXT,
    estado          ENUM('activo','inactivo') DEFAULT 'activo',
    criado_em       DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (departamento_id) REFERENCES departamentos(id) ON DELETE SET NULL,
    INDEX idx_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Cargos e funções por departamento';

-- ── Turnos ────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS turnos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(80) NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fim    TIME NOT NULL,
    cor         VARCHAR(20) DEFAULT 'blue',
    estado      ENUM('activo','inactivo') DEFAULT 'activo',
    criado_em   DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Turnos de trabalho';

-- ── Perfis e Permissões ──────────────────────────────────────────
-- Tabela de referência para os perfis de utilizadores admin.
CREATE TABLE IF NOT EXISTS perfis_permissoes (
    perfil          VARCHAR(50) PRIMARY KEY,
    permissions     JSON NOT NULL,
    descricao       VARCHAR(200)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Perfis e permissões dos utilizadores administrativos';

-- ════════════════════════════════════════════════════════════════
--  TABELAS PRINCIPAIS
-- ════════════════════════════════════════════════════════════════

-- ── Funcionários ──────────────────────────────────────────────────
-- Tabela central. Unifica os dois sistemas anteriores.
-- Cada funcionário pode fazer login no dashboard do funcionário
-- usando o campo `senha` (bcrypt).
CREATE TABLE IF NOT EXISTS funcionarios (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    -- Dados pessoais
    nome            VARCHAR(150) NOT NULL,
    email           VARCHAR(150) UNIQUE,
    telefone        VARCHAR(25),
    bi              VARCHAR(30) UNIQUE,

    -- Vínculo laboral
    departamento    VARCHAR(100),                          -- cache textual
    departamento_id INT UNSIGNED DEFAULT NULL,
    cargo           VARCHAR(100),                          -- cache textual
    cargo_id        INT UNSIGNED DEFAULT NULL,
    turno           VARCHAR(80),                           -- cache textual
    turno_id        INT UNSIGNED DEFAULT NULL,
    data_admissao   DATE,

    -- Acesso ao dashboard do funcionário
    -- Armazenado com password_hash() — NUNCA em texto simples
    senha           VARCHAR(255) NOT NULL DEFAULT '',

    -- Fotografia
    foto            VARCHAR(255) DEFAULT NULL,

    -- Tipo de utilizador no dashboard do funcionário
    tipo_usuario    ENUM('funcionario','supervisor','gestor') DEFAULT 'funcionario',

    -- Estado
    estado          ENUM('activo','inactivo','licenca','ferias') DEFAULT 'activo',
    notas           TEXT,
    criado_por      INT UNSIGNED DEFAULT NULL,
    criado_em       DATETIME DEFAULT CURRENT_TIMESTAMP,
    actualizado_em  DATETIME ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (departamento_id) REFERENCES departamentos(id) ON DELETE SET NULL,
    FOREIGN KEY (cargo_id)        REFERENCES cargos(id)        ON DELETE SET NULL,
    FOREIGN KEY (turno_id)        REFERENCES turnos(id)        ON DELETE SET NULL,
    INDEX idx_estado    (estado),
    INDEX idx_nome      (nome),
    INDEX idx_dept      (departamento_id),
    INDEX idx_email     (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Funcionários do Complexo Escolar A Luz do Mundo';

-- ── Utilizadores Administrativos ─────────────────────────────────
-- Utilizadores do painel admin (RH, directores, etc.).
-- SEPARADOS dos funcionários — segurança por design.
-- Um mesmo email pode existir em ambas as tabelas (admin + funcionário)
-- mas são identidades diferentes com sessões distintas.
CREATE TABLE IF NOT EXISTS utilizadores (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome            VARCHAR(150) NOT NULL,
    email           VARCHAR(150) NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,
    cargo           VARCHAR(100) DEFAULT 'Administrador',
    perfil          ENUM('super_admin','admin','rh','viewer') DEFAULT 'viewer',
    estado          ENUM('activo','inactivo','bloqueado') DEFAULT 'activo',
    ultimo_acesso   DATETIME,
    criado_em       DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email  (email),
    INDEX idx_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Utilizadores do painel administrativo';

-- ── Presenças ─────────────────────────────────────────────────────
-- Registo unificado de presenças. Usado por:
--   - Painel admin: para registar e gerir presenças
--   - Dashboard funcionário: para visualizar as suas próprias presenças
-- A constraint UNIQUE (funcionario_id, data) garante 1 registo/dia/funcionário.
CREATE TABLE IF NOT EXISTS presencas (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    funcionario_id  INT UNSIGNED NOT NULL,
    data            DATE NOT NULL,
    hora_entrada    TIME DEFAULT NULL,
    hora_saida      TIME DEFAULT NULL,
    estado          ENUM('presente','ausente','atrasado','saiu_cedo') DEFAULT 'presente',
    observacoes     VARCHAR(255) DEFAULT NULL,
    registado_por   INT UNSIGNED DEFAULT NULL,  -- ID do utilizador admin que registou
    criado_em       DATETIME DEFAULT CURRENT_TIMESTAMP,
    actualizado_em  DATETIME ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (funcionario_id) REFERENCES funcionarios(id) ON DELETE CASCADE,
    UNIQUE KEY uk_func_data     (funcionario_id, data),
    INDEX idx_data              (data),
    INDEX idx_estado            (estado),
    INDEX idx_func_data         (funcionario_id, data)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Registos de presença/ausência diários';

-- ── Faltas ────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS faltas (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    funcionario_id  INT UNSIGNED NOT NULL,
    data_falta      DATE NOT NULL,
    tipo            ENUM('injustificada','justificada','baixa_medica','ferias','licenca') DEFAULT 'injustificada',
    motivo          TEXT,
    estado          ENUM('pendente','aprovada','rejeitada') DEFAULT 'pendente',
    aprovado_por    INT UNSIGNED DEFAULT NULL,
    criado_em       DATETIME DEFAULT CURRENT_TIMESTAMP,
    actualizado_em  DATETIME ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (funcionario_id) REFERENCES funcionarios(id) ON DELETE CASCADE,
    INDEX idx_func_data (funcionario_id, data_falta),
    INDEX idx_estado    (estado),
    INDEX idx_data      (data_falta)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Registo de faltas dos funcionários';

-- ── Logs do Sistema ───────────────────────────────────────────────
-- Auditoria de todas as acções importantes no sistema.
CREATE TABLE IF NOT EXISTS logs_sistema (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilizador_id   INT UNSIGNED DEFAULT NULL,   -- admin que efectuou a acção
    funcionario_id  INT UNSIGNED DEFAULT NULL,   -- funcionário afectado (se aplicável)
    tipo_actor      ENUM('admin','funcionario','sistema') DEFAULT 'admin',
    accao           VARCHAR(50) NOT NULL,
    descricao       VARCHAR(500),
    ip              VARCHAR(45),
    user_agent      VARCHAR(300),
    criado_em       DATETIME DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_uid    (utilizador_id),
    INDEX idx_fid    (funcionario_id),
    INDEX idx_accao  (accao),
    INDEX idx_data   (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Log de auditoria de todas as acções do sistema';

-- ════════════════════════════════════════════════════════════════
--  VIEWS ÚTEIS
-- ════════════════════════════════════════════════════════════════

-- View: funcionários com dados completos (joins resolvidos)
CREATE OR REPLACE VIEW v_funcionarios AS
SELECT
    f.id,
    f.nome,
    f.email,
    f.telefone,
    f.bi,
    COALESCE(d.nome, f.departamento) AS departamento,
    f.departamento_id,
    COALESCE(c.nome, f.cargo)        AS cargo,
    f.cargo_id,
    COALESCE(t.nome, f.turno)        AS turno,
    f.turno_id,
    t.hora_inicio                    AS turno_inicio,
    t.hora_fim                       AS turno_fim,
    f.data_admissao,
    f.foto,
    f.tipo_usuario,
    f.estado,
    f.notas,
    f.criado_em,
    f.actualizado_em
FROM funcionarios f
LEFT JOIN departamentos d ON f.departamento_id = d.id
LEFT JOIN cargos        c ON f.cargo_id        = c.id
LEFT JOIN turnos        t ON f.turno_id        = t.id;

-- View: presenças de hoje com info do funcionário
CREATE OR REPLACE VIEW v_presencas_hoje AS
SELECT
    p.*,
    f.nome          AS funcionario_nome,
    f.cargo         AS funcionario_cargo,
    f.departamento  AS funcionario_dept,
    f.foto          AS funcionario_foto
FROM presencas p
JOIN funcionarios f ON p.funcionario_id = f.id
WHERE p.data = CURDATE();

-- ════════════════════════════════════════════════════════════════
--  DADOS INICIAIS (INSERT IGNORE = não duplica em re-execuções)
-- ════════════════════════════════════════════════════════════════

-- Perfis com permissões (formato JSON)
INSERT IGNORE INTO perfis_permissoes (perfil, permissions, descricao) VALUES
('super_admin', JSON_ARRAY('*'), 'Acesso total ao sistema'),
('admin', JSON_ARRAY(
    'funcionarios.view','funcionarios.create','funcionarios.edit','funcionarios.delete',
    'presencas.view','presencas.create','presencas.edit',
    'departamentos.view','departamentos.create','departamentos.edit',
    'faltas.view','faltas.create','faltas.edit',
    'relatorios.view','logs.view','turnos.view','cargos.view'
), 'Administrador do sistema'),
('rh', JSON_ARRAY(
    'funcionarios.view','funcionarios.create','funcionarios.edit',
    'presencas.view','presencas.create',
    'faltas.view','faltas.create','faltas.edit',
    'relatorios.view','departamentos.view','turnos.view','cargos.view'
), 'Recursos Humanos'),
('viewer', JSON_ARRAY(
    'funcionarios.view','presencas.view','departamentos.view','relatorios.view'
), 'Visualização apenas');

-- Turnos padrão
INSERT IGNORE INTO turnos (id, nome, hora_inicio, hora_fim, cor, estado) VALUES
(1, 'Turno da Manhã',   '07:00:00', '13:00:00', 'amber',  'activo'),
(2, 'Turno da Tarde',   '13:00:00', '19:00:00', 'blue',   'activo'),
(3, 'Turno Integral',   '07:00:00', '17:00:00', 'purple', 'activo'),
(4, 'Turno Nocturno',   '19:00:00', '01:00:00', 'red',    'inactivo');

-- Departamentos iniciais
INSERT IGNORE INTO departamentos (id, nome, descricao, estado) VALUES
(1, 'Administração', 'Gestão administrativa e financeira', 'activo'),
(2, 'Professores',   'Corpo docente', 'activo'),
(3, 'Secretaria',    'Secretaria escolar e atendimento', 'activo'),
(4, 'Coordenação',   'Coordenação pedagógica', 'activo'),
(5, 'Limpeza',       'Serviços de limpeza e manutenção', 'activo'),
(6, 'Segurança',     'Vigilância e segurança das instalações', 'activo');

-- ── Utilizador Super Admin ────────────────────────────────────────
-- Password padrão: Admin@2025
-- ALTERAR IMEDIATAMENTE APÓS O PRIMEIRO LOGIN!
-- Para gerar novo hash: php -r "echo password_hash('NovaPassword', PASSWORD_BCRYPT, ['cost'=>12]);"
-- Hash gerado para: Admin@2025
-- Verificar/gerar novo hash em: tools/reset_senha.php
INSERT IGNORE INTO utilizadores (nome, email, password_hash, cargo, perfil, estado) VALUES
(
    'Administrador',
    'admin@escola.ao',
    '$2y$12$pfO7frGNdpCmwFU6Q9xGTeBfuYjTyFrKGzPxxgDtybs4SGFIM20j2',
    'Super Administrador',
    'super_admin',
    'activo'
);

-- ── Funcionário de Demonstração ───────────────────────────────────
-- Password padrão: Func@2025
-- Este funcionário pode fazer login no dashboard do funcionário.
INSERT IGNORE INTO funcionarios
    (nome, email, telefone, bi, departamento, departamento_id,
     cargo, turno_id, data_admissao, senha, tipo_usuario, estado)
VALUES
    (
        'Ana Silva',
        'ana.silva@escola.ao',
        '+244 923 456 789',
        '007123456LA041',
        'Professores',
        2,
        'Professora',
        1,
        '2023-01-15',
        '$2y$12$.CLXB9vWc2yrRKAhlc5RnO8B151CFq1nThjYKiLJ3B5fRGf0BYOB6',
        'funcionario',
        'activo'
    );

SET FOREIGN_KEY_CHECKS = 1;

-- ════════════════════════════════════════════════════════════════
--  VERIFICAÇÃO FINAL
-- ════════════════════════════════════════════════════════════════
SELECT 'Tabelas criadas:' AS info;
SELECT TABLE_NAME, TABLE_ROWS
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'escola_rh'
ORDER BY TABLE_NAME;
