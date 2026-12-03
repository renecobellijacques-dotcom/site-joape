<?php
declare(strict_types=1);

function config(string $chave, $padrao = null)
{
    $v = $GLOBALS['CONFIG'];
    foreach (explode('.', $chave) as $p) {
        if (!is_array($v) || !array_key_exists($p, $v)) return $padrao;
        $v = $v[$p];
    }
    return $v;
}

/** Escapa texto para HTML. */
function e($s): string
{
    return htmlspecialchars((string)($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Pasta onde o site está instalado (ex.: "" ou "/novo"). */
function base_path(): string
{
    static $b = null;
    if ($b === null) {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $b = rtrim($dir, '/');
        if ($b === '.') $b = '';
    }
    return $b;
}

function url(string $caminho = ''): string
{
    return base_path() . '/' . ltrim($caminho, '/');
}

function url_absoluta(string $caminho = ''): string
{
    $base = config('url_site');
    if (!$base) {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        $base = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_path();
    }
    return rtrim($base, '/') . '/' . ltrim($caminho, '/');
}

function asset(string $caminho): string
{
    $arq = RAIZ . '/assets/' . ltrim($caminho, '/');
    $v = is_file($arq) ? filemtime($arq) : VERSAO;
    return url('assets/' . ltrim($caminho, '/')) . '?v=' . $v;
}

function redirecionar(string $destino, int $codigo = 302): never
{
    if (!preg_match('~^https?://~', $destino)) $destino = url($destino);
    header('Location: ' . $destino, true, $codigo);
    exit;
}

function agora(): string
{
    return date('Y-m-d H:i:s');
}

function flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'msg' => $mensagem];
}

function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verificar_csrf(): void
{
    $enviado = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '';
    if (!is_string($enviado) || !hash_equals(csrf_token(), $enviado)) {
        http_response_code(419);
        if (eh_ajax()) json_resposta(['erro' => 'Sessão expirada. Recarregue a página.'], 419);
        exit('Sessão expirada. Volte e recarregue a página.');
    }
}

function eh_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function eh_ajax(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch'
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function json_resposta($dados, int $codigo = 200): never
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function slugify(string $texto): string
{
    $t = mb_strtolower(trim($texto));
    $t = strtr($t, ['á'=>'a','à'=>'a','ã'=>'a','â'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','í'=>'i','ì'=>'i','î'=>'i','ï'=>'i',
        'ó'=>'o','ò'=>'o','õ'=>'o','ô'=>'o','ö'=>'o','ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','ñ'=>'n','º'=>'o','ª'=>'a']);
    $t = preg_replace('~[^a-z0-9]+~', '-', $t);
    $t = trim((string)$t, '-');
    return substr($t !== '' ? $t : 'item', 0, 150);
}

function data_br(?string $dt, bool $hora = false): string
{
    if (!$dt) return '';
    $ts = strtotime($dt);
    return $ts ? date($hora ? 'd/m/Y H:i' : 'd/m/Y', $ts) : '';
}

function data_extenso(?string $dt): string
{
    if (!$dt) return '';
    $m = ['', 'janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'];
    $ts = strtotime($dt);
    return date('j', $ts) . ' de ' . $m[(int)date('n', $ts)] . ' de ' . date('Y', $ts);
}

function moeda(?float $v): string
{
    return $v === null ? 'Sob consulta' : 'R$ ' . number_format($v, 2, ',', '.');
}

function texto_curto(string $html, int $max = 180): string
{
    $t = trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags(preg_replace('~<(?:/p|/h\d|/li|br|/figcaption|/div)[^>]*>~i', ' ', $html)), ENT_QUOTES, 'UTF-8')));
    if (mb_strlen($t) <= $max) return $t;
    $c = mb_substr($t, 0, $max);
    $c = preg_replace('~\s+\S*$~u', '', $c);
    return rtrim($c, ',.;:') . '…';
}

function ip_cliente(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function entrada(string $chave, $padrao = ''): string
{
    $v = $_POST[$chave] ?? $_GET[$chave] ?? $padrao;
    return is_string($v) ? trim($v) : (string)$padrao;
}

function pagina_atual(): int
{
    return max(1, (int)($_GET['pagina'] ?? 1));
}

/** Renderiza uma view com variáveis. */
function view(string $nome, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    require RAIZ . '/app/' . $nome . '.php';
}

function nao_encontrado(): never
{
    http_response_code(404);
    view('views/layout', ['titulo' => 'Página não encontrada', 'conteudoView' => 'views/404']);
    exit;
}
