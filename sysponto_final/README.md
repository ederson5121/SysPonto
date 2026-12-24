# SysPonto — Sistema de Controlo de Presenças

**Complexo Escolar A Luz do Mundo**  
Versão **3.1** — PHP puro + MySQL · Sem frameworks pesados

> Plataforma completa para gestão de presenças, controlo de funcionários e geração de relatórios administrativos. Compatível com XAMPP, Linux, Windows, Termux e KSWeb.

---

## Funcionalidades

### Painel Administrativo
- **Dashboard em tempo real** — KPIs de presença, faltas, atrasos e taxa de pontualidade
- **Gestão de Funcionários** — CRUD completo com foto, BI, departamento, cargo e turno
- **Controlo de Presenças** — Visualização e edição de registos diários
- **Gestão de Faltas** — Aprovação/rejeição de justificações submetidas pelos funcionários
- **Departamentos** — CRUD de departamentos organizacionais
- **Cargos e Funções** — Gestão de cargos com nível hierárquico
- **Turnos de Trabalho** — Configuração de turnos com hora de início e fim
- **Actividades em Tempo Real** — Feed de presenças do dia actual
- **Relatórios RH** — Geração de relatórios mensais com exportação PDF
- **Logs do Sistema** — Auditoria completa de todas as acções
- **Gestão de Permissões** — Controlo de acesso por perfil (admin, gestor, viewer)
- **Configurações** — Dados do sistema e alteração de palavra-passe
- **Tema Claro/Escuro** — Alternância com persistência via localStorage

### Dashboard do Funcionário
- **Registo de Ponto** — Entrada e saída directamente no dashboard pessoal
- **Detecção automática de atraso** — Estado "Atrasado" após `HORA_ATRASO` (07:30)
- **Justificação de Faltas** — Submissão de pedidos para aprovação do admin
- **Histórico de Presenças** — Tabela com registos mensais e KPIs
- **Perfil Pessoal** — Visualização de dados, departamento, cargo e turno
- **Tema Claro/Escuro** — Botão no sidebar e na topbar (mobile-friendly)

### Segurança
- Passwords com `password_hash()` bcrypt (cost 12)
- PDO com prepared statements em todas as queries
- Tokens CSRF em todos os formulários e APIs REST
- Sessões duplas independentes (admin ≠ funcionário)
- Soft-delete para dados mestre (funcionários, departamentos, cargos, turnos, utilizadores) — nunca eliminados permanentemente, apenas marcados como inactivos. Registos de presença/falta podem ser eliminados pelo admin para corrigir erros de lançamento.
- Log de auditoria de todas as acções críticas

---

## Tecnologias Utilizadas

| Tecnologia | Versão | Uso |
|---|---|---|
| **PHP** | 8.0+ | Backend, APIs REST, lógica de negócio |
| **MySQL** | 5.7+ | Base de dados relacional |
| **HTML5** | — | Estrutura e semântica |
| **CSS3** | — | Estilos, responsividade, temas claro/escuro |
| **JavaScript** | ES2020 | Interactividade, AJAX, SPA-like routing |

---

## Instalação

### XAMPP (Windows / Linux)

```bash
# 1. Copiar o projecto para a pasta do servidor:
#    Windows: C:\xampp\htdocs\sysponto\
#    Linux:   /opt/lampp/htdocs/sysponto/

# 2. Iniciar Apache e MySQL no XAMPP Control Panel

# 3. Criar a base de dados
mysql -u root -p < database/schema.sql

# 4. Aceder no browser
http://localhost/sysponto/
```

### Linux (sem XAMPP)

```bash
# Instalar dependências
sudo apt install php php-mysql mysql-server

# Iniciar MySQL
sudo systemctl start mysql

# Criar base de dados
sudo mysql < database/schema.sql

# Iniciar servidor PHP
php -S localhost:8080 -t /caminho/para/sysponto/

# Aceder em: http://localhost:8080/
```

### Windows (sem XAMPP)

