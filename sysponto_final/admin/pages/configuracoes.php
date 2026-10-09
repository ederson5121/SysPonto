<?php
/**
 * admin/pages/configuracoes.php — Configurações do Sistema
 */
requirePermission('*'); // Apenas super_admin
?>

<div class="page-section">

    <div class="card">
        <div class="card-hd">
            <div class="card-title"><i class="fa-solid fa-gear"></i> Configurações do Sistema</div>
        </div>
    </div>

    <!-- Informações do sistema -->
    <div class="dash-row">
        <div class="card">
            <div class="card-hd"><div class="card-title"><i class="fa-solid fa-circle-info"></i> Informação do Sistema</div></div>
            <div class="table-wrap">
                <table class="data-table">
                    <tbody>
                        <tr><td style="font-weight:600;width:200px">Sistema</td><td><?= APP_NAME ?></td></tr>
                        <tr><td style="font-weight:600">Versão</td><td>v<?= APP_VERSION ?></td></tr>
                        <tr><td style="font-weight:600">Ambiente</td><td>
                            <span class="badge <?= APP_ENV === 'production' ? 'badge-green' : 'badge-amber' ?>">
                                <?= ucfirst(APP_ENV) ?>
                            </span>
                        </td></tr>
                        <tr><td style="font-weight:600">PHP</td><td><?= phpversion() ?></td></tr>
                        <tr><td style="font-weight:600">Base de dados</td><td><?= DB_NAME ?> @ <?= DB_HOST ?></td></tr>
                        <tr><td style="font-weight:600">Charset</td><td><?= DB_CHARSET ?></td></tr>
                        <tr><td style="font-weight:600">Hora do servidor</td><td class="mono"><?= date('Y-m-d H:i:s') ?></td></tr>
                        <tr><td style="font-weight:600">Hora de atraso</td><td class="mono"><?= HORA_ATRASO ?></td></tr>
                        <tr><td style="font-weight:600">Hora de ausência</td><td class="mono"><?= HORA_AUSENCIA ?></td></tr>
                        <tr><td style="font-weight:600">Sessão (lifetime)</td><td><?= SESSION_LIFETIME / 3600 ?> horas</td></tr>
                        <tr><td style="font-weight:600">Upload máximo</td><td><?= UPLOAD_MAX_MB ?>MB</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card card-expand">
            <div class="card-hd"><div class="card-title"><i class="fa-solid fa-database"></i> Estatísticas da Base de Dados</div></div>
            <?php
            try {
                $pdo = db();
                $stats = [];
                $tabelas = ['funcionarios','utilizadores','presencas','faltas','departamentos','cargos','turnos','logs_sistema'];
                foreach ($tabelas as $tbl) {
                    try {
                        $stats[$tbl] = (int) $pdo->query("SELECT COUNT(*) FROM {$tbl}")->fetchColumn();
                    } catch (Exception) {
                        $stats[$tbl] = 0;
                    }
                }
            } catch (Exception) {
                $stats = [];
            }
            ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Tabela</th><th>Registos</th></tr></thead>
                    <tbody>
                    <?php foreach ($stats as $tbl => $cnt): ?>
                        <tr>
                            <td class="mono" style="font-size:13px"><?= $tbl ?></td>
                            <td><span class="badge badge-gray"><?= number_format($cnt) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Alterar palavra-passe do utilizador actual -->
    <div class="card" style="max-width:520px">
        <div class="card-hd"><div class="card-title"><i class="fa-solid fa-key"></i> Alterar Palavra-passe</div></div>
        <div style="padding:20px">
            <div class="field" style="margin-bottom:14px">
                <label class="field-label">Palavra-passe actual</label>
                <div class="pass-wrap">
                    <input type="password" id="cfgPassAtual" class="field-input" placeholder="••••••••">
                    <button type="button" class="pass-toggle" onclick="togglePassCfg('cfgPassAtual',this)">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>
            <div class="field" style="margin-bottom:14px">
                <label class="field-label">Nova palavra-passe</label>
                <div class="pass-wrap">
                    <input type="password" id="cfgPassNova" class="field-input" placeholder="Mínimo 8 caracteres">
                    <button type="button" class="pass-toggle" onclick="togglePassCfg('cfgPassNova',this)">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>
            <div class="field" style="margin-bottom:18px">
                <label class="field-label">Confirmar nova palavra-passe</label>
                <div class="pass-wrap">
                    <input type="password" id="cfgPassConfirm" class="field-input" placeholder="Repita a nova palavra-passe">
                    <button type="button" class="pass-toggle" onclick="togglePassCfg('cfgPassConfirm',this)">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>
            <button class="btn-primary" onclick="cfgAlterarPass()">
                <i class="fa-solid fa-floppy-disk"></i> Guardar nova palavra-passe
            </button>
        </div>
    </div>

    <!-- Aviso de segurança -->
    <div class="card" style="background:var(--amber-bg,rgba(245,158,11,.08));border-color:var(--amber,#f59e0b)22;max-width:600px">
        <div style="padding:16px 20px;display:flex;gap:14px;align-items:flex-start">
            <i class="fa-solid fa-triangle-exclamation" style="color:var(--amber,#f59e0b);font-size:18px;margin-top:2px"></i>
            <div>
                <div style="font-weight:600;margin-bottom:4px;font-size:14px">Recomendações de Segurança</div>
                <ul style="margin:0;padding-left:16px;font-size:13px;color:var(--text2);line-height:1.8">
                    <li>Altere a palavra-passe padrão <code>Admin@2025</code> imediatamente</li>
                    <li>Use palavras-passe com letras, números e símbolos</li>
                    <li>Reveja os logs do sistema regularmente</li>
                    <li>Desactive contas de utilizadores que já não precisam de acesso</li>
                    <li>Em produção, activer HTTPS e ajuste o <code>.htaccess</code></li>
                </ul>
            </div>
        </div>
    </div>

</div>

<script>
function togglePassCfg(inputId, btn) {
    const inp = document.getElementById(inputId);
    inp.type = inp.type === 'password' ? 'text' : 'password';
    btn.querySelector('i').className = inp.type === 'password' ? 'fa-regular fa-eye' : 'fa-regular fa-eye-slash';
}

async function cfgAlterarPass() {
    const atual    = document.getElementById('cfgPassAtual').value;
    const nova     = document.getElementById('cfgPassNova').value;
    const confirma = document.getElementById('cfgPassConfirm').value;

    if (!atual)  { AdminApp.toast('Insira a palavra-passe actual.', 'error'); return; }
    if (nova.length < 8) { AdminApp.toast('A nova palavra-passe deve ter pelo menos 8 caracteres.', 'error'); return; }
    if (nova !== confirma) { AdminApp.toast('As palavras-passe não coincidem.', 'error'); return; }

    const { ok, data } = await api(`${window.SYS.apiUrl}/auth/alterar_pass.php`, {
        method: 'POST',
        body: JSON.stringify({ atual, nova }),
    });

    if (ok && data.success) {
        AdminApp.toast('Palavra-passe alterada com sucesso!', 'success');
        document.getElementById('cfgPassAtual').value = '';
        document.getElementById('cfgPassNova').value = '';
        document.getElementById('cfgPassConfirm').value = '';
    } else {
        AdminApp.toast(data.message || 'Erro ao alterar a palavra-passe.', 'error');
    }
}
</script>
