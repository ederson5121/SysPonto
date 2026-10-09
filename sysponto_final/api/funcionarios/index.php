<?php
/**
 * ╔══════════════════════════════════════════════════════════════╗
 *  api/funcionarios/index.php — REST API de Funcionários
 *  SysPonto v3 — CRUD Completo + Upload de Foto + Hash Senha
 *
 *  GET    ?id=N       → obter um funcionário
 *  GET    (sem id)    → listar (com paginação e filtros)
 *  POST   multipart   → criar novo funcionário
 *  PUT    ?id=N       → actualizar funcionário
 *  DELETE ?id=N       → desactivar (soft-delete)
 * ╚══════════════════════════════════════════════════════════════╝
 */
define('SYSPONTO_CONTEXT', 'admin');
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../core/session.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Autenticação obrigatória
if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Não autenticado.'], 401);
}

// Validação CSRF para operações de escrita (POST, PUT, DELETE)
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!csrfVerify($csrfToken)) {
        jsonResponse(['success' => false, 'message' => 'Token de segurança inválido. Recarregue a página.'], 403);
    }
}

// ── Helpers locais ────────────────────────────────────────────────
function jOk(array $d, int $s = 200): void   { jsonResponse($d, $s); }
function jErr(string $m, int $s = 400): void { jsonResponse(['success' => false, 'message' => $m], $s); }
// Nota: apenas trim() — NÃO fazer htmlspecialchars() aqui. Os dados devem
// ser guardados em bruto na BD; o escape para HTML acontece à saída, com
// e() (PHP) ou _esc()/esc() (JS), que já são usados em todos os pontos
// onde estes campos são exibidos. Escapar aqui também causava
// duplo-escape (ex.: apóstrofos a aparecerem como "&#039;" no ecrã).
function limpar(mixed $v): string            { return trim((string) $v); }
function getBody(): array {
    $raw = file_get_contents('php://input');
    $d   = json_decode($raw, true);
    return is_array($d) ? $d : [];
}

/**
 * Processa upload de foto.
 * Retorna nome do ficheiro ou null em caso de erro/ausência.
 */
function processarFoto(?array $file): ?string
{
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) jErr('Erro no upload da foto (código ' . $file['error'] . ').');

    $maxBytes = UPLOAD_MAX_MB * 1024 * 1024;
    if ($file['size'] > $maxBytes) jErr('Foto demasiado grande. Máximo ' . UPLOAD_MAX_MB . 'MB.');

    // Validar tipo MIME real (não confiar na extensão)
    $mime = mime_content_type($file['tmp_name']);
    if (!in_array($mime, ['image/jpeg','image/png','image/webp','image/gif'], true)) {
        jErr('Formato de imagem inválido. Use JPG, PNG ou WEBP.');
    }

    $ext = match ($mime) {
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
        default      => 'jpg',
    };

    // Criar directório se não existir
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $filename = 'func_' . uniqid() . '_' . time() . '.' . $ext;
    $dest     = UPLOAD_DIR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        jErr('Falha ao guardar a foto. Verifique permissões da pasta uploads/fotos/.');
    }

    return $filename;
}

// ── Router ────────────────────────────────────────────────────────
$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int) $_GET['id'] : null;