```bash
# Instalar PHP (https://windows.php.net/download/)
# Instalar MySQL ou MariaDB

# Criar base de dados
mysql -u root -p < database\schema.sql

# Iniciar servidor PHP
php -S localhost:8080

# Aceder em: http://localhost:8080/
```

### Termux (Android)

```bash
pkg update && pkg upgrade
pkg install php mysql

# Iniciar MySQL
mysqld_safe &

# Criar base de dados
mysql -u root < database/schema.sql

# Iniciar servidor PHP (na pasta do projecto)
php -S 127.0.0.1:8080

# Aceder em: http://127.0.0.1:8080/
```

### KSWeb (Android)

```
1. Copiar a pasta sysponto/ para /sdcard/ksweb/www/
2. Abrir KSWeb → iniciar servidores PHP e MySQL
3. No phpMyAdmin do KSWeb → importar database/schema.sql
4. Aceder em: http://127.0.0.1/sysponto/
```

---

## Configuração

Edite `config/database.php` para personalizar o ambiente:

```php
define('DB_NAME',  'escola_rh');                    // Nome da base de dados
define('DB_USER',  'root');                          // Utilizador MySQL
define('DB_PASS',  '');                              // Palavra-passe MySQL
define('APP_URL',  'http://localhost/sysponto');     // URL base do sistema
define('APP_ENV',  'development');                   // 'development' | 'production'

define('HORA_ATRASO',   '07:30');  // Após esta hora → estado "Atrasado"
define('HORA_AUSENCIA', '09:00');  // Após esta hora sem registo → "Ausente"
```

**Credenciais iniciais:**

| Perfil | E-mail | Palavra-passe |
|---|---|---|
| Admin | `admin@escola.ao` | `Admin@2025` |
| Funcionário demo | `ana.silva@escola.ao` | `Func@2025` |

> **!!! Altere ambas as palavras-passe após o primeiro login.**

---

## Estrutura do Projecto

```
sysponto/
├── index.php                   ← Entrada: landing page ou redireccionamento
├── landing.php                 ← Landing page pública institucional
├── config/
│   └── database.php            ← Configuração central (BD + constantes)
├── core/
│   └── session.php             ← Gestão de sessões (admin + funcionário)
├── auth/
│   ├── login.php               ← Login do painel admin
│   ├── logout.php              ← Logout do admin
│   └── session.php             ← Verificação de sessão (legado)
├── admin/
│   ├── index.php               ← Front controller do painel admin
│   ├── includes/
│   │   ├── head.php            ← <head> universal + init de tema
│   │   ├── sidebar.php         ← Navegação lateral
│   │   ├── topbar.php          ← Barra de topo + toggle de tema
│   │   ├── footer.php          ← Rodapé + scripts
│   │   └── modal.php           ← Modal global reutilizável
│   └── pages/
│       ├── dashboard.php       ← KPIs e actividade recente
│       ├── funcionarios.php    ← CRUD de funcionários
│       ├── presencas.php       ← Controlo de presenças
│       ├── faltas.php          ← Gestão de faltas
│       ├── departamentos.php   ← Departamentos
│       ├── cargos.php          ← Cargos e funções
│       ├── turnos.php          ← Turnos de trabalho
│       ├── actividades.php     ← Feed em tempo real
│       ├── relatorios.php      ← Relatórios RH
│       ├── logs.php            ← Logs de auditoria
│       ├── configuracoes.php   ← Configurações do sistema
│       └── permissoes.php      ← Gestão de utilizadores admin
├── funcionario/
│   ├── index.php               ← Dashboard completo do funcionário
│   └── auth/
│       ├── login.php           ← Login do funcionário
│       └── logout.php          ← Logout do funcionário
├── api/
│   ├── funcionarios/index.php  ← CRUD funcionários
│   ├── presencas/index.php     ← CRUD presenças (admin)
│   ├── faltas/index.php        ← CRUD faltas (admin)
│   ├── departamentos/index.php ← CRUD departamentos
│   ├── cargos/index.php        ← CRUD cargos
│   ├── turnos/index.php        ← CRUD turnos
│   ├── dashboard/kpis.php      ← KPIs em tempo real
│   ├── notificacoes/index.php  ← Sistema de notificações
│   ├── func/
│   │   ├── presenca.php        ← Registo de ponto pelo funcionário
│   │   └── faltas.php          ← Justificações (funcionário)
│   ├── auth/
│   │   ├── utilizadores.php    ← Gestão de utilizadores admin
│   │   └── alterar_pass.php    ← Alterar palavra-passe
│   └── cron/
│       └── auto_presencas.php  ← Marcação automática de ausências
├── assets/
│   ├── icons/css/
│   │   ├── admin.css           ← Estilos painel admin (dark/light)
│   │   ├── funcionario.css     ← Estilos dashboard funcionário (dark/light)
│   │   ├── login.css           ← Estilos páginas de login
│   │   ├── admin-erp-patch.css ← Componentes extra ERP
│   │   └── addons.css          ← Notificações e componentes adicionais
│   └── js/
│       ├── admin.js            ← Motor JS do admin (AdminApp)
│       └── funcionario.js      ← Motor JS do funcionário (FuncApp + PontoApp)
├── database/
│   ├── schema.sql              ← Schema completo + dados iniciais
│   ├── notificacoes.sql        ← Tabela de notificações
│   └── fix_senhas.sql          ← Script de correcção de hashes
├── tools/
│   ├── gen_hash.php            ← Gerador de hashes bcrypt
│   └── reset_senha.php         ← Reset de palavra-passe via CLI
├── sessions/                   ← Ficheiros de sessão PHP (gitignored)
├── uploads/fotos/              ← Fotos de funcionários (gitignored)
└── .htaccess                   ← Regras Apache (protecção de pastas)
```

