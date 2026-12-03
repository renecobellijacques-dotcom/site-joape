<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require RAIZ . '/app/views/_partes.php';

// Caminho pedido, sem a pasta de instalação e sem barras nas pontas
$caminho = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$caminho = rawurldecode($caminho);
if (base_path() !== '' && str_starts_with($caminho, base_path())) $caminho = substr($caminho, strlen(base_path()));
$caminho = trim($caminho, '/');
if ($caminho === 'index.php') $caminho = '';

// Primeira execução: cria o banco e o administrador
try {
    db_migrar();
} catch (Throwable $e) {
    http_response_code(500);
    exit('Não foi possível conectar ao banco de dados. Confira o arquivo config.php. Detalhe: ' . e($e->getMessage()));
}
if (!db_instalado() && $caminho !== 'instalar' && !str_starts_with($caminho, 'assets/')) redirecionar('instalar');

// ---------- Painel administrativo ----------
if ($caminho === 'instalar' || $caminho === 'painel' || str_starts_with($caminho, 'painel/')) {
    require RAIZ . '/app/painel/controlador.php';
    painel_despachar($caminho);
    exit;
}

// ---------- Site público ----------
$partes = explode('/', $caminho);
switch (true) {
    case $caminho === '':
        view('views/layout', ['titulo' => '', 'conteudoView' => 'views/inicio', 'menuAtivo' => '']);
        break;

    case in_array($caminho, ['quem-somos', 'beneficios', 'contato'], true):
        $titulos = ['quem-somos' => 'Quem Somos', 'beneficios' => 'Benefícios', 'contato' => 'Contato'];
        view('views/layout', ['titulo' => $titulos[$caminho], 'conteudoView' => 'views/institucional', 'pagina' => $caminho, 'menuAtivo' => $caminho]);
        break;

    case $caminho === 'politica-de-privacidade':
        view('views/layout', ['titulo' => 'Política de Privacidade', 'conteudoView' => 'views/institucional', 'pagina' => 'privacidade']);
        break;

    case $caminho === 'produtos':
        view('views/layout', ['titulo' => 'Produtos', 'conteudoView' => 'views/produtos', 'menuAtivo' => 'produtos']);
        break;

    case $partes[0] === 'produtos' && count($partes) === 2:
        $p = produto_por_slug($partes[1]);
        if (!$p) { redirecionar_endereco_antigo($caminho); nao_encontrado(); }
        view('views/layout', ['titulo' => $p['nome'], 'descricao' => $p['descricao'], 'imagemOg' => $p['imagem'],
            'conteudoView' => 'views/produto', 'p' => $p, 'menuAtivo' => 'produtos']);
        break;

    case $caminho === 'calculadora':
        view('views/layout', ['titulo' => 'Calculadora de Climatização', 'conteudoView' => 'views/calculadora', 'menuAtivo' => 'calculadora',
            'descricao' => 'Descubra qual climatizador Joape é ideal para o seu ambiente e quantos aparelhos você precisa.',
            'cssExtra' => ['css/calculadora.css'], 'jsExtra' => ['js/calculadora.js']]);
        break;

    case $caminho === 'cases':
        view('views/layout', ['titulo' => 'Cases', 'conteudoView' => 'views/cases', 'menuAtivo' => 'cases']);
        break;

    case $caminho === 'noticias':
        view('views/layout', ['titulo' => 'Notícias', 'conteudoView' => 'views/noticias', 'menuAtivo' => 'noticias']);
        break;

    case $partes[0] === 'noticias' && count($partes) === 2:
        $n = noticia_publica($partes[1]);
        if (!$n) {
            $antiga = q1('SELECT slug FROM noticias WHERE wp_slug = ? AND slug <> ?', [$partes[1], $partes[1]]);
            if ($antiga) redirecionar('noticias/' . $antiga['slug'], 301);
            nao_encontrado();
        }
        view('views/layout', ['titulo' => $n['seo_titulo'] ?: $n['titulo'], 'descricao' => $n['seo_descricao'] ?: ($n['resumo'] ?: texto_curto((string)$n['conteudo'], 160)),
            'imagemOg' => capa_url($n, 1600) ?: null, 'ogArtigo' => true, 'conteudoView' => 'views/noticia', 'n' => $n, 'menuAtivo' => 'noticias']);
        break;

    case $caminho === 'sitemap.xml':
        header('Content-Type: application/xml; charset=utf-8');
        $urls = ['', 'quem-somos', 'beneficios', 'produtos', 'calculadora', 'cases', 'noticias', 'contato'];
        foreach (produtos() as $p) $urls[] = 'produtos/' . $p['slug'];
        echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $u) echo '<url><loc>' . e(url_absoluta($u)) . '</loc></url>';
        foreach (q('SELECT slug, atualizado_em FROM noticias n WHERE ' . sql_visivel(), [agora(), agora()]) as $r) {
            echo '<url><loc>' . e(url_absoluta('noticias/' . $r['slug'])) . '</loc><lastmod>' . e(substr($r['atualizado_em'], 0, 10)) . '</lastmod></url>';
        }
        echo '</urlset>';
        break;

    case $caminho === 'robots.txt':
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\nDisallow: /painel\nDisallow: /instalar\nSitemap: " . url_absoluta('sitemap.xml') . "\n";
        break;

    default:
        redirecionar_endereco_antigo($caminho);
        nao_encontrado();
}

/** Endereços do site antigo (WordPress) → novos, com redirecionamento 301 para não perder o Google. */
function redirecionar_endereco_antigo(string $c): void
{
    $fixos = [
        'produtos/linha-residencial' => 'produtos?linha=residencial',
        'produtos/linha-comercial'   => 'produtos?linha=comercial',
        'produtos/linha-industrial'  => 'produtos?linha=industrial',
        'produtos/exaustores'        => 'produtos?categoria=exaustores',
        'produtos/pulverizadores'    => 'produtos?categoria=pulverizadores',
        'ventiladores-industriais'   => 'produtos?categoria=ventiladores',
        'flv'                        => 'produtos/umidificador-flv',
        'produtos/difusor-de-aromas' => 'produtos',
        'produtos/purificadores-de-ambiente' => 'produtos',
        'essencias'                  => 'produtos',
        'politica-de-cookies'        => 'politica-de-privacidade',
    ];
    if (preg_match('~^noticias/page/(\d+)$~', $c, $m)) redirecionar('noticias?pagina=' . $m[1], 301);
    $c = preg_replace('~/page/\d+$~', '', $c);
    if (isset($fixos[$c])) redirecionar($fixos[$c], 301);

    // /product-detail/climatizador-joape-copacabana-pedestal/ → /produtos/climatizador-joape-copacabana
    if (preg_match('~^product-detail/([\w-]+)$~', $c, $m)) {
        $slug = $m[1];
        if (str_contains($slug, 'periculosidade')) redirecionar('produtos/climatizador-fortaleza-alta-periculosidade', 301);
        $melhor = null;
        foreach (produtos() as $p) if (str_starts_with($slug, $p['slug']) && (!$melhor || strlen($p['slug']) > strlen($melhor))) $melhor = $p['slug'];
        redirecionar($melhor ? 'produtos/' . $melhor : 'produtos', 301);
    }

    // Notícia antiga em /slug/ → /noticias/slug
    if (!str_contains($c, '/') && $c !== '') {
        $n = q1('SELECT slug FROM noticias WHERE wp_slug = ? OR slug = ?', [$c, $c]);
        if ($n) redirecionar('noticias/' . $n['slug'], 301);
    }
}
