<?php
/**
 * tools/reset_senha.php — Ferramenta de Reset de Senha
 * =====================================================
 * APENAS PARA USO EM DESENVOLVIMENTO / INSTALAÇÃO INICIAL
 *
 * Aceder em: http://localhost/sysponto/tools/reset_senha.php
 *
 * ⚠️  APAGAR ESTE FICHEIRO APÓS DEFINIR AS SENHAS EM PRODUÇÃO!
 */

// Bloquear em produção
define('SYSPONTO_CONTEXT', 'admin');
require_once __DIR__ . '/../config/database.php';

if (APP_ENV === 'production') {
    http_response_code(404);
    echo 'Not found.';
    exit;
}

// Reforço de segurança: mesmo que APP_ENV não esteja correctamente
// definido como 'production' no servidor (ex.: variável de ambiente
// esquecida numa hospedagem partilhada), esta ferramenta só responde
// a pedidos vindos do próprio servidor (localhost). Isto evita que a
// reposição de senhas fique acessível publicamente por engano.
$__clientIp = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($__clientIp, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Acesso negado. Esta ferramenta só pode ser usada localmente no servidor.');
}

$mensagem = '';
$tipo_msg = '';

// ── Processar acção ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao  = $_POST['acao']  ?? '';
    $email = trim($_POST['email']  ?? '');
    $nova  = $_POST['nova_senha']  ?? '';
    $tabela = $_POST['tabela'] ?? 'utilizadores';

    if (empty($email) || empty($nova)) {
        $mensagem = 'Preencha todos os campos.';
        $tipo_msg = 'error';
    } elseif (strlen($nova) < 6) {
        $mensagem = 'A senha deve ter pelo menos 6 caracteres.';
        $tipo_msg = 'error';
    } else {
        try {
            $pdo  = db();
            $hash = password_hash($nova, PASSWORD_BCRYPT, ['cost' => 12]);

            if ($tabela === 'utilizadores') {
                // Admin
                $s = $pdo->prepare("SELECT id, nome FROM utilizadores WHERE email = :e LIMIT 1");
                $s->execute([':e' => $email]);
                $user = $s->fetch();
                if (!$user) {
                    $mensagem = "Nenhum utilizador admin encontrado com o e-mail: {$email}";
                    $tipo_msg = 'error';
                } else {
                    $pdo->prepare("UPDATE utilizadores SET password_hash = :h WHERE email = :e")
                        ->execute([':h' => $hash, ':e' => $email]);
                    $mensagem = "✅ Senha do admin '{$user['nome']}' actualizada com sucesso!";
                    $tipo_msg = 'success';
                }
            } else {
                // Funcionário
                $s = $pdo->prepare("SELECT id, nome FROM funcionarios WHERE email = :e LIMIT 1");
                $s->execute([':e' => $email]);
                $user = $s->fetch();
                if (!$user) {
                    $mensagem = "Nenhum funcionário encontrado com o e-mail: {$email}";
                    $tipo_msg = 'error';
                } else {
                    $pdo->prepare("UPDATE funcionarios SET senha = :h WHERE email = :e")
                        ->execute([':h' => $hash, ':e' => $email]);
                    $mensagem = "✅ Senha do funcionário '{$user['nome']}' actualizada com sucesso!";
                    $tipo_msg = 'success';
                }
            }
        } catch (PDOException $e) {
            $mensagem = 'Erro de base de dados: ' . $e->getMessage();
            $tipo_msg = 'error';
        }
    }
}

