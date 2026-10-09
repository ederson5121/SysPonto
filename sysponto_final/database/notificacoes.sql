-- ╔══════════════════════════════════════════════════════════════╗
--  database/notificacoes.sql — Migração: Sistema de Notificações
--  SysPonto v3 — Complexo Escolar A Luz do Mundo
--
--  EXECUTAR APÓS schema.sql:
--  mysql -u root escola_rh < database/notificacoes.sql
--
--  Idempotente: usa IF NOT EXISTS / CREATE OR REPLACE
-- ╚══════════════════════════════════════════════════════════════╝

USE escola_rh;

-- ── Tabela de notificações administrativas ───────────────────────
-- Guarda notificações geradas por acções dos funcionários.
-- Apenas o painel admin consome esta tabela.
CREATE TABLE IF NOT EXISTS notificacoes_admin (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    -- Tipo de evento que gerou a notificação
    tipo            ENUM(
                        'login_func',
                        'logout_func',
                        'presenca_entrada',
                        'presenca_saida',
                        'atrasado',
                        'faltoso',
                        'novo_funcionario',
                        'acao_relevante'
                    ) NOT NULL,

    -- Funcionário que gerou o evento (pode ser NULL para acções de sistema)
    funcionario_id  INT UNSIGNED DEFAULT NULL,
    funcionario_nome VARCHAR(150) DEFAULT NULL,   -- cache do nome (evita JOIN em cada leitura)

    -- Conteúdo da notificação
    titulo          VARCHAR(200) NOT NULL,
    mensagem        VARCHAR(500) DEFAULT NULL,

    -- Estado de leitura
    lida            TINYINT(1) NOT NULL DEFAULT 0,
    lida_em         DATETIME DEFAULT NULL,

    -- Metadados
    criado_em       DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (funcionario_id) REFERENCES funcionarios(id) ON DELETE SET NULL,
    INDEX idx_lida      (lida),
    INDEX idx_criado_em (criado_em DESC),
    INDEX idx_func      (funcionario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Notificações geradas por acções de funcionários para o painel admin';