try {
    $pdo = db();

    // ══ GET: listar ou obter um ═════════════════════════════════
    if ($method === 'GET') {

        // Obter um funcionário específico
        if ($id) {
            $s = $pdo->prepare("
                SELECT f.*,
                       d.nome AS dept_nome,
                       c.nome AS cargo_nome,
                       t.nome AS turno_nome,
                       t.hora_inicio AS turno_inicio,
                       t.hora_fim    AS turno_fim
                FROM funcionarios f
                LEFT JOIN departamentos d ON f.departamento_id = d.id
                LEFT JOIN cargos        c ON f.cargo_id        = c.id
                LEFT JOIN turnos        t ON f.turno_id        = t.id
                WHERE f.id = :id
                LIMIT 1
            ");
            $s->execute([':id' => $id]);
            $func = $s->fetch();

            if (!$func) jErr('Funcionário não encontrado.', 404);

            // Não expor senha na resposta
            unset($func['senha']);

            // Adicionar URL da foto
            $func['foto_url'] = $func['foto'] ? UPLOAD_URL . $func['foto'] : null;

            // Últimas 10 presenças
            $pStmt = $pdo->prepare("
                SELECT data, hora_entrada, hora_saida, estado, observacoes
                FROM presencas
                WHERE funcionario_id = :id
                ORDER BY data DESC
                LIMIT 10
            ");
            $pStmt->execute([':id' => $id]);
            $func['presencas_recentes'] = $pStmt->fetchAll();

            jOk(['success' => true, 'data' => $func]);
        }

        // Listar com paginação e filtros
        $search   = trim($_GET['search'] ?? '');
        $dept     = (int) ($_GET['dept']   ?? 0);
        $estado   = trim($_GET['estado']   ?? '');
        $limit    = min(100, max(1, (int) ($_GET['limit']  ?? 15)));
        $offset   = max(0, (int) ($_GET['offset'] ?? 0));

        $where  = ['1=1'];
        $params = [];

        if ($search) {
            $where[]      = '(f.nome LIKE :s OR f.email LIKE :s OR f.bi LIKE :s OR f.cargo LIKE :s)';
            $params[':s'] = '%' . $search . '%';
        }
        if ($dept > 0) {
            $where[]         = 'f.departamento_id = :dept';
            $params[':dept'] = $dept;
        }
        if (in_array($estado, ['activo','inactivo','licenca','ferias'], true)) {
            $where[]           = 'f.estado = :estado';
            $params[':estado'] = $estado;
        }

        $sql = implode(' AND ', $where);

        $cnt = $pdo->prepare("SELECT COUNT(*) FROM funcionarios f WHERE {$sql}");
        $cnt->execute($params);
        $total = (int) $cnt->fetchColumn();

        $params[':limit']  = $limit;
        $params[':offset'] = $offset;

        $stmt = $pdo->prepare("
            SELECT f.id, f.nome, f.email, f.telefone, f.bi,
                   f.cargo, f.departamento, f.turno, f.estado,
                   f.data_admissao, f.foto, f.criado_em,
                   d.nome AS dept_nome
            FROM funcionarios f
            LEFT JOIN departamentos d ON f.departamento_id = d.id
            WHERE {$sql}
            ORDER BY f.nome ASC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->execute($params);
        $lista = $stmt->fetchAll();

        // Adicionar URL da foto em cada item
        foreach ($lista as &$item) {
            $item['foto_url'] = $item['foto'] ? UPLOAD_URL . $item['foto'] : null;
        }
        unset($item);

        jOk(['success' => true, 'data' => $lista, 'total' => $total]);
    }

    // ══ POST: criar ═════════════════════════════════════════════
    if ($method === 'POST') {
        requirePermission('funcionarios.create');

        // Dados do formulário multipart
        $nome          = limpar($_POST['nome']          ?? '');
        $email         = limpar($_POST['email']         ?? '');
        $telefone      = limpar($_POST['telefone']      ?? '');
        $bi            = limpar($_POST['bi']            ?? '');
        $deptId        = (int) ($_POST['departamento_id'] ?? 0) ?: null;
        $cargo         = limpar($_POST['cargo']         ?? '');
        $turnoId       = (int) ($_POST['turno_id']      ?? 0) ?: null;
        $dataAdmissao  = limpar($_POST['data_admissao'] ?? '');
        $senha         = $_POST['senha']                ?? '';
        $estado        = limpar($_POST['estado']        ?? 'activo');
        $tipoUsuario   = limpar($_POST['tipo_usuario']  ?? 'funcionario');

        // ── Validações ───────────────────────────────────────
        if (empty($nome))  jErr('O nome é obrigatório.');
        if (!in_array($estado, ['activo','inactivo','licenca','ferias'], true))
            jErr('Estado inválido.');
        if (!in_array($tipoUsuario, ['funcionario','supervisor','gestor'], true))
            jErr('Tipo de utilizador inválido.');
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL))
            jErr('E-mail inválido.');
        if (!empty($senha) && strlen($senha) < 6)
            jErr('A senha deve ter pelo menos 6 caracteres.');
        if (empty($senha))
            jErr('A senha é obrigatória para novos funcionários.');

        // ── Verificar duplicados ─────────────────────────────
        if (!empty($email)) {
            $chk = $pdo->prepare("SELECT id FROM funcionarios WHERE email = :e LIMIT 1");
            $chk->execute([':e' => $email]);
            if ($chk->fetch()) jErr('Este e-mail já está registado.');
        }
        if (!empty($bi)) {
            $chk = $pdo->prepare("SELECT id FROM funcionarios WHERE bi = :b LIMIT 1");
            $chk->execute([':b' => $bi]);
            if ($chk->fetch()) jErr('Este BI já está registado.');
        }

        // ── Processar foto ───────────────────────────────────
        $fotoFile = $_FILES['foto'] ?? null;
        $fotoNome = processarFoto($fotoFile);

        // ── Buscar nomes dos relacionamentos para cache ──────
        $deptNome  = '';
        $turnoNome = '';
        if ($deptId) {
            $r = $pdo->prepare("SELECT nome FROM departamentos WHERE id = :id");
            $r->execute([':id' => $deptId]);
            $deptNome = $r->fetchColumn() ?: '';
        }
        if ($turnoId) {
            $r = $pdo->prepare("SELECT nome FROM turnos WHERE id = :id");
            $r->execute([':id' => $turnoId]);
            $turnoNome = $r->fetchColumn() ?: '';
        }

        // ── Hash da senha ────────────────────────────────────
        $senhaHash = password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12]);

        // ── Inserir ──────────────────────────────────────────
        $ins = $pdo->prepare("
            INSERT INTO funcionarios
                (nome, email, telefone, bi, departamento, departamento_id,
                 cargo, cargo_id, turno, turno_id, data_admissao,
                 senha, foto, tipo_usuario, estado, criado_por, criado_em)
            VALUES
                (:nome, :email, :tel, :bi, :dept, :dept_id,
                 :cargo, NULL, :turno, :turno_id, :admissao,
                 :senha, :foto, :tipo, :estado, :criador, NOW())
        ");
        $ins->execute([
            ':nome'     => $nome,
            ':email'    => $email ?: null,
            ':tel'      => $telefone ?: null,
            ':bi'       => $bi ?: null,
            ':dept'     => $deptNome,
            ':dept_id'  => $deptId,
            ':cargo'    => $cargo ?: null,
            ':turno'    => $turnoNome,
            ':turno_id' => $turnoId,
            ':admissao' => $dataAdmissao ?: null,
            ':senha'    => $senhaHash,
            ':foto'     => $fotoNome,
            ':tipo'     => $tipoUsuario,
            ':estado'   => $estado,
            ':criador'  => currentUserField('id'),
        ]);

        $novoId = (int) $pdo->lastInsertId();

        // Actualizar contador do departamento
        if ($deptId) {
            $pdo->prepare(
                "UPDATE departamentos SET total_funcionarios = (SELECT COUNT(*) FROM funcionarios WHERE departamento_id = :d AND estado = 'activo') WHERE id = :d"
            )->execute([':d' => $deptId]);
        }

        // Log
        logAccao('criar_func', "Funcionário '{$nome}' cadastrado", $novoId, 'admin');

        // ── Notificação: novo funcionário (novo) ──────────────────
        try {
            $chkN = $pdo->query("SHOW TABLES LIKE 'notificacoes_admin'")->fetchColumn();
            if ($chkN) {
                $nStmt = $pdo->prepare("
                    INSERT INTO notificacoes_admin
                        (tipo, funcionario_id, funcionario_nome, titulo, mensagem)
                    VALUES ('novo_funcionario', :fid, :fn, :ti, :m)
                ");
                $nStmt->execute([
                    ':fid' => $novoId,
                    ':fn'  => $nome,
                    ':ti'  => "Novo funcionário cadastrado: {$nome}",
                    ':m'   => 'Cadastrado às ' . date('H:i') . ' de ' . date('d/m/Y') . '.',
                ]);
            }
        } catch (Throwable) {}

        jOk(['success' => true, 'message' => "Funcionário {$nome} cadastrado com sucesso.", 'id' => $novoId], 201);
    }

    // ══ PUT: actualizar ══════════════════════════════════════════
    if ($method === 'PUT') {
        if (!$id) jErr('ID não fornecido.');
        requirePermission('funcionarios.edit');

        // PUT com FormData vem como multipart — precisamos de parse manual
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (str_contains($contentType, 'multipart/form-data')) {
            // Dados vêm via $_POST e $_FILES
            $data = $_POST;
            $file = $_FILES['foto'] ?? null;
        } else {
            $data = getBody();
            $file = null;
        }

        // Verificar se funcionário existe
        $check = $pdo->prepare("SELECT * FROM funcionarios WHERE id = :id LIMIT 1");
        $check->execute([':id' => $id]);
        $funcExistente = $check->fetch();
        if (!$funcExistente) jErr('Funcionário não encontrado.', 404);

        $nome         = limpar($data['nome']          ?? $funcExistente['nome']);
        $email        = limpar($data['email']         ?? $funcExistente['email'] ?? '');
        $telefone     = limpar($data['telefone']      ?? $funcExistente['telefone'] ?? '');
        $bi           = limpar($data['bi']            ?? $funcExistente['bi'] ?? '');
        $deptId       = (int) ($data['departamento_id'] ?? $funcExistente['departamento_id'] ?? 0) ?: null;
        $cargo        = limpar($data['cargo']         ?? $funcExistente['cargo'] ?? '');
        $turnoId      = (int) ($data['turno_id']      ?? $funcExistente['turno_id'] ?? 0) ?: null;
        $dataAdmissao = limpar($data['data_admissao'] ?? $funcExistente['data_admissao'] ?? '');
        $senha        = $data['senha'] ?? '';
        $estado       = limpar($data['estado']        ?? $funcExistente['estado']);
        $tipoUsuario  = limpar($data['tipo_usuario']  ?? $funcExistente['tipo_usuario']);

        // Validações
        if (empty($nome)) jErr('O nome é obrigatório.');
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) jErr('E-mail inválido.');
        if (!empty($senha) && strlen($senha) < 6) jErr('A senha deve ter pelo menos 6 caracteres.');

        // Duplicados (excluindo o próprio registo)
        if (!empty($email)) {
            $chk = $pdo->prepare("SELECT id FROM funcionarios WHERE email = :e AND id != :id LIMIT 1");
            $chk->execute([':e' => $email, ':id' => $id]);
            if ($chk->fetch()) jErr('Este e-mail já está registado noutro funcionário.');
        }
        if (!empty($bi)) {
            $chk = $pdo->prepare("SELECT id FROM funcionarios WHERE bi = :b AND id != :id LIMIT 1");
            $chk->execute([':b' => $bi, ':id' => $id]);
            if ($chk->fetch()) jErr('Este BI já está registado noutro funcionário.');
        }

        // Processar nova foto (se fornecida)
        $fotoNome = $funcExistente['foto'];
        if ($file) {
            $novaFoto = processarFoto($file);
            if ($novaFoto) {
                // Apagar foto anterior
                if ($fotoNome && file_exists(UPLOAD_DIR . $fotoNome)) {
                    @unlink(UPLOAD_DIR . $fotoNome);
                }
                $fotoNome = $novaFoto;
            }
        }

        // Nomes dos relacionamentos para cache
        $deptNome  = $funcExistente['departamento'];
        $turnoNome = $funcExistente['turno'];
        if ($deptId) {
            $r = $pdo->prepare("SELECT nome FROM departamentos WHERE id = :id");
            $r->execute([':id' => $deptId]);
            $deptNome = $r->fetchColumn() ?: $deptNome;
        }
        if ($turnoId) {
            $r = $pdo->prepare("SELECT nome FROM turnos WHERE id = :id");
            $r->execute([':id' => $turnoId]);
            $turnoNome = $r->fetchColumn() ?: $turnoNome;
        }

        // Montar UPDATE
        $fields = [
            'nome'           => $nome,
            'email'          => $email ?: null,
            'telefone'       => $telefone ?: null,
            'bi'             => $bi ?: null,
            'departamento'   => $deptNome,
            'departamento_id'=> $deptId,
            'cargo'          => $cargo ?: null,
            'turno'          => $turnoNome,
            'turno_id'       => $turnoId,
            'data_admissao'  => $dataAdmissao ?: null,
            'foto'           => $fotoNome,
            'tipo_usuario'   => $tipoUsuario,
            'estado'         => $estado,
        ];

        if (!empty($senha)) {
            $fields['senha'] = password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12]);
        }

        $setClauses = implode(', ', array_map(fn($k) => "{$k} = :{$k}", array_keys($fields)));
        $fields['id_upd'] = $id;

        $upd = $pdo->prepare("UPDATE funcionarios SET {$setClauses}, actualizado_em = NOW() WHERE id = :id_upd");
        $params = [];
        foreach ($fields as $k => $v) {
            $params[':' . $k] = $v;
        }
        $upd->execute($params);

        // Actualizar contador do dept
        if ($deptId) {
            $pdo->prepare(
                "UPDATE departamentos SET total_funcionarios = (SELECT COUNT(*) FROM funcionarios WHERE departamento_id = :d AND estado = 'activo') WHERE id = :d"
            )->execute([':d' => $deptId]);
        }

        logAccao('editar_func', "Funcionário '{$nome}' actualizado", $id, 'admin');

        jOk(['success' => true, 'message' => "Funcionário {$nome} actualizado com sucesso."]);
    }

    // ══ DELETE: desactivar (soft-delete) ════════════════════════
    if ($method === 'DELETE') {
        if (!$id) jErr('ID não fornecido.');
        requirePermission('funcionarios.delete');

        $check = $pdo->prepare("SELECT nome FROM funcionarios WHERE id = :id LIMIT 1");
        $check->execute([':id' => $id]);
        $func = $check->fetch();
        if (!$func) jErr('Funcionário não encontrado.', 404);

        $pdo->prepare("UPDATE funcionarios SET estado = 'inactivo', actualizado_em = NOW() WHERE id = :id")
            ->execute([':id' => $id]);

        logAccao('desactivar_func', "Funcionário '{$func['nome']}' desactivado", $id, 'admin');

        jOk(['success' => true, 'message' => "Funcionário {$func['nome']} desactivado."]);
    }

    jErr('Método não suportado.', 405);

} catch (PDOException $e) {
    error_log('API Funcionários: ' . $e->getMessage());
    jErr(APP_DEBUG ? $e->getMessage() : 'Erro interno do servidor.', 500);
}
