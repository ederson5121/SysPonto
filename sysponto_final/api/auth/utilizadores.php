<?php
/**
 * api/auth/utilizadores.php — API de Gestão de Utilizadores Admin
 * GET / POST / PUT?id=N / DELETE?id=N
 * Apenas super_admin pode gerir utilizadores.
 */
define('SYSPONTO_CONTEXT', 'admin');
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/session.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (!isLoggedIn()) jsonResponse(['success' => false, 'message' => 'Não autenticado.'], 401);
requirePermission('*'); // Apenas super_admin

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!csrfVerify($csrfToken)) {
        jsonResponse(['success' => false, 'message' => 'Token de segurança inválido.'], 403);
    }
}

function jOk(array $d, int $s = 200): void   { jsonResponse($d, $s); }
function jErr(string $m, int $s = 400): void { jsonResponse(['success' => false, 'message' => $m], $s); }
function getBody(): array { $d = json_decode(file_get_contents('php://input'), true); return is_array($d) ? $d : []; }

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int) $_GET['id'] : null;

try {
    $pdo = db();

    if ($method === 'GET') {
        $users = $pdo->query("SELECT id, nome, email, cargo, perfil, estado, ultimo_acesso FROM utilizadores ORDER BY nome")->fetchAll();
        jOk(['success' => true, 'data' => $users]);
    }

    if ($method === 'POST') {
        $b     = getBody();
        $nome  = trim($b['nome']  ?? '');
        $email = trim($b['email'] ?? '');
        $pass  = $b['password']   ?? '';

        if (!$nome)  jErr('Nome obrigatório.');
        if (!$email) jErr('E-mail obrigatório.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jErr('E-mail inválido.');
        if (strlen($pass) < 8) jErr('A palavra-passe deve ter pelo menos 8 caracteres.');

        // Verificar email único
        $s = $pdo->prepare("SELECT id FROM utilizadores WHERE email=:e LIMIT 1");
        $s->execute([':e' => $email]);
        if ($s->fetch()) jErr('Este e-mail já está registado.');

        $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
        $ins  = $pdo->prepare("INSERT INTO utilizadores (nome, email, password_hash, cargo, perfil, estado) VALUES (:n,:e,:h,:c,:p,:s)");
        $ins->execute([':n' => $nome, ':e' => $email, ':h' => $hash, ':c' => $b['cargo'] ?? 'Administrador', ':p' => $b['perfil'] ?? 'viewer', ':s' => $b['estado'] ?? 'activo']);

        logAccao('criar_utilizador', "Utilizador '{$nome}' criado");
        jOk(['success' => true, 'message' => "Utilizador '{$nome}' criado com sucesso.", 'id' => (int) $pdo->lastInsertId()], 201);
    }

    if ($method === 'PUT' && $id) {
        // Não permitir editar a si próprio via esta API (para prevenir lock-out acidental)
        $b     = getBody();
        $nome  = trim($b['nome']  ?? '');
        $email = trim($b['email'] ?? '');

        if (!$nome)  jErr('Nome obrigatório.');
        if (!$email) jErr('E-mail obrigatório.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jErr('E-mail inválido.');

        // Verificar email único (excluindo o utilizador actual)
        $s = $pdo->prepare("SELECT id FROM utilizadores WHERE email=:e AND id != :id LIMIT 1");
        $s->execute([':e' => $email, ':id' => $id]);
        if ($s->fetch()) jErr('Este e-mail já está em uso por outro utilizador.');

        $fields = "nome=:n, email=:e, cargo=:c, perfil=:p, estado=:s";
        $params = [':n' => $nome, ':e' => $email, ':c' => $b['cargo'] ?? 'Administrador', ':p' => $b['perfil'] ?? 'viewer', ':s' => $b['estado'] ?? 'activo', ':id' => $id];

        if (!empty($b['password'])) {
            if (strlen($b['password']) < 8) jErr('A nova palavra-passe deve ter pelo menos 8 caracteres.');
            $fields .= ', password_hash=:h';
            $params[':h'] = password_hash($b['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        }

        $pdo->prepare("UPDATE utilizadores SET {$fields} WHERE id=:id")->execute($params);
        logAccao('editar_utilizador', "Utilizador '{$nome}' actualizado");
        jOk(['success' => true, 'message' => 'Utilizador actualizado com sucesso.']);
    }

    if ($method === 'DELETE' && $id) {
        // Não permitir eliminar a si próprio
        if ($id === (int) currentUserField('id')) {
            jErr('Não pode desactivar a sua própria conta.', 403);
        }
        $pdo->prepare("UPDATE utilizadores SET estado='inactivo' WHERE id=:id")->execute([':id' => $id]);
        logAccao('desactivar_utilizador', "Utilizador ID {$id} desactivado");
        jOk(['success' => true, 'message' => 'Utilizador desactivado.']);
    }

    jErr('Método não suportado.', 405);

} catch (PDOException $e) {
    error_log('API Utilizadores: ' . $e->getMessage());
    jErr(APP_DEBUG ? $e->getMessage() : 'Erro interno.');
}
