<?php
/**
 * admin/pages/logs.php — Logs do Sistema (Auditoria)
 */
requirePermission('logs.view');
$logs = [];
$filtActor = $_GET['actor'] ?? '';
$filtAccao = $_GET['accao'] ?? '';
try {
    $pdo = db();
    $where = []; $params = [];
    if ($filtActor && in_array($filtActor, ['admin','funcionario','sistema'], true)) {
        $where[] = 'l.tipo_actor = :ta'; $params[':ta'] = $filtActor;
    }
    if ($filtAccao) {
        $where[] = 'l.accao LIKE :ac'; $params[':ac'] = '%' . $filtAccao . '%';
    }
    $sql = $where ? implode(' AND ', $where) : '1=1';
    $stmt = $pdo->prepare("
        SELECT l.*, COALESCE(u.nome, f.nome, 'Sistema') AS actor_nome
        FROM logs_sistema l
        LEFT JOIN utilizadores u ON l.utilizador_id  = u.id
        LEFT JOIN funcionarios  f ON l.funcionario_id = f.id
        WHERE {$sql}
        ORDER BY l.criado_em DESC LIMIT 100
    ");
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
} catch (PDOException $e) { if (APP_DEBUG) error_log($e->getMessage()); }
function actorBadge(string $t): string {
    return match ($t) {
        'admin'       => '<span class="badge badge-purple">Admin</span>',
        'funcionario' => '<span class="badge badge-blue">Funcionário</span>',
        default       => '<span class="badge badge-gray">Sistema</span>',
    };
}
?>
<div class="page-section">
    <div class="card">
        <div class="card-hd">
            <div class="card-title"><i class="fa-solid fa-terminal"></i> Logs do Sistema</div>
            <form method="GET" style="display:flex;gap:8px;">
                <input type="hidden" name="page" value="logs">
                <select name="actor" class="filter-select" onchange="this.form.submit()">
                    <option value="">Todos os actores</option>
                    <option value="admin"       <?= $filtActor==='admin'       ?'selected':'' ?>>Admin</option>
                    <option value="funcionario" <?= $filtActor==='funcionario' ?'selected':'' ?>>Funcionário</option>
                    <option value="sistema"     <?= $filtActor==='sistema'     ?'selected':'' ?>>Sistema</option>
                </select>
                <input type="text" name="accao" value="<?= e($filtAccao) ?>" placeholder="Filtrar acção..." class="filter-search" style="max-width:180px">
                <button type="submit" class="btn-secondary"><i class="fa-solid fa-filter"></i></button>
                <?php if ($filtActor || $filtAccao): ?>
                <a href="?page=logs" class="btn-ghost"><i class="fa-solid fa-xmark"></i></a>
                <?php endif; ?>
            </form>
        </div>
    </div>
    <div class="card">
        <?php if (empty($logs)): ?>
        <div class="empty-state"><i class="fa-solid fa-terminal"></i><h3>Sem logs registados</h3></div>
        <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Data/Hora</th><th>Actor</th><th>Tipo</th><th>Acção</th><th>Descrição</th><th>IP</th></tr></thead>
                <tbody>
                <?php foreach ($logs as $l): ?>
                <tr>
                    <td class="mono small"><?= date('d/m H:i:s', strtotime($l['criado_em'])) ?></td>
                    <td><?= e($l['actor_nome']) ?></td>
                    <td><?= actorBadge($l['tipo_actor']) ?></td>
                    <td><code class="tag-code"><?= e($l['accao']) ?></code></td>
                    <td class="small"><?= e(mb_strimwidth($l['descricao'] ?? '—', 0, 60, '…')) ?></td>
                    <td class="mono small text-muted"><?= e($l['ip'] ?: '—') ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