// ── Listar utilizadores existentes ──────────────────────────────
$admins = $funcionarios = [];
try {
    $pdo = db();
    $admins      = $pdo->query("SELECT id, nome, email, perfil, estado FROM utilizadores ORDER BY nome")->fetchAll();
    $funcionarios = $pdo->query("SELECT id, nome, email, estado FROM funcionarios ORDER BY nome")->fetchAll();
} catch (PDOException $e) {
    // BD pode não estar criada ainda
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset de Senha — SysPonto Tools</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #0f172a; color: #e2e8f0; min-height: 100vh; padding: 40px 20px; }
        .container { max-width: 740px; margin: 0 auto; }
        h1 { font-size: 22px; font-weight: 700; margin-bottom: 6px; color: #f8fafc; }
        .subtitle { color: #94a3b8; font-size: 13px; margin-bottom: 28px; }
        .warning { background: rgba(245,158,11,.12); border: 1px solid rgba(245,158,11,.4); border-radius: 10px; padding: 14px 18px; margin-bottom: 24px; font-size: 13px; color: #fbbf24; display: flex; gap: 10px; align-items: flex-start; }
        .card { background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 24px; margin-bottom: 24px; }
        .card h2 { font-size: 15px; font-weight: 600; margin-bottom: 18px; color: #f1f5f9; }
        label { display: block; font-size: 12px; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 6px; }
        input, select { width: 100%; padding: 10px 13px; background: #0f172a; border: 1px solid #334155; border-radius: 8px; color: #f1f5f9; font-size: 14px; margin-bottom: 14px; outline: none; }
        input:focus, select:focus { border-color: #3b82f6; }
        .row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        button { width: 100%; padding: 11px; background: #3b82f6; color: #fff; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; margin-top: 4px; }
        button:hover { background: #2563eb; }
        .alert { padding: 13px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
        .alert.success { background: rgba(34,197,94,.12); border: 1px solid rgba(34,197,94,.3); color: #86efac; }
        .alert.error   { background: rgba(239,68,68,.12);  border: 1px solid rgba(239,68,68,.3);  color: #fca5a5; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { text-align: left; padding: 8px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #64748b; border-bottom: 1px solid #334155; }
        td { padding: 9px 12px; border-bottom: 1px solid #1e293b; color: #cbd5e1; }
        tr:hover td { background: rgba(255,255,255,.02); }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .badge-green  { background: rgba(34,197,94,.15);  color: #4ade80; }
        .badge-red    { background: rgba(239,68,68,.15);  color: #f87171; }
        .badge-purple { background: rgba(168,85,247,.15); color: #c084fc; }
        .badge-blue   { background: rgba(59,130,246,.15); color: #93c5fd; }
        .badge-gray   { background: rgba(100,116,139,.2); color: #94a3b8; }
        .sql-box { background: #0f172a; border: 1px solid #334155; border-radius: 8px; padding: 14px; font-family: monospace; font-size: 12px; color: #a5f3fc; margin-top: 12px; word-break: break-all; }
        .tabs { display: flex; gap: 8px; margin-bottom: 16px; }
        .tab-btn { padding: 7px 16px; border-radius: 8px; border: 1px solid #334155; background: transparent; color: #94a3b8; font-size: 13px; cursor: pointer; }
        .tab-btn.active { background: #3b82f6; border-color: #3b82f6; color: #fff; }
    </style>
</head>
<body>
<div class="container">

    <h1>🔧 SysPonto — Reset de Senha</h1>
    <p class="subtitle">Ferramenta de diagnóstico e recuperação de acesso · Ambiente: <strong><?= APP_ENV ?></strong></p>

    <div class="warning">
        ⚠️ <span>Esta ferramenta só funciona no ambiente de desenvolvimento. <strong>Apague o ficheiro <code>tools/reset_senha.php</code> após o primeiro login!</strong></span>
    </div>

    <?php if ($mensagem): ?>
    <div class="alert <?= $tipo_msg ?>">
        <?= htmlspecialchars($mensagem) ?>
    </div>
    <?php endif; ?>

    <!-- Formulário de reset -->
    <div class="card">
        <h2>🔑 Definir nova senha</h2>

        <form method="POST">
            <div class="tabs">
                <button type="button" class="tab-btn active" onclick="setTabela('utilizadores',this)">👤 Admin</button>
                <button type="button" class="tab-btn" onclick="setTabela('funcionarios',this)">👷 Funcionário</button>
            </div>
            <input type="hidden" name="acao" value="reset">
            <input type="hidden" name="tabela" id="tabelaInput" value="utilizadores">

            <div class="row">
                <div>
                    <label>E-mail</label>
                    <input type="email" name="email" placeholder="admin@escola.ao" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
                <div>
                    <label>Nova senha</label>
                    <input type="text" name="nova_senha" placeholder="mínimo 6 caracteres" required>
                </div>
            </div>
            <button type="submit">Actualizar Senha</button>
        </form>
    </div>

    <!-- Gerar hash manual -->
    <div class="card">
        <h2>🔐 Gerar hash de senha</h2>
        <p style="font-size:13px;color:#94a3b8;margin-bottom:14px">Útil para actualizar manualmente no MySQL.</p>
        <div class="row">
            <div>
                <label>Senha</label>
                <input type="text" id="senhaInput" placeholder="ex: Admin@2025">
            </div>
            <div>
                <label>Custo bcrypt</label>
                <select id="custoInput">
                    <option value="10">10 (rápido)</option>
                    <option value="12" selected>12 (recomendado)</option>
                </select>
            </div>
        </div>
        <button type="button" onclick="gerarHash()">Gerar Hash</button>
        <div id="hashResult" style="display:none">
            <div class="sql-box" id="hashOutput"></div>
            <p style="font-size:12px;color:#64748b;margin-top:8px">Copie e use no MySQL: <code>UPDATE utilizadores SET password_hash = '...' WHERE email = 'admin@escola.ao';</code></p>
        </div>
    </div>

    <!-- Lista de admins -->
    <?php if (!empty($admins)): ?>
    <div class="card">
        <h2>👤 Utilizadores Admin (<?= count($admins) ?>)</h2>
        <table>
            <thead><tr><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Estado</th></tr></thead>
            <tbody>
            <?php foreach ($admins as $u):
                $pCls = ['super_admin'=>'badge-red','admin'=>'badge-purple','rh'=>'badge-blue','viewer'=>'badge-gray'][$u['perfil']] ?? 'badge-gray';
            ?>
            <tr>
                <td><?= htmlspecialchars($u['nome']) ?></td>
                <td style="font-family:monospace"><?= htmlspecialchars($u['email']) ?></td>
                <td><span class="badge <?= $pCls ?>"><?= htmlspecialchars($u['perfil']) ?></span></td>
                <td><span class="badge <?= $u['estado']==='activo'?'badge-green':'badge-red' ?>"><?= htmlspecialchars($u['estado']) ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <!-- Lista de funcionários -->
    <?php if (!empty($funcionarios)): ?>
    <div class="card">
        <h2>👷 Funcionários com acesso (<?= count($funcionarios) ?>)</h2>
        <table>
            <thead><tr><th>Nome</th><th>E-mail</th><th>Estado</th></tr></thead>
            <tbody>
            <?php foreach ($funcionarios as $f): ?>
            <tr>
                <td><?= htmlspecialchars($f['nome']) ?></td>
                <td style="font-family:monospace"><?= htmlspecialchars($f['email']) ?></td>
                <td><span class="badge <?= $f['estado']==='activo'?'badge-green':'badge-red' ?>"><?= htmlspecialchars($f['estado']) ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <p style="font-size:12px;color:#475569;text-align:center;margin-top:20px">
        SysPonto Tools · Apenas desenvolvimento · Remova este ficheiro em produção
    </p>
</div>

<script>
function setTabela(val, btn) {
    document.getElementById('tabelaInput').value = val;
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
}

async function gerarHash() {
    const senha = document.getElementById('senhaInput').value;
    if (!senha) { alert('Insira uma senha.'); return; }
    // Gerar hash via API do próprio sistema
    const r = document.getElementById('hashResult');
    const o = document.getElementById('hashOutput');
    o.textContent = 'A gerar…';
    r.style.display = '';
    try {
        const resp = await fetch('gen_hash.php?senha=' + encodeURIComponent(senha));
        const data = await resp.json();
        if (data.hash) {
            o.textContent = data.hash;
        } else {
            o.textContent = 'Erro: ' + (data.error || 'desconhecido');
        }
    } catch(e) {
        o.textContent = 'Erro de ligação.';
    }
}
</script>
</body>
</html>
