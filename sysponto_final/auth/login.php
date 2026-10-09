<?php
/**
 * auth/login.php — Login do Painel Administrativo
 * SysPonto v3 — Complexo Escolar A Luz do Mundo
 */
define('SYSPONTO_CONTEXT', 'admin');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/session.php';

// Já autenticado? → redirecionar para o admin
if (isLoggedIn()) {
    header('Location: ' . ADMIN_URL . '/');
    exit;
}

$error   = '';
$success = '';

if (isset($_COOKIE['logout_msg'])) {
    $success = htmlspecialchars($_COOKIE['logout_msg']);
    setcookie('logout_msg', '', time() - 1, '/');
}

// ── Processar login ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrfVerify($_POST['csrf_token'] ?? '')) {
        $error = 'Token inválido. Recarregue a página e tente novamente.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';

        if (empty($email) || empty($pass)) {
            $error = 'Preencha o e-mail e a palavra-passe.';
        } else {
            try {
                $pdo  = db();
                $stmt = $pdo->prepare("
                    SELECT u.*, p.permissions
                    FROM utilizadores u
                    LEFT JOIN perfis_permissoes p ON u.perfil = p.perfil
                    WHERE u.email = :email
                      AND u.estado = 'activo'
                    LIMIT 1
                ");
                $stmt->execute([':email' => $email]);
                $user = $stmt->fetch();

                if ($user && password_verify($pass, $user['password_hash'])) {

                    // Regenerar o ID de sessão no momento exacto da
                    // autenticação (defesa adicional contra fixação de
                    // sessão, complementar à regeneração periódica em
                    // core/session.php).
                    session_regenerate_id(true);
                    $_SESSION['admin_last_regen'] = time();

                    // Guardar sessão do admin
                    $_SESSION['admin'] = [
                        'id'          => $user['id'],
                        'nome'        => $user['nome'],
                        'email'       => $user['email'],
                        'cargo'       => $user['cargo'] ?? 'Administrador',
                        'role'        => $user['perfil'],
                        'permissions' => json_decode($user['permissions'] ?? '[]', true),
                        'iniciais'    => strtoupper(substr($user['nome'], 0, 2)),
                    ];
                    $_SESSION['admin_last_activity'] = time();

                    // Log de acesso
                    logAccao('login', 'Login efectuado com sucesso', null, 'admin');

                    // Actualizar último acesso
                    $pdo->prepare("UPDATE utilizadores SET ultimo_acesso = NOW() WHERE id = :id")
                        ->execute([':id' => $user['id']]);

                    $redirect = $_SESSION['redirect_after_login'] ?? ADMIN_URL . '/';
                    unset($_SESSION['redirect_after_login']);
                    header('Location: ' . $redirect);
                    exit;

                } else {
                    $error = 'E-mail ou palavra-passe incorrectos.';
                    sleep(1); // anti-brute-force mínimo
                }

            } catch (PDOException $e) {
                $error = APP_DEBUG ? 'BD: ' . $e->getMessage() : 'Erro interno. Tente novamente.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin — <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/icons/css/login.css">
</head>
<body>

<div class="login-page">

    <!-- Painel esquerdo: branding -->
    <div class="login-brand">
        <div class="brand-content">
            <div class="brand-logo">
                <div class="brand-icon"><i class="fa-solid fa-fingerprint"></i></div>
                <div class="brand-name">
                    <strong>SysPonto</strong>
                    <span>Sistema de Gestão de Presenças</span>
                </div>
            </div>
            <div class="brand-tagline">
                <h1>Complexo Escolar<br><em>A Luz do Mundo</em></h1>
                <p>Controlo de presenças, gestão de funcionários e relatórios RH — tudo num só lugar.</p>
            </div>
            <div class="brand-features">
                <div class="feat"><i class="fa-solid fa-check-circle"></i> Registo automático de presenças</div>
                <div class="feat"><i class="fa-solid fa-check-circle"></i> Dashboard em tempo real</div>
                <div class="feat"><i class="fa-solid fa-check-circle"></i> Relatórios e exportações</div>
                <div class="feat"><i class="fa-solid fa-check-circle"></i> Acesso por perfil de utilizador</div>
            </div>
        </div>
        <div class="brand-pattern"></div>
    </div>

    <!-- Painel direito: formulário -->
    <div class="login-form-wrap">
        <div class="login-card">

            <div class="login-hd">
                <div class="login-avatar admin-av"><i class="fa-solid fa-shield-halved"></i></div>
                <h2>Painel Administrativo</h2>
                <p>Entre com as suas credenciais de administrador</p>
            </div>

            <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <?= e($error) ?>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check"></i>
                <?= e($success) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="" novalidate>
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                <div class="field">
                    <label for="email"><i class="fa-regular fa-envelope"></i> E-mail</label>
                    <input type="email" id="email" name="email"
                           value="<?= e($_POST['email'] ?? '') ?>"
                           placeholder="admin@escola.ao"
                           autocomplete="email" required>
                </div>

                <div class="field">
                    <label for="password"><i class="fa-solid fa-lock"></i> Palavra-passe</label>
                    <div class="pass-wrap">
                        <input type="password" id="password" name="password"
                               placeholder="••••••••"
                               autocomplete="current-password" required>
                        <button type="button" class="pass-toggle" onclick="togglePass(this)"
                                aria-label="Mostrar/ocultar senha">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    Entrar no Painel
                </button>
            </form>

            <div class="login-footer">
                <a href="<?= FUNC_URL ?>/auth/login.php" class="link-switch">
                    <i class="fa-solid fa-user"></i> Sou funcionário — entrar no meu dashboard
                </a>
            </div>

        </div>

        <!-- Rodapé -->
        <div class="login-page-foot">
            <span>© <?= date('Y') ?> <?= APP_NAME ?></span>
            <span>v<?= APP_VERSION ?></span>
        </div>
    </div>

</div>

<script>
function togglePass(btn) {
    const inp = btn.previousElementSibling;
    const ico = btn.querySelector('i');
    if (inp.type === 'password') {
        inp.type = 'text';
        ico.className = 'fa-regular fa-eye-slash';
    } else {
        inp.type = 'password';
        ico.className = 'fa-regular fa-eye';
    }
}
</script>
</body>
</html>
