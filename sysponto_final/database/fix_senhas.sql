-- ════════════════════════════════════════════════════════════════
--  fix_senhas.sql — Corrige as senhas da instalação inicial
--  SysPonto v3.1
-- ════════════════════════════════════════════════════════════════
--
--  Executar SE já tiver a base de dados instalada e não conseguir
--  iniciar sessão com Admin@2025 ou Func@2025.
--
--  Como executar no XAMPP:
--    1. Abrir phpMyAdmin → seleccionar base 'escola_rh'
--    2. Clicar em SQL → colar este conteúdo → executar
--
--  Ou via terminal:
--    mysql -u root -p escola_rh < database/fix_senhas.sql
--
-- ════════════════════════════════════════════════════════════════

USE escola_rh;

-- Actualizar senha do admin (Admin@2025)
UPDATE utilizadores
SET password_hash = '$2y$12$pfO7frGNdpCmwFU6Q9xGTeBfuYjTyFrKGzPxxgDtybs4SGFIM20j2'
WHERE email = 'admin@escola.ao';

-- Actualizar senha do funcionário demo (Func@2025)
UPDATE funcionarios
SET senha = '$2y$12$.CLXB9vWc2yrRKAhlc5RnO8B151CFq1nThjYKiLJ3B5fRGf0BYOB6'
WHERE email = 'ana.silva@escola.ao';

-- Verificar resultado
SELECT 'Utilizadores admin:' AS info;
SELECT id, nome, email, perfil, estado,
       CHAR_LENGTH(password_hash) AS hash_len
FROM utilizadores;

SELECT 'Funcionários:' AS info;
SELECT id, nome, email, estado,
       CHAR_LENGTH(senha) AS hash_len
FROM funcionarios;

-- hash_len deve ser 60 em ambos. Se for diferente, o hash está errado.
