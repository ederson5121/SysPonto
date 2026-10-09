<?php
/**
 * funcionario/auth/login.php — Login do Dashboard do Funcionário
 */
define('SYSPONTO_CONTEXT', 'func');
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/session.php';

if (isFuncLoggedIn()) {
    header('Location: ' . FUNC_URL . '/');
    exit;
}

$error = $success = '';
if (isset($_COOKIE['func_logout_msg'])) {
    $success = htmlspecialchars($_COOKIE['func_logout_msg']);
    setcookie('func_logout_msg', '', time() - 1, '/');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfVerify($_POST['csrf_token'] ?? '')) {
        $error = 'Token inválido. Recarregue a página.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';

        if (empty($email) || empty($pass)) {
            $error = 'Preencha o e-mail e a palavra-passe.';
        } else {
            try {
                $pdo  = db();
                $stmt = $pdo->prepare("
                    SELECT * FROM funcionarios
                    WHERE email = :email AND estado = 'activo'
                    LIMIT 1
                ");
                $stmt->execute([':email' => $email]);
                $func = $stmt->fetch();

                $autenticado = false;
                if ($func) {
                    if (password_verify($pass, $func['senha'])) {
                        $autenticado = true;
                    } elseif ($func['senha'] === md5($pass)) {
                        // Legado: migrar para bcrypt
                        $pdo->prepare("UPDATE funcionarios SET senha=:h WHERE id=:id")
                            ->execute([':h' => password_hash($pass, PASSWORD_BCRYPT, ['cost'=>12]), ':id' => $func['id']]);
                        $autenticado = true;
                    }
                }

                if ($autenticado) {
                    // Regenerar o ID de sessão no momento da autenticação
                    // (ver explicação em auth/login.php).
                    session_regenerate_id(true);
                    $_SESSION['func_last_regen'] = time();

                    $_SESSION['funcionario'] = [
                        'id'           => $func['id'],
                        'nome'         => $func['nome'],
                        'email'        => $func['email'],
                        'cargo'        => $func['cargo']         ?? 'Funcionário',
                        'departamento' => $func['departamento']  ?? '',
                        'foto'         => $func['foto']          ?? null,
                        'estado'       => $func['estado'],
                        'turno'        => $func['turno']         ?? '',
                        'telefone'     => $func['telefone']      ?? '',
                        'bi'           => $func['bi']            ?? '',
                        'data_admissao'=> $func['data_admissao'] ?? null,
                    ];
                    $_SESSION['func_last_activity'] = time();

                    logAccao('login', 'Login do funcionário', $func['id'], 'funcionario');

                    // ── Notificação admin: login do funcionário (novo) ──
                    try {
                        $chkT = $pdo->query("SHOW TABLES LIKE 'notificacoes_admin'")->fetchColumn();
                        if ($chkT) {
                            $nStmt = $pdo->prepare("
                                INSERT INTO notificacoes_admin
                                    (tipo, funcionario_id, funcionario_nome, titulo, mensagem)
                                VALUES ('login_func', :fid, :fn, :ti, :m)
                            ");
                            $nStmt->execute([
                                ':fid' => $func['id'],
                                ':fn'  => $func['nome'],
                                ':ti'  => $func['nome'] . ' fez login',
                                ':m'   => 'Login às ' . date('H:i') . ' de ' . date('d/m/Y') . '.',
                            ]);
                        }
                    } catch (Throwable) {}

                    $redirect = $_SESSION['redirect_after_login'] ?? FUNC_URL . '/';
                    unset($_SESSION['redirect_after_login']);
                    header('Location: ' . $redirect);
                    exit;
                } else {
                    $error = 'E-mail ou palavra-passe incorrectos.';
                    sleep(1);
                }
            } catch (PDOException $e) {
                $error = APP_DEBUG ? $e->getMessage() : 'Erro interno. Tente novamente.';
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
    <title>Acesso Funcionário — <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/icons/css/login.css">
</head>
<body>
<div class="login-page">

    <div class="login-brand func-brand">
        <div class="brand-content">
            <div class="brand-logo">
                <div class="brand-icon func-icon"><i class="fa-solid fa-person-walking"></i></div>
                <div class="brand-name">
                    <strong>Meu SysPonto</strong>
                    <span>Área do Funcionário</span>
                </div>
            </div>
            <div class="brand-tagline">
                <h1>Bem-vindo ao seu<br><em>Dashboard Pessoal</em></h1>
                <p>Consulte as suas presenças, faltas, horas trabalhadas e muito mais.</p>
            </div>
            <div class="brand-features">
                <div class="feat"><i class="fa-solid fa-check-circle"></i> Ver as suas presenças do mês</div>
                <div class="feat"><i class="fa-solid fa-check-circle"></i> Consultar faltas e justificações</div>
                <div class="feat"><i class="fa-solid fa-check-circle"></i> Histórico de horas trabalhadas</div>
                <div class="feat"><i class="fa-solid fa-check-circle"></i> Dados pessoais actualizados</div>
            </div>
        </div>
        <div class="brand-pattern"></div>
    </div>

    <div class="login-form-wrap">
        <div class="login-card">
            <div class="login-hd">
                <div class="login-avatar func-av"><i class="fa-solid fa-user"></i></div>
                <h2>Área do Funcionário</h2>
                <p>Entre com o e-mail e senha fornecidos pelo administrador</p>
            </div>

            <?php if ($error): ?>
            <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= e($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
            <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= e($success) ?></div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <div class="field">
                    <label for="email"><i class="fa-regular fa-envelope"></i> E-mail</label>
                    <input type="email" id="email" name="email"
                           value="<?= e($_POST['email'] ?? '') ?>"
                           placeholder="o.seu@email.ao" autocomplete="email" required>
                </div>
                <div class="field">
                    <label for="password"><i class="fa-solid fa-lock"></i> Palavra-passe</label>
                    <div class="pass-wrap">
                        <input type="password" id="password" name="password"
                               placeholder="••••••••" autocomplete="current-password" required>
                        <button type="button" class="pass-toggle" onclick="togglePass(this)">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn-login func-btn">
                    <i class="fa-solid fa-right-to-bracket"></i> Entrar
                </button>
            </form>

            <div class="login-footer">
                <a href="<?= APP_URL ?>/auth/login.php" class="link-switch">
                    <i class="fa-solid fa-shield-halved"></i> Sou administrador — aceder ao painel
                </a>
            </div>
        </div>
        <div class="login-page-foot">
            <span>© <?= date('Y') ?> <?= APP_NAME ?></span>
            <span>v<?= APP_VERSION ?></span>
        </div>
    </div>
</div>
<script>
function togglePass(btn) {
    const inp = btn.previousElementSibling;
    inp.type = inp.type === 'password' ? 'text' : 'password';
    btn.querySelector('i').className = inp.type === 'password' ? 'fa-regular fa-eye' : 'fa-regular fa-eye-slash';
}
</script>
</body>
</html>
