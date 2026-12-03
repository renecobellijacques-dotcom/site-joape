<?php
declare(strict_types=1);

/** Todas as permissões do sistema, agrupadas para a tela de perfis. */
const PERMISSOES = [
    'noticias.criar'        => ['Notícias', 'Criar notícias e editar os próprios rascunhos'],
    'noticias.editar_todas' => ['Notícias', 'Editar notícias de outros usuários'],
    'noticias.publicar'     => ['Notícias', 'Publicar, agendar e despublicar notícias'],
    'noticias.revisar'      => ['Notícias', 'Aprovar ou devolver notícias enviadas para revisão'],
    'noticias.excluir'      => ['Notícias', 'Excluir notícias'],
    'midia.enviar'          => ['Mídia', 'Enviar imagens e vídeos'],
    'midia.excluir'         => ['Mídia', 'Excluir imagens e vídeos da biblioteca'],
    'categorias.gerenciar'  => ['Conteúdo', 'Criar, renomear e excluir categorias'],
    'usuarios.gerenciar'    => ['Administração', 'Criar, editar e desativar usuários'],
    'perfis.gerenciar'      => ['Administração', 'Criar perfis e definir permissões'],
    'loja.verificar'        => ['Loja virtual', 'Verificar a loja e ver as mudanças encontradas'],
    'loja.aplicar'          => ['Loja virtual', 'Aprovar ou ignorar mudanças da loja no site'],
    'sistema.importar'      => ['Administração', 'Importar notícias do site antigo (WordPress)'],
    'sistema.atividades'    => ['Administração', 'Ver o registro de atividades'],
];

function usuario_atual(): ?array
{
    static $cache = false;
    if ($cache !== false) return $cache;
    $id = $_SESSION['usuario_id'] ?? null;
    if (!$id) return $cache = null;
    $u = q1('SELECT u.*, p.nome AS perfil_nome, p.permissoes, p.sistema AS perfil_sistema FROM usuarios u JOIN perfis p ON p.id = u.perfil_id WHERE u.id = ? AND u.ativo = 1', [$id]);
    if (!$u) {
        unset($_SESSION['usuario_id']);
        return $cache = null;
    }
    // O perfil Administrador (sistema) recebe sempre todas as permissões, inclusive as criadas em versões novas
    $u['perms'] = (int)$u['perfil_sistema'] === 1 ? array_keys(PERMISSOES) : (json_decode($u['permissoes'] ?: '[]', true) ?: []);
    return $cache = $u;
}

function pode(string $permissao): bool
{
    $u = usuario_atual();
    return $u !== null && in_array($permissao, $u['perms'], true);
}

function exigir_login(): array
{
    $u = usuario_atual();
    if (!$u) {
        if (eh_ajax()) json_resposta(['erro' => 'Faça login novamente.'], 401);
        $_SESSION['voltar_para'] = $_SERVER['REQUEST_URI'] ?? '';
        redirecionar('painel/entrar');
    }
    return $u;
}

function exigir(string $permissao): array
{
    $u = exigir_login();
    if (!pode($permissao)) {
        if (eh_ajax()) json_resposta(['erro' => 'Você não tem permissão para esta ação.'], 403);
        http_response_code(403);
        view('painel/layout', ['titulo' => 'Acesso negado', 'conteudoView' => 'painel/negado']);
        exit;
    }
    return $u;
}

function login_bloqueado(string $email): bool
{
    $limite = date('Y-m-d H:i:s', time() - 60 * (int)config('login_bloqueio_min', 15));
    $n = (int)qv('SELECT COUNT(*) FROM tentativas_login WHERE (email = ? OR ip = ?) AND criado_em > ?', [$email, ip_cliente(), $limite]);
    return $n >= (int)config('login_tentativas_max', 5);
}

/** Retorna null em caso de sucesso, ou a mensagem de erro. */
function fazer_login(string $email, string $senha): ?string
{
    $email = mb_strtolower(trim($email));
    if (login_bloqueado($email)) {
        return 'Muitas tentativas. Aguarde ' . config('login_bloqueio_min', 15) . ' minutos e tente de novo.';
    }
    $u = q1('SELECT * FROM usuarios WHERE email = ?', [$email]);
    if (!$u || !password_verify($senha, $u['senha_hash'])) {
        inserir('tentativas_login', ['email' => $email, 'ip' => ip_cliente(), 'criado_em' => agora()]);
        registrar_atividade('login.falha', $email, $u['id'] ?? null);
        return 'E-mail ou senha incorretos.';
    }
    if (!(int)$u['ativo']) return 'Este usuário está desativado. Fale com um administrador.';

    if (password_needs_rehash($u['senha_hash'], PASSWORD_DEFAULT)) {
        atualizar('usuarios', (int)$u['id'], ['senha_hash' => password_hash($senha, PASSWORD_DEFAULT)]);
    }
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = (int)$u['id'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    atualizar('usuarios', (int)$u['id'], ['ultimo_acesso' => agora()]);
    q('DELETE FROM tentativas_login WHERE email = ?', [$email]);
    registrar_atividade('login', $email, (int)$u['id']);
    return null;
}

function fazer_logout(): void
{
    registrar_atividade('logout');
    $_SESSION = [];
    session_regenerate_id(true);
}

function validar_senha(string $senha): ?string
{
    $min = (int)config('senha_min_caracteres', 10);
    if (mb_strlen($senha) < $min) return "A senha precisa ter pelo menos $min caracteres.";
    if (!preg_match('~[A-Za-z]~', $senha) || !preg_match('~\d~', $senha)) return 'A senha precisa ter letras e números.';
    return null;
}

function registrar_atividade(string $acao, string $detalhes = '', ?int $usuarioId = null): void
{
    try {
        inserir('atividades', [
            'usuario_id' => $usuarioId ?? ($_SESSION['usuario_id'] ?? null),
            'acao' => $acao,
            'detalhes' => mb_substr($detalhes, 0, 500),
            'ip' => ip_cliente(),
            'criado_em' => agora(),
        ]);
    } catch (Throwable $e) { /* nunca quebra a ação principal */ }
}

/** Regras de quem pode mexer em qual notícia. */
function pode_editar_noticia(array $n): bool
{
    $u = usuario_atual();
    if (!$u) return false;
    if (pode('noticias.editar_todas')) return true;
    // Autor só edita a própria enquanto ela não foi publicada nem está em revisão
    return pode('noticias.criar') && (int)$n['autor_id'] === (int)$u['id'] && in_array($n['status'], ['rascunho'], true);
}