---

## Arquitectura de Autenticação

O sistema usa **duas sessões completamente isoladas**, permitindo que admin e funcionário estejam abertos em simultâneo no mesmo browser:

| Contexto | Cookie | Tabela MySQL | Acesso |
|---|---|---|---|
| Administrador | `sysponto_admin` | `utilizadores` | `/admin/` |
| Funcionário | `sysponto_func` | `funcionarios` | `/funcionario/` |

---

## Fluxo Completo do Sistema

```
1. Utilizador acede a /sysponto/          → Landing Page pública
2. Clica "Entrar" → /auth/login.php       → Login do admin
3. Admin faz login                        → Sessão sysponto_admin criada → /admin/
4. Admin cria funcionário                 → Registo em `funcionarios` com bcrypt
5. Funcionário acede /funcionario/auth/   → Login do funcionário
6. Funcionário regista entrada            → /api/func/presenca.php?action=entrada
7. Sistema detecta atraso automaticamente → Estado "Atrasado" se após 07:30
8. Funcionário regista saída              → Horas calculadas automaticamente
9. Admin vê presenças em tempo real       → Dashboard + /admin/?page=presencas
10. Funcionário submete justificação      → Estado "pendente" em `faltas`
11. Admin aprova/rejeita falta            → /admin/?page=faltas
12. Todas as acções → `logs_sistema`      → Auditoria completa
```

---

## Equipa de Desenvolvimento

| Nome | Papel |
|---|---|
| **Malanda Serafim** | Lead Developer — Arquitectura, Backend, APIs |
| **Marcelino Neto** | Backend Developer — Base de dados, Autenticação |
| **Yamba Marta** | Frontend Developer — UI, CSS, JavaScript |
| **Maravilha Yengo** | UI/UX & QA — Design, Testes, Documentação |

Projecto desenvolvido no **Complexo Escolar A Luz do Mundo**, Luanda, Angola.

---

## Histórico de alterações

As alterações do projecto estão documentadas no ficheiro
[CHANGELOG.md](CHANGELOG.md).

---

## Licença

Este projecto é de uso interno e educacional.  
Todos os direitos reservados © 2025 Complexo Escolar A Luz do Mundo.  
Reprodução ou distribuição sem autorização expressa é proibida.

---

*SysPonto v3.1 — Complexo Escolar A Luz do Mundo*
