# Changelog — SysPonto

Todas as alterações relevantes ao SysPonto (Complexo Escolar A Luz do Mundo)
são documentadas neste ficheiro.

O formato segue os princípios do [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/),
com versionamento inspirado em [Semantic Versioning](https://semver.org/lang/pt-BR/)
(`MAJOR.MINOR.PATCH`).

## Nota sobre este histórico

Este projecto não tem um repositório Git com histórico de commits — o que
existe são comentários de versão espalhados pelo código-fonte (cabeçalhos
de ficheiros como `SysPonto v3`, `Versão 3.0`, `Versão 3.1`). Este changelog
foi reconstruído a partir dessas referências, por isso:

- **Nenhuma data é indicada** — não há forma de a determinar com fiabilidade.
- A secção **[3.0+]** agrupa alterações que o próprio código descreve como
  adições posteriores à base 3.0 (ficheiros comentados como "novo ficheiro,
  não altera nada existente" ou "patch"), mas cujo número de versão exacto
  não é possível determinar — podem ter integrado a 3.0, ou ser anteriores
  à 3.1.
- A partir de agora, mantém a disciplina de indicar a versão em comentários
  de cabeçalho (e, se possível, adoptar Git) para que futuras entradas
  possam ter datas e commits associados.

---

## [Unreleased]

Correcções aplicadas numa auditoria técnica completa ao projecto, ainda não
associadas a um número de versão oficial.

### Fixed
- Corrigido erro de destructuring em `submeterFalta()` (`assets/js/funcionario.js`)
  que fazia a submissão de justificação de falta mostrar sempre "Erro ao
  submeter pedido.", mesmo quando o pedido era aceite com sucesso pelo servidor.
- Corrigida a ausência de fuso horário definido em todo o projecto — o PHP
  assumia UTC por omissão, desalinhando em 1 hora os registos de
  entrada/saída e o cálculo de atrasos em relação à hora de Angola
  (`config/database.php`, fixado para `Africa/Luanda`).
- Corrigido duplo escape de HTML em `funcionarios`, `departamentos`,
  `faltas` e `presencas`: os dados eram escapados com `htmlspecialchars()`
  ao gravar e novamente ao exibir, corrompendo visualmente nomes com
  apóstrofo (ex. "N'Gunza").
- Corrigida variável indefinida `$isFuncRequest` em `api/faltas/index.php`
  (resíduo de uma versão anterior deste endpoint), que gerava um aviso PHP
  em cada pedido GET.

### Security
- `tools/reset_senha.php` e `tools/gen_hash.php` passam agora a exigir
  também acesso a partir do próprio servidor (`127.0.0.1`/`::1`), além da
  verificação existente de `APP_ENV`, que por si só ficava insegura por
  omissão caso essa variável de ambiente não estivesse definida no servidor.
- Adicionada regeneração explícita do ID de sessão no momento do login
  (`auth/login.php`, `funcionario/auth/login.php`), como camada adicional
  à regeneração periódica já existente em `core/session.php`.

### Changed
- Clarificado no README que o soft-delete se aplica aos dados mestre
  (funcionários, departamentos, cargos, turnos, utilizadores); registos de
  presença e falta podem ser eliminados em definitivo pelo admin.

### Removed
- Removido um directório vazio criado por engano na raiz do projecto
  (resultado de um `mkdir` com chaves não expandidas pelo shell).

---

## [3.1] - Data não especificada

### Added
- `landing.php` — página institucional pública, apresentada antes do login.

### Changed
- Sistema de sessões reescrito em `core/session.php`, com suporte
  explícito para KSWeb e Termux (Android), incluindo directório de
  sessões próprio do projecto (evita `/tmp` e `/data/data`, inacessíveis
  nesses ambientes).

### Fixed
- `database/fix_senhas.sql` — script para corrigir os hashes de senha da
  instalação de demonstração (admin e funcionário) quando não
  correspondiam às credenciais documentadas.

### Deprecated
- `auth/session.php` marcado como ficheiro legado (`@deprecated`),
  substituído por `core/session.php`.

---

## [3.0] - Data não especificada

Base do "Sistema Unificado Admin + Funcionário" (conforme descrito em
`config/database.php`).

### Added
- Painel administrativo (`admin/`) e dashboard do funcionário
  (`funcionario/`) sobre a mesma base de dados.
- CRUD completo de funcionários, com upload de foto e hash de senha
  (`api/funcionarios/index.php`).
- Autenticação com `password_hash()`/`password_verify()` (bcrypt),
  tokens CSRF e sessões admin/funcionário isoladas por cookie próprio.
- Tema claro/escuro com preferência persistida em `localStorage`,
  nos painéis de admin e de funcionário.
- Registo de presenças (entrada/saída) e submissão de justificação de
  faltas pelo funcionário.

### Security
- Migração automática de senhas antigas (MD5) para bcrypt no primeiro
  login bem-sucedido do funcionário após a actualização.

---

## [3.0+] — Funcionalidades adicionadas sobre a base 3.0 (versão exacta não determinável)

Estes ficheiros identificam-se no código como adições posteriores à base
3.0 que não alteram funcionalidade existente, mas não têm um número de
versão próprio no código-fonte.

### Added
- Sistema de notificações administrativas (`database/notificacoes.sql`,
  `api/notificacoes/index.php`) — notifica o admin sobre login/logout,
  entrada/saída, atrasos e faltas de funcionários.
- Marcação automática de ausências por cron (`api/cron/auto_presencas.php`),
  com autenticação por sessão de admin ou por token diário.
- Reestilização do dashboard administrativo em estilo ERP
  (`assets/icons/css/admin-erp-patch.css`), aplicada como patch sobre o
  `admin.css` original, sem o modificar directamente.

---

## Como manter este changelog

- Cada alteração relevante (nova funcionalidade, correcção, alteração de
  comportamento) deve ganhar uma linha nova em **[Unreleased]**, na
  categoria certa (`Added`, `Changed`, `Fixed`, `Security`, `Removed`,
  `Deprecated`).
- Sê específico: descreve o que mudou e onde (ficheiro ou funcionalidade),
  não uses frases genéricas como "melhorias diversas".
- Quando decidires publicar uma versão, renomeia `[Unreleased]` para o
  número de versão (`MAJOR.MINOR.PATCH`) e a data real
  (ex. `## [3.2] - 2026-09-23`), e cria uma nova secção `[Unreleased]`
  vazia no topo para as próximas alterações.
- Usa `MAJOR` para mudanças incompatíveis, `MINOR` para funcionalidades
  novas compatíveis, `PATCH` para correcções de bugs.
