<?php
declare(strict_types=1);

/*
 * SINCRONIZAÇÃO COM A LOJA VIRTUAL (Tray) — "sempre com verificação"
 *
 * 1. Lê o mapa do site da loja (sitemap.xml) e cada página pública, como um visitante.
 *    De cada página de produto tira os dados que a própria loja publica no "dataLayer"
 *    (código, nome, preço, disponibilidade, cores/variações) e a ficha técnica.
 * 2. Compara com o cadastro do site (produtos.json) e com a leitura anterior.
 * 3. Cada diferença vira uma "mudança pendente". NADA é alterado no site até alguém
 *    com permissão aprovar no painel. Ao aplicar, confere de novo se o cadastro ainda
 *    está como estava na verificação; se não estiver, não aplica e avisa.
 */

const LOJA_AGENTE = 'JoapeSite-Sincronizacao/1.0 (+https://www.joape.com.br)';

/** Mudanças que só informam (marcar como "visto"); as demais alteram o cadastro. */
const LOJA_INFORMATIVAS = ['nome', 'descricao', 'imagens', 'pagina', 'pagina_nova'];

const LOJA_TIPOS = [
    'novo_produto'   => 'Produto novo na loja',
    'removido'       => 'Não encontrado na loja',
    'preco'          => 'Preço',
    'disponibilidade'=> 'Disponibilidade',
    'url'            => 'Endereço na loja',
    'cor_nova'       => 'Cor nova',
    'cor_removida'   => 'Cor saiu da loja',
    'cor_codigo'     => 'Código da cor',
    'preco_cor'      => 'Preço da cor',
    'disp_cor'       => 'Disponibilidade da cor',
    'ficha'          => 'Ficha técnica',
    'conteudo'       => 'Descrição, fotos e vídeos',
    'nome'           => 'Nome na loja',
    'descricao'      => 'Descrição na loja',
    'imagens'        => 'Fotos na loja',
    'pagina'         => 'Texto de página',
    'pagina_nova'    => 'Página nova',
];

/** Campos da ficha que o site usa (calculadora e página do produto). */
const LOJA_FICHA = [
    'alcance'  => ['rotulo' => 'Alcance', 'unidade' => 'm', 'padrao' => '~alcance~iu'],
    'vazao'    => ['rotulo' => 'Vazão de ar', 'unidade' => 'm³/h', 'padrao' => '~vaz[aã]o|fluxo\s+de\s+ar~iu'],
    'area'     => ['rotulo' => 'Área atendida', 'unidade' => 'm²', 'padrao' => '~abrang[eê]ncia|[áa]rea~iu'],
    'ruido'    => ['rotulo' => 'Ruído', 'unidade' => 'dB', 'padrao' => '~ru[ií]do~iu'],
    'potencia' => ['rotulo' => 'Potência', 'unidade' => 'W', 'padrao' => '~pot[eê]ncia|consumo\s+de\s+energia~iu'],
];

/* =====================================================================
 * Leitura da loja
 * ===================================================================== */

function loja_base(): string
{
    return rtrim((string)config('loja.url', 'https://www.lojajoape.com.br/'), '/') . '/';
}

/** Caminho do produto como o cadastro guarda (sem domínio, sem barras nas pontas). */
function loja_caminho(string $url): string
{
    $p = parse_url($url, PHP_URL_PATH) ?? '';
    return trim(rawurldecode((string)$p), '/');
}

function loja_mesmo_host(string $url): bool
{
    $h = strtolower((string)parse_url($url, PHP_URL_HOST));
    $base = strtolower((string)parse_url(loja_base(), PHP_URL_HOST));
    $porta = parse_url($url, PHP_URL_PORT);
    return $h !== '' && $h === $base && $porta === parse_url(loja_base(), PHP_URL_PORT);
}

/** Baixa uma página da loja e devolve [código HTTP, HTML em UTF-8]. A loja usa ISO-8859-1. */
function loja_baixar(string $url): array
{
    [$codigo, $corpo, $cab] = http_baixar($url, 25, LOJA_AGENTE);
    $charset = '';
    if (preg_match('~charset=([\w-]+)~i', $cab['content-type'] ?? '', $m)) $charset = strtolower($m[1]);
    elseif (preg_match('~<meta[^>]+charset=["\']?([\w-]+)~i', substr($corpo, 0, 3000), $m)) $charset = strtolower($m[1]);
    if ($charset !== '' && $charset !== 'utf-8' && $charset !== 'utf8') {
        $corpo = mb_convert_encoding($corpo, 'UTF-8', $charset === 'iso-8859-1' ? 'Windows-1252' : $charset);
    } elseif (!mb_check_encoding($corpo, 'UTF-8')) {
        $corpo = mb_convert_encoding($corpo, 'UTF-8', 'Windows-1252');
    }
    return [$codigo, $corpo];
}

/** Endereços do mapa do site da loja (segue os sub-mapas). Só aceita endereços da própria loja. */
function loja_urls_sitemap(): array
{
    $urls = [];
    $mapas = [loja_base() . 'sitemap.xml'];
    $vistos = [];
    while ($mapas && count($vistos) < 20) {
        $m = array_shift($mapas);
        if (isset($vistos[$m])) continue;
        $vistos[$m] = true;
        [$codigo, $xml] = http_baixar($m, 25, LOJA_AGENTE);
        if ($codigo >= 400) throw new RuntimeException("O mapa do site da loja respondeu HTTP $codigo ($m).");
        preg_match_all('~<loc>\s*(.*?)\s*</loc>~is', $xml, $locs);
        $ehIndice = stripos($xml, '<sitemapindex') !== false;
        foreach ($locs[1] as $loc) {
            $loc = html_entity_decode(trim($loc), ENT_QUOTES | ENT_XML1, 'UTF-8');
            if (!loja_mesmo_host($loc)) continue;
            if ($ehIndice || preg_match('~\.xml(\.gz)?$~i', $loc)) $mapas[] = $loc;
            else $urls[$loc] = true;
        }
    }
    if (!$urls) throw new RuntimeException('O mapa do site da loja não trouxe nenhum endereço.');
    return array_keys($urls);
}

/**
 * Extrai o primeiro objeto do "dataLayer = [ ... ]" da página.
 * Não dá para usar expressão regular simples: logo depois vem outro script; por isso
 * conta colchetes respeitando textos entre aspas.
 */
function loja_extrair_datalayer(string $html): ?array
{
    if (!preg_match('~dataLayer\s*=\s*\[~', $html, $m, PREG_OFFSET_CAPTURE)) return null;
    $ini = $m[0][1] + strlen($m[0][0]) - 1;
    $n = strlen($html);
    $prof = 0; $aspas = null; $esc = false;
    for ($i = $ini; $i < $n; $i++) {
        $c = $html[$i];
        if ($aspas !== null) {
            if ($esc) $esc = false;
            elseif ($c === '\\') $esc = true;
            elseif ($c === $aspas) $aspas = null;
            continue;
        }
        if ($c === '"' || $c === "'") $aspas = $c;
        elseif ($c === '[' || $c === '{') $prof++;
        elseif ($c === ']' || $c === '}') {
            $prof--;
            if ($prof === 0) {
                $dados = json_decode(substr($html, $ini, $i - $ini + 1), true);
                return is_array($dados) && isset($dados[0]) && is_array($dados[0]) ? $dados[0] : null;
            }
        }
    }
    return null;
}

function loja_texto(?string $s): string
{
    $s = html_entity_decode((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim((string)preg_replace('~\s+~u', ' ', str_replace("\xC2\xA0", ' ', $s)));
}

function loja_dom(string $html): DOMXPath
{
    // o HTML já está em UTF-8: tira a declaração de charset original (senão o leitor converte de novo)
    $html = preg_replace('~<meta[^>]+charset[^>]*>~i', '', $html);
    // espaço entre blocos, para "Título" e "texto" não grudarem ao extrair o texto
    $html = preg_replace('~<(/?(?:p|div|h[1-6]|li|br|tr|td|th|ul|ol|section|article|dd|dt)\b)~i', ' <$1', $html);
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
    libxml_clear_errors();
    return new DOMXPath($doc);
}

/** Número em formato brasileiro: "2.760 m³/h" → 2760; "1,5" → 1.5. */
function loja_numero(string $s): ?float
{
    if (!preg_match('~(\d{1,3}(?:\.\d{3})+|\d+)(?:,(\d+))?~', $s, $m)) return null;
    return (float)(str_replace('.', '', $m[1]) . (isset($m[2]) ? '.' . $m[2] : ''));
}

function loja_preco($v): ?float
{
    if ($v === null || $v === '') return null;
    $f = is_numeric($v) ? (float)$v : loja_numero((string)$v);
    return $f !== null && $f > 0 ? round($f, 2) : null;
}

function loja_sim($v): bool
{
    return in_array(strtoupper(trim((string)$v)), ['YES', 'SIM', 'TRUE', '1', 'IN STOCK', 'INSTOCK', 'DISPONIVEL'], true) || $v === true;
}

/** Endereço-base das fotos de produtos da loja na Tray. */
const LOJA_IMG = 'https://images.tcdn.com.br/img/img_prod/861569/';

/** Foto em tamanho original: tira o prefixo de miniatura (90_, 180_...) e parâmetros. */
function loja_foto_original(string $url): ?string
{
    $url = preg_replace('~[?#].*$~', '', html_entity_decode(trim($url), ENT_QUOTES, 'UTF-8'));
    if (!preg_match('~^https?://images\.tcdn\.com\.br/img/img_prod/(\d+)/([^/]+\.(?:jpe?g|png|webp|gif))$~i', $url, $m)) return null;
    $nome = preg_replace('~^\d{2,4}_(?=[a-z])~i', '', $m[2]);
    if (preg_match('~^\d{8,}_~', $nome)) return null; // banners e logotipos da loja (nome começa com data/hora)
    return 'https://images.tcdn.com.br/img/img_prod/' . $m[1] . '/' . $nome;
}

/** Fotos (tamanho original) de um bloco de galeria da Tray (#colFotos), na ordem da loja. */
function loja_fotos_galeria(DOMXPath $xp, ?DOMNode $ctx = null): array
{
    $fotos = [];
    $q = ".//*[@id='colFotos']//a[contains(@class,'cloud-zoom-gallery')]/@href | .//a[@id='container_thumb']/@href | .//*[@id='colFotos']//img/@src";
    foreach ($xp->query($ctx ? $q : str_replace('.//', '//', $q), $ctx) as $a) if ($f = loja_foto_original($a->nodeValue)) $fotos[$f] = true;
    return array_keys($fotos);
}

/** Vídeos (YouTube/Vimeo) de um trecho da página: galeria, aba "Vídeo" e descrição. */
function loja_videos(DOMXPath $xp, ?DOMNode $ctx = null): array
{
    $videos = [];
    $q = ".//*[@id='colFotos' or @id='colVideo' or @id='descricao' or contains(@class,'produto-video')]//*[self::iframe or self::a or self::embed]/@*[name()='src' or name()='href' or name()='data-src']";
    foreach ($xp->query($ctx ? $q : str_replace('.//', '//', $q), $ctx) as $a) {
        $v = identificar_video($a->nodeValue);
        if ($v && $v[0] !== 'instagram') $videos[$v[0] . ':' . $v[1]] = ['provedor' => $v[0], 'id' => $v[1]];
    }
    return array_values($videos);
}

/** Galeria de uma cor (resposta de /mvc/store/product/variant_gallery da Tray). */
function loja_ler_galeria_cor(string $html): array
{
    $xp = loja_dom('<html><body><div id="raiz">' . $html . '</div></body></html>');
    $raiz = $xp->query("//*[@id='raiz']")->item(0);
    return ['imagens' => loja_fotos_galeria($xp, $raiz), 'videos' => loja_videos($xp, $raiz)];
}

/** HTML limpo e sem os espaços que a leitura insere entre blocos. */
function loja_html_limpo(string $bruto): string
{
    // blocos <div> do editor da loja viram parágrafos (senão o título "grudaria" no texto seguinte)
    $bruto = (string)preg_replace(['~<div\b[^>]*>~i', '~</div>~i'], ['<p>', '</p>'], $bruto);
    $h = sanitizar_html($bruto);
    $h = (string)preg_replace('~<p>(?:\s|\x{a0}|&nbsp;|<br>)*</p>~u', '', $h);
    $h = (string)preg_replace(['~\s+(</(?:li|p|h[1-6]|td|th|ul|ol|blockquote)>)~u', '~(<(?:li|p|h[1-6]|td|th|ul|ol|blockquote)>)\s+~u', '~>\s+(<(?:li|p|h[1-6]|ul|ol|table|tr|figure|blockquote)\b)~u', '~<(h[1-6])><br>~'], ['$1', '$1', '>$1', '<$1>'], $h);
    $h = (string)preg_replace(['~^(\s*<br>\s*)+~', '~(\s*<br>\s*)+$~'], '', trim($h));
    return trim($h);
}

function loja_html_interno(DOMNode $no): string
{
    $h = '';
    foreach ($no->childNodes as $f) $h .= $no->ownerDocument->saveHTML($f);
    return $h;
}

/**
 * Conteúdo do produto na loja, como aparece nas abas da página:
 * descrição (HTML limpo), fotos da galeria, vídeos, manuais em PDF,
 * outras abas com texto (itens inclusos, características, abas personalizadas)
 * e avaliações de clientes, quando houver.
 */
function loja_conteudo_produto(DOMXPath $xp, ?DOMNode $desc, string $html, array $dl = []): array
{
    // Descrição Geral
    $descricao = '';
    if ($desc) {
        $miolo = $xp->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' board_htm ')]", $desc)->item(0) ?: $desc;
        $descricao = loja_html_limpo(loja_html_interno($miolo));
    }

    // Fotos da galeria principal
    $fotos = loja_fotos_galeria($xp);
    if (!$fotos && preg_match_all('~https?://images\.tcdn\.com\.br/img/img_prod/\d+/[^"\'\s<>?)]+\.(?:jpe?g|png|webp|gif)~i', $html, $mi)) {
        foreach ($mi[0] as $img) if (!preg_match('~/\d{2,4}_~', $img) && ($f = loja_foto_original($img))) $fotos[$f] = true;
        $fotos = array_keys($fotos);
    }

    // Abas: título de cada uma (Descrição Geral, Avaliações, Manual do Usuário...)
    $titulos = [];
    foreach ($xp->query("//*[@id='ProdAbas']//a[@data-tab-container-id]") as $a) {
        $titulos[ltrim($a->getAttribute('data-tab-container-id'), '#')] = loja_texto($a->textContent);
    }

    // Manuais em PDF (abas personalizadas e descrição) e abas com texto
    $manuais = [];
    $abas = [];
    $caixas = $xp->query("//*[starts-with(@id,'AbaPersonalizadaConteudo') or @id='itensInclusos' or @id='caracteristicas']");
    foreach ($caixas as $cx) {
        $id = $cx->getAttribute('id');
        $tituloAba = $titulos[$id] ?? ['itensInclusos' => 'Itens inclusos', 'caracteristicas' => 'Características'][$id] ?? 'Mais informações';
        foreach ($xp->query('.//a[@href]', $cx) as $a) {
            $href = trim($a->getAttribute('href'));
            if (!preg_match('~^https?://\S+\.pdf(\?\S*)?$~i', $href)) continue;
            $t = loja_texto($a->textContent);
            $manuais[$href] = ['titulo' => $t !== '' && mb_strlen($t) <= 80 ? $t : ($tituloAba ?: 'Manual do usuário'), 'url' => $href];
            $a->parentNode->removeChild($a); // o link vira "manual"; a aba só entra se tiver texto além dele
        }
        $txt = loja_texto($cx->textContent);
        if ($txt !== '' && mb_strlen($txt) > 3) $abas[] = ['titulo' => $tituloAba, 'html' => loja_html_limpo(loja_html_interno($cx))];
    }
    if ($desc) {
        foreach ($xp->query('.//a[@href]', $desc) as $a) {
            $href = trim($a->getAttribute('href'));
            if (preg_match('~^https?://\S+\.pdf(\?\S*)?$~i', $href) && !isset($manuais[$href])) {
                $t = loja_texto($a->textContent);
                $manuais[$href] = ['titulo' => $t !== '' && mb_strlen($t) <= 80 ? $t : 'Documento (PDF)', 'url' => $href];
            }
        }
    }

    // Avaliações de clientes (a aba traz também o formulário, que fica de fora)
    $avaliacoes = '';
    if ($c = $xp->query("//*[@id='coments']")->item(0)) {
        foreach (iterator_to_array($xp->query(".//form | .//*[@id='comentario_cliente'] | .//*[contains(@class,'blocoSucesso') or contains(@class,'blocoAlerta')] | .//h2 | .//script | .//style", $c)) as $no) {
            if ($no->parentNode) $no->parentNode->removeChild($no);
        }
        if (loja_texto($c->textContent) !== '') $avaliacoes = loja_html_limpo(loja_html_interno($c));
    }
    $nota = $dl['rating'] ?? null;

    return [
        'descricao' => $descricao,
        'imagens' => array_slice($fotos, 0, 30),
        'fotosCor' => [],
        'videos' => loja_videos($xp),
        'manuais' => array_values($manuais),
        'abas' => $abas,
        'avaliacoes' => $avaliacoes,
        'nota' => is_array($nota) && (int)($nota['count'] ?? 0) > 0 ? ['quantidade' => (int)$nota['count'], 'media' => round((float)$nota['average'], 1)] : null,
    ];
}

/** Lê uma página já baixada. Devolve ['tipo' => 'produto'|'pagina', ...]. */
function loja_ler_pagina(string $url, string $html): array
{
    $dl = loja_extrair_datalayer($html);
    $xp = loja_dom($html);
    $categoria = (string)($dl['pageCategory'] ?? '');

    if ($dl && strcasecmp($categoria, 'Produto') === 0 && !empty($dl['idProduct'])) {
        // Ficha técnica: itens "<strong>Rótulo:</strong> valor" dentro da descrição
        $ficha = [];
        $desc = $xp->query("//*[@id='descricao']")->item(0);
        if ($desc) {
            foreach ($xp->query('.//li|.//p|.//tr', $desc) as $no) {
                $forte = $xp->query('.//strong|.//b|.//th', $no)->item(0);
                if (!$forte) {
                    // item sem negrito: "Rótulo: valor"
                    if (preg_match('~^([^:]{2,60}):\s*(.+)$~u', loja_texto($no->textContent), $mm) && !isset($ficha[$mm[1]])) $ficha[$mm[1]] = mb_substr($mm[2], 0, 200);
                    continue;
                }
                $rotulo = rtrim(loja_texto($forte->textContent), ': ');
                $valor = trim(ltrim(substr(loja_texto($no->textContent), strlen(loja_texto($forte->textContent))), ': '));
                if ($rotulo !== '' && $valor !== '' && mb_strlen($rotulo) <= 60 && !isset($ficha[$rotulo])) $ficha[$rotulo] = mb_substr($valor, 0, 200);
            }
        }
        $descricao = $desc ? mb_substr(loja_texto($desc->textContent), 0, 8000) : '';

        $conteudo = loja_conteudo_produto($xp, $desc, $html, $dl);
        $skus = [];
        foreach ((array)($dl['listSku'] ?? []) as $s) {
            if (!is_array($s)) continue;
            $partes = [];
            foreach (explode('|', loja_texto($s['nameSku'] ?? '')) as $par) {
                $kv = array_map('trim', explode(':', $par, 2));
                if (count($kv) === 2) $partes[mb_strtolower($kv[0])] = $kv[1];
            }
            $codigo = (string)($s['idSku'] ?? '');
            $skus[] = [
                'sku' => (int)(str_contains($codigo, '-') ? substr($codigo, strrpos($codigo, '-') + 1) : $codigo),
                'nome' => loja_texto($s['nameSku'] ?? ''),
                'cor' => $partes['cor'] ?? null,
                'tensao' => $partes['tensão'] ?? $partes['tensao'] ?? $partes['voltagem'] ?? null,
                'preco' => loja_preco($s['sellPrice'] ?? null) ?? loja_preco($s['price'] ?? null),
                'disponivel' => loja_sim($s['availability'] ?? 'YES'),
            ];
        }

        return [
            'tipo' => 'produto',
            'id' => (int)$dl['idProduct'],
            'url' => loja_caminho($url),
            'nome' => loja_texto($dl['nameProduct'] ?? ''),
            'categoria' => loja_texto($dl['category'] ?? ''),
            'preco' => loja_preco($dl['sellPrice'] ?? null) ?? loja_preco($dl['price'] ?? null),
            'disponivel' => loja_sim($dl['availability'] ?? 'YES'),
            'skus' => $skus,
            'ficha' => $ficha,
            'descricao' => $descricao,
            'imagens' => $conteudo['imagens'],
            'conteudo' => $conteudo,
        ];
    }

    // Outras páginas: guarda o texto principal (sem menus, rodapé, vitrines)
    foreach ($xp->query('//script|//style|//noscript|//header|//footer|//nav|//form') as $no) $no->parentNode?->removeChild($no);
    $ruido = '~(menu|header|footer|rodape|topo|cabecalho|newsletter|vitrine|showcase|carrinho|cart|breadcrumb|banner|modal|popup|cookie)~i';
    foreach (iterator_to_array($xp->query('//*[@class or @id]')) as $no) {
        if (!$no->parentNode) continue;
        if (preg_match($ruido, $no->getAttribute('class') . ' ' . $no->getAttribute('id'))) $no->parentNode->removeChild($no);
    }
    $corpo = $xp->query('//body')->item(0);
    $titulo = $xp->query('//title')->item(0);
    return [
        'tipo' => 'pagina',
        'categoria' => $categoria ?: 'desconhecida',
        'url' => loja_caminho($url),
        'titulo' => $titulo ? loja_texto($titulo->textContent) : '',
        'texto' => $corpo ? mb_substr(loja_texto($corpo->textContent), 0, 20000) : '',
    ];
}

/* =====================================================================
 * Verificação (em etapas, para caber no tempo de uma requisição)
 * ===================================================================== */

function loja_verificacao_em_andamento(): ?array
{
    $v = q1("SELECT * FROM loja_verificacoes WHERE status = 'andamento' ORDER BY id DESC LIMIT 1");
    if ($v && strtotime($v['atualizado_em']) < time() - 20 * 60) {
        // ficou parada (janela fechada, queda de conexão): encerra e começa outra
        atualizar('loja_verificacoes', (int)$v['id'], ['status' => 'interrompida', 'concluido_em' => agora()]);
        q('DELETE FROM loja_leituras WHERE verificacao_id = ?', [(int)$v['id']]);
        return null;
    }
    return $v;
}

function loja_iniciar_verificacao(string $origem, ?int $uid): array
{
    if ($v = loja_verificacao_em_andamento()) return $v;
    $fila = loja_urls_sitemap();
    // Também confere diretamente o endereço de cada produto do cadastro
    // (detecta produto que saiu da loja mesmo se o mapa do site estiver incompleto).
    $ja = array_flip(array_map('loja_caminho', $fila));
    foreach (loja_indice_catalogo(catalogo_bruto()) as $refs) {
        foreach ($refs as $r) {
            $cam = trim((string)($r['variante']['url'] ?? ''), '/');
            if ($cam !== '' && !isset($ja[$cam])) { $fila[] = loja_base() . $cam; $ja[$cam] = true; }
        }
    }
    $id = inserir('loja_verificacoes', [
        'origem' => $origem, 'usuario_id' => $uid, 'status' => 'andamento',
        'fila' => json_encode(array_values($fila), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        'posicao' => 0, 'paginas' => 0, 'mudancas' => 0, 'erros' => '[]',
        'iniciado_em' => agora(), 'atualizado_em' => agora(),
    ]);
    registrar_atividade('loja.verificar', 'Verificação da loja iniciada (' . $origem . ', ' . count($fila) . ' páginas)', $uid);
    return q1('SELECT * FROM loja_verificacoes WHERE id = ?', [$id]);
}

/** Lê as próximas páginas da fila. Quando termina, compara e registra as mudanças. */
function loja_passo(int $vid): array
{
    $v = q1('SELECT * FROM loja_verificacoes WHERE id = ?', [$vid]);
    if (!$v) throw new RuntimeException('Verificação não encontrada.');
    $fila = json_decode($v['fila'], true) ?: [];
    if ($v['status'] !== 'andamento') return loja_situacao($v);

    $porPasso = max(1, (int)config('loja.paginas_por_passo', 4));
    $pausa = max(0, (int)config('loja.pausa_ms', 400));
    $pos = (int)$v['posicao'];
    $erros = json_decode($v['erros'] ?: '[]', true) ?: [];
    $limite = microtime(true) + 20;

    for ($n = 0; $n < $porPasso && $pos < count($fila) && microtime(true) < $limite; $n++, $pos++) {
        $url = $fila[$pos];
        // Galeria de uma cor: "…/variant_gallery/?…#galeria:<idProduto>:<Cor>"
        $galeria = preg_match('~#galeria:(\d+):(.+)$~u', $url, $mg) ? ['id' => (int)$mg[1], 'cor' => rawurldecode($mg[2])] : null;
        $reg = ['verificacao_id' => $vid, 'url' => $galeria ? 'galeria:' . $galeria['id'] . ':' . $galeria['cor'] : loja_caminho($url), 'tipo' => 'falha',
                'id_produto' => $galeria['id'] ?? null, 'http' => null, 'dados' => null, 'hash' => null, 'erro' => null];
        try {
            if ($n > 0 && $pausa) usleep($pausa * 1000);
            [$codigo, $html] = loja_baixar(preg_replace('~#.*$~', '', $url));
            $reg['http'] = $codigo;
            if ($codigo >= 400) {
                $reg['tipo'] = 'http';
                $reg['erro'] = "HTTP $codigo";
                if ($codigo >= 500 || $galeria) $erros[] = $reg['url'] . ": a loja respondeu HTTP $codigo";
            } elseif ($galeria) {
                $d = ['tipo' => 'galeria', 'id' => $galeria['id'], 'cor' => $galeria['cor']] + loja_ler_galeria_cor($html);
                $reg['tipo'] = 'galeria';
                $reg['dados'] = json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } else {
                $d = loja_ler_pagina($url, $html);
                // Cada cor tem a própria galeria de fotos na loja: entra na fila logo em seguida
                if ($d['tipo'] === 'produto') {
                    $codigoLoja = catalogo_bruto()['lojaCodigo'] ?? 'mzp8ujvr';
                    $extras = [];
                    foreach (loja_cores($d) as $cor => $info) {
                        $extras[] = loja_base() . 'mvc/store/product/variant_gallery/?loja=' . rawurlencode($codigoLoja) . '&variant_id=' . (int)$info['sku']
                            . '&product_id=' . (int)$d['id'] . '#galeria:' . (int)$d['id'] . ':' . rawurlencode($cor);
                    }
                    if ($extras) array_splice($fila, $pos + 1, 0, $extras);
                }
                $reg['tipo'] = $d['tipo'];
                $reg['id_produto'] = $d['id'] ?? null;
                $reg['dados'] = json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $reg['hash'] = hash('sha256', $reg['dados']);
            }
        } catch (Throwable $e) {
            $reg['erro'] = mb_substr($e->getMessage(), 0, 250);
            $erros[] = loja_caminho($url) . ': ' . $reg['erro'];
        }
        inserir('loja_leituras', $reg);
    }

    $dados = ['fila' => json_encode(array_values($fila), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'posicao' => $pos, 'paginas' => $pos, 'erros' => json_encode(array_slice($erros, -50), JSON_UNESCAPED_UNICODE), 'atualizado_em' => agora()];
    atualizar('loja_verificacoes', $vid, $dados);
    if ($pos >= count($fila)) loja_finalizar($vid);
    return loja_situacao(q1('SELECT * FROM loja_verificacoes WHERE id = ?', [$vid]));
}

function loja_situacao(array $v): array
{
    $total = count(json_decode($v['fila'], true) ?: []);
    return [
        'id' => (int)$v['id'], 'status' => $v['status'], 'posicao' => (int)$v['posicao'], 'total' => $total,
        'concluida' => $v['status'] !== 'andamento', 'mudancas' => (int)$v['mudancas'],
        'erros' => json_decode($v['erros'] ?: '[]', true) ?: [],
    ];
}

/** Compara a leitura completa com o cadastro e com a leitura anterior; grava as mudanças. */
function loja_finalizar(int $vid): void
{
    $leituras = q('SELECT * FROM loja_leituras WHERE verificacao_id = ?', [$vid])->fetchAll();
    $anterior = [];
    foreach (q('SELECT * FROM loja_snapshot')->fetchAll() as $s) $anterior[$s['url']] = $s;

    $falhas = 0;
    foreach ($leituras as $l) if ($l['tipo'] === 'falha' || (int)$l['http'] >= 500) $falhas++;

    $detectadas = loja_detectar($leituras, catalogo_bruto(), $anterior);
    $vistos = [];
    foreach ($leituras as $l) if ($l['id_produto']) $vistos[(int)$l['id_produto']] = true;
    $novas = loja_registrar_mudancas($vid, $detectadas, $vistos, $falhas === 0);

    // Atualiza a "fotografia" da loja (base para detectar mudanças de texto e fotos na próxima vez)
    $lidas = [];
    foreach ($leituras as $l) {
        if (!in_array($l['tipo'], ['produto', 'pagina'], true)) continue;
        $lidas[$l['url']] = true;
        q('DELETE FROM loja_snapshot WHERE url = ?', [$l['url']]);
        inserir('loja_snapshot', ['url' => $l['url'], 'tipo' => $l['tipo'], 'id_produto' => $l['id_produto'], 'dados' => $l['dados'], 'hash' => $l['hash'], 'lido_em' => agora()]);
    }
    if ($falhas === 0) foreach ($anterior as $url => $_) if (!isset($lidas[$url])) q('DELETE FROM loja_snapshot WHERE url = ?', [$url]);

    q('DELETE FROM loja_leituras WHERE verificacao_id = ?', [$vid]);
    atualizar('loja_verificacoes', $vid, ['status' => 'concluida', 'mudancas' => $novas, 'concluido_em' => agora(), 'atualizado_em' => agora()]);
    registrar_atividade('loja.verificar', "Verificação da loja concluída: $novas mudança(s) nova(s) para aprovar" . ($falhas ? ", $falhas página(s) com erro" : ''));
}

/* =====================================================================
 * Comparação
 * ===================================================================== */

/** idProd da loja → onde está no cadastro: [['grupo','p','v','produto','variante']]. */
function loja_indice_catalogo(array $c): array
{
    $ind = [];
    foreach (['modelos', 'outros'] as $g) {
        foreach ($c[$g] ?? [] as $pi => $p) {
            foreach ($p['variantes'] ?? [] as $vi => $v) {
                if (empty($v['idProd'])) continue;
                $ind[(int)$v['idProd']][] = ['grupo' => $g, 'p' => $pi, 'v' => $vi, 'produto' => $p, 'variante' => $v];
            }
        }
    }
    return $ind;
}

/** Variações (SKUs) que valem para o site: só 220 V quando a loja tiver mais de uma tensão. */
function loja_skus_validos(array $prod): array
{
    $skus = $prod['skus'] ?? [];
    $tem220 = array_filter($skus, fn($s) => $s['tensao'] !== null && str_contains($s['tensao'], '220'));
    if ($tem220) $skus = array_filter($skus, fn($s) => $s['tensao'] === null || str_contains($s['tensao'], '220'));
    return array_values($skus);
}

/** Cores da loja: [cor => [sku, preco, disponivel]]. */
function loja_cores(array $prod): array
{
    $cores = [];
    foreach (loja_skus_validos($prod) as $s) {
        if (!$s['cor'] || isset($cores[$s['cor']])) continue;
        $cores[$s['cor']] = ['sku' => $s['sku'], 'preco' => $s['preco'], 'disponivel' => $s['disponivel']];
    }
    return $cores;
}

/** Preço "de vitrine" na loja: o menor preço entre as cores base (cinza/preto) ou o do produto. */
function loja_preco_base(array $prod, array $coresBase): ?float
{
    $skus = array_filter(loja_skus_validos($prod), fn($s) => $s['preco']);
    // prefere as variações à venda; entre elas, as cores base (cinza/preto)
    $venda = array_filter($skus, fn($s) => $s['disponivel']) ?: $skus;
    $base = array_filter($venda, fn($s) => $s['cor'] && in_array($s['cor'], $coresBase, true)) ?: $venda;
    if ($base) return min(array_column($base, 'preco'));
    return $prod['preco'];
}

function loja_disponivel(array $prod): bool
{
    $skus = loja_skus_validos($prod);
    if ($skus) return (bool)array_filter($skus, fn($s) => $s['disponivel']);
    return (bool)$prod['disponivel'];
}

/** Cores do cadastro: [cor => sku]. */
function loja_cores_site(array $v): array
{
    $r = [];
    foreach (preg_split('~\s+~', trim((string)($v['cores'] ?? ''))) ?: [] as $par) {
        if (!str_contains($par, ':')) continue;
        [$c, $s] = explode(':', $par, 2);
        $r[$c] = (int)$s;
    }
    return $r;
}

/** Preço que o site mostra para uma cor (com acréscimo ou preço próprio). */
function loja_preco_cor_site(array $v, string $cor, array $coresBase, ?float $base = null): ?float
{
    $info = $v['coresExtra'][$cor] ?? [];
    if (isset($info['preco'])) return (float)$info['preco'];
    $b = $base ?? (isset($v['preco']) ? (float)$v['preco'] : null);
    if ($b === null) return null;
    return $b + (in_array($cor, $coresBase, true) ? 0 : (float)($v['acrescimo'] ?? 0));
}

/** Conteúdo em forma comparável (ignora a data em que foi aplicado). */
function loja_conteudo_normal(?array $c): string
{
    if (!$c) return '';
    $fc = $c['fotosCor'] ?? [];
    ksort($fc);
    return json_encode([
        'descricao' => trim((string)($c['descricao'] ?? '')),
        'imagens' => array_values($c['imagens'] ?? []),
        'fotosCor' => $fc,
        'videos' => array_values(array_map(fn($v) => $v['provedor'] . ':' . $v['id'], $c['videos'] ?? [])),
        'manuais' => array_values(array_map(fn($m) => $m['titulo'] . '|' . $m['url'], $c['manuais'] ?? [])),
        'abas' => array_values($c['abas'] ?? []),
        'avaliacoes' => trim((string)($c['avaliacoes'] ?? '')),
        'nota' => $c['nota'] ?? null,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function loja_iguais($a, $b): bool
{
    if (is_numeric($a) && is_numeric($b)) return abs((float)$a - (float)$b) < 0.005;
    return $a === $b;
}

function loja_resumo_produto(array $prod): array
{
    return [
        'id' => $prod['id'], 'nome' => $prod['nome'], 'url' => $prod['url'], 'categoria' => $prod['categoria'],
        'preco' => $prod['preco'], 'disponivel' => loja_disponivel($prod),
        'skus' => array_map(fn($s) => ['sku' => $s['sku'], 'nome' => $s['nome'], 'cor' => $s['cor'], 'preco' => $s['preco'], 'disponivel' => $s['disponivel']], loja_skus_validos($prod)),
        'imagem' => $prod['imagens'][0] ?? null,
        'conteudo' => $prod['conteudo'] ?? null,
        'descricao' => mb_substr($prod['descricao'], 0, 600),
        'ficha' => $prod['ficha'],
    ];
}

/** Valores da ficha da loja nos campos do site: [campo => número]. */
function loja_ficha_campos(array $ficha): array
{
    $r = [];
    foreach ($ficha as $rotulo => $valor) {
        foreach (LOJA_FICHA as $campo => $def) {
            if (isset($r[$campo]) || !preg_match($def['padrao'], $rotulo)) continue;
            if ($campo === 'potencia' && !preg_match('~\d\s*w\b~i', $valor)) continue;
            if ($campo === 'area' && preg_match('~\bm\b(?![²2])~u', $valor) && !preg_match('~m²|m2~u', $valor)) continue;
            $num = loja_numero($valor);
            if ($num !== null && $num > 0) $r[$campo] = $num;
        }
    }
    return $r;
}

/** Trechos onde dois textos diferem (para mostrar "antes → depois" sem despejar a página inteira). */
function loja_trecho_diferente(string $a, string $b, int $raio = 160): array
{
    $n = min(strlen($a), strlen($b));
    $i = 0;
    while ($i < $n && $a[$i] === $b[$i]) $i++;
    $ia = strlen($a) - 1; $ib = strlen($b) - 1;
    while ($ia > $i && $ib > $i && $a[$ia] === $b[$ib]) { $ia--; $ib--; }
    $corta = function (string $s, int $ini, int $fim) use ($raio) {
        $de = max(0, $ini - $raio);
        $ate = min(strlen($s), $fim + $raio);
        $t = mb_strcut($s, $de, $ate - $de, 'UTF-8');
        return ($de > 0 ? '… ' : '') . trim($t) . ($ate < strlen($s) ? ' …' : '');
    };
    return [$corta($a, $i, $ia), $corta($b, $i, $ib)];
}

/**
 * Gera a lista de diferenças. Cada uma: chave (identifica o "assunto"), tipo, grupo (para agrupar na tela),
 * url, id_produto, titulo, antes, depois.
 */
function loja_detectar(array $leituras, array $c, array $anterior): array
{
    $ind = loja_indice_catalogo($c);
    $coresBase = $c['coresBase'] ?? ['Cinza', 'Preto'];
    $ignorados = array_map('intval', $c['lojaIgnorados'] ?? []);
    $temBase = (bool)$anterior;
    $out = [];
    $add = function (array $m) use (&$out) { if (!isset($out[$m['chave']])) $out[$m['chave']] = $m; };

    $produtos = [];
    $porUrl = [];
    $galeriaFalhou = [];
    foreach ($leituras as $l) {
        $porUrl[$l['url']] = $l;
        if ($l['tipo'] === 'produto') {
            $d = json_decode($l['dados'], true);
            if (!isset($produtos[$d['id']])) $produtos[$d['id']] = $d; // mesmo produto em dois endereços: vale o primeiro
        }
    }
    // Fotos de cada cor (e vídeos que só aparecem nelas) entram no conteúdo do produto
    foreach ($leituras as $l) {
        if (!str_starts_with($l['url'], 'galeria:')) continue;
        $id = (int)$l['id_produto'];
        if ($l['tipo'] !== 'galeria') { $galeriaFalhou[$id] = true; continue; }
        if (!isset($produtos[$id])) continue;
        $g = json_decode($l['dados'], true);
        if ($g['imagens']) $produtos[$id]['conteudo']['fotosCor'][$g['cor']] = $g['imagens'];
        foreach ($g['videos'] as $vd) {
            if (!in_array($vd, $produtos[$id]['conteudo']['videos'], true)) $produtos[$id]['conteudo']['videos'][] = $vd;
        }
    }

    foreach ($produtos as $id => $prod) {
        $ant = isset($anterior[$prod['url']]) ? json_decode((string)$anterior[$prod['url']]['dados'], true) : null;

        if (!isset($ind[$id])) {
            if (in_array($id, $ignorados, true)) continue;
            $add(['chave' => "novo:$id", 'tipo' => 'novo_produto', 'grupo' => 'Produtos novos na loja', 'url' => $prod['url'], 'id_produto' => $id,
                  'titulo' => $prod['nome'], 'antes' => null, 'depois' => loja_resumo_produto($prod)]);
            continue;
        }

        foreach ($ind[$id] as $ref) {
            $v = $ref['variante'];
            $grupo = $ref['produto']['nome'];
            $rot = $v['nome'];
            $base = ['grupo' => $grupo, 'url' => $prod['url'], 'id_produto' => $id];

            if (trim((string)($v['url'] ?? ''), '/') !== $prod['url']) {
                $add($base + ['chave' => "url:$id", 'tipo' => 'url', 'titulo' => $rot, 'antes' => $v['url'] ?? null, 'depois' => $prod['url']]);
            }

            $precoLoja = loja_preco_base($prod, $coresBase);
            $precoSite = isset($v['preco']) && $v['preco'] ? (float)$v['preco'] : null;
            if (!loja_iguais($precoSite, $precoLoja)) {
                $add($base + ['chave' => "preco:$id", 'tipo' => 'preco', 'titulo' => $rot, 'antes' => $precoSite, 'depois' => $precoLoja]);
            }

            $dispLoja = loja_disponivel($prod);
            $dispSite = ($v['disponivel'] ?? true) !== false;
            if ($dispLoja !== $dispSite) {
                $add($base + ['chave' => "disp:$id", 'tipo' => 'disponibilidade', 'titulo' => $rot, 'antes' => $dispSite, 'depois' => $dispLoja]);
            }

            // Cores
            $coresLoja = loja_cores($prod);
            $coresSite = loja_cores_site($v);
            foreach ($coresLoja as $cor => $info) {
                if (!isset($coresSite[$cor])) {
                    $add($base + ['chave' => "cor:$id:$cor", 'tipo' => 'cor_nova', 'titulo' => "$rot · $cor", 'antes' => null,
                                  'depois' => ['cor' => $cor] + $info]);
                    continue;
                }
                if ($coresSite[$cor] !== $info['sku']) {
                    $add($base + ['chave' => "corsku:$id:$cor", 'tipo' => 'cor_codigo', 'titulo' => "$rot · $cor", 'antes' => $coresSite[$cor], 'depois' => $info['sku']]);
                }
                $pSite = loja_preco_cor_site($v, $cor, $coresBase);
                $pPadraoLoja = isset($v['coresExtra'][$cor]['preco']) ? null : loja_preco_cor_site($v, $cor, $coresBase, $precoLoja);
                if ($info['preco'] !== null && !loja_iguais($pSite, $info['preco']) && !loja_iguais($pPadraoLoja, $info['preco'])) {
                    $add($base + ['chave' => "precocor:$id:$cor", 'tipo' => 'preco_cor', 'titulo' => "$rot · $cor", 'antes' => $pSite, 'depois' => $info['preco']]);
                }
                $dSite = ($v['coresExtra'][$cor]['disponivel'] ?? true) !== false;
                if ($dSite !== $info['disponivel'] && $dispLoja) {
                    $add($base + ['chave' => "dispcor:$id:$cor", 'tipo' => 'disp_cor', 'titulo' => "$rot · $cor", 'antes' => $dSite, 'depois' => $info['disponivel']]);
                }
            }
            if ($coresLoja) {
                foreach ($coresSite as $cor => $sku) {
                    if (!isset($coresLoja[$cor])) $add($base + ['chave' => "cor:$id:$cor", 'tipo' => 'cor_removida', 'titulo' => "$rot · $cor", 'antes' => $sku, 'depois' => null]);
                }
            }

            // Descrição, fotos, vídeos e manuais da loja → página do produto no site
            $cLoja = $prod['conteudo'] ?? null;
            // se a galeria de alguma cor não carregou, não propõe nada (evita tirar fotos do site por erro de conexão)
            if ($cLoja && empty($galeriaFalhou[$id]) && ($cLoja['descricao'] !== '' || $cLoja['imagens'])) {
                $cSite = loja_conteudo_normal($v['conteudo'] ?? null);
                if ($cSite !== loja_conteudo_normal($cLoja)) {
                    $add($base + ['chave' => "conteudo:$id", 'tipo' => 'conteudo', 'titulo' => $rot, 'antes' => $v['conteudo'] ?? null, 'depois' => $cLoja]);
                }
            }

            // Ficha técnica (só dos climatizadores, usados na calculadora)
            if ($ref['grupo'] === 'modelos') {
                $mod = $ref['produto'];
                foreach (loja_ficha_campos($prod['ficha']) as $campo => $num) {
                    $atual = isset($mod[$campo]) ? (float)$mod[$campo] : null;
                    if (!loja_iguais($atual, $num)) {
                        $add(['chave' => "ficha:{$mod['id']}:$campo", 'tipo' => 'ficha', 'grupo' => $grupo, 'url' => $prod['url'], 'id_produto' => $id,
                              'titulo' => $mod['nome'] . ' · ' . LOJA_FICHA[$campo]['rotulo'],
                              'antes' => $atual, 'depois' => ['modelo' => $mod['id'], 'campo' => $campo, 'valor' => $num, 'texto' => $prod['ficha'][array_key_first(array_filter($prod['ficha'], fn($r) => (bool)preg_match(LOJA_FICHA[$campo]['padrao'], $r), ARRAY_FILTER_USE_KEY))] ?? '']]);
                    }
                }
            }
        }

        // Mudanças de conteúdo em relação à leitura anterior (só informam)
        if ($temBase && $ant) {
            $g = isset($ind[$id]) ? $ind[$id][0]['produto']['nome'] : $prod['nome'];
            $b = ['grupo' => $g, 'url' => $prod['url'], 'id_produto' => $id];
            if ($ant['nome'] !== $prod['nome']) $add($b + ['chave' => "nome:$id:" . md5($prod['nome']), 'tipo' => 'nome', 'titulo' => $prod['nome'], 'antes' => $ant['nome'], 'depois' => $prod['nome']]);
            // descrição, fotos e vídeos: comparados com o cadastro (mudança "conteudo"), não com a leitura anterior
        }
    }

    // Produtos do cadastro que não apareceram na loja
    foreach ($ind as $id => $refs) {
        if (isset($produtos[$id])) continue;
        foreach ($refs as $ref) {
            $v = $ref['variante'];
            $l = $porUrl[trim((string)($v['url'] ?? ''), '/')] ?? null;
            if (!$l || $l['tipo'] === 'falha' || (int)$l['http'] >= 500) continue; // sem certeza: não acusa
            if (($v['disponivel'] ?? true) === false) continue; // já está como indisponível no site
            $motivo = $l['tipo'] === 'http' ? 'A página do produto respondeu ' . $l['erro'] : 'O endereço não mostra mais este produto';
            $add(['chave' => "removido:$id", 'tipo' => 'removido', 'grupo' => $ref['produto']['nome'], 'url' => $l['url'], 'id_produto' => $id,
                  'titulo' => $v['nome'], 'antes' => true, 'depois' => $motivo]);
        }
    }

    // Páginas institucionais da loja (garantia, trocas, envio...) e páginas novas
    foreach ($leituras as $l) {
        if ($l['tipo'] !== 'pagina' || !$temBase) continue;
        $d = json_decode($l['dados'], true);
        $ant = isset($anterior[$l['url']]) ? json_decode((string)$anterior[$l['url']]['dados'], true) : null;
        $nome = $d['titulo'] ?: ($l['url'] ?: 'Página inicial');
        if (!$ant) {
            $add(['chave' => 'pagnova:' . $l['url'], 'tipo' => 'pagina_nova', 'grupo' => 'Páginas da loja', 'url' => $l['url'], 'id_produto' => null,
                  'titulo' => $nome, 'antes' => null, 'depois' => mb_substr($d['texto'], 0, 400)]);
        } elseif (in_array(strtolower($d['categoria']), ['extra', 'contato'], true) && $ant['texto'] !== $d['texto']) {
            [$ta, $td] = loja_trecho_diferente($ant['texto'], $d['texto']);
            $add(['chave' => 'pag:' . $l['url'] . ':' . md5($d['texto']), 'tipo' => 'pagina', 'grupo' => 'Páginas da loja', 'url' => $l['url'], 'id_produto' => null,
                  'titulo' => $nome, 'antes' => $ta, 'depois' => $td]);
        }
    }
    return array_values($out);
}

/** Grava as diferenças sem duplicar: mesma mudança pendente fica como está; ignorada com o mesmo valor não volta. */
function loja_registrar_mudancas(int $vid, array $detectadas, array $vistos, bool $semFalhas): int
{
    $novas = 0;
    $chaves = [];
    foreach ($detectadas as $m) {
        $chaves[$m['chave']] = true;
        $depois = json_encode($m['depois'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $pend = q1("SELECT id, depois FROM loja_mudancas WHERE chave = ? AND status = 'pendente' ORDER BY id DESC LIMIT 1", [$m['chave']]);
        if ($pend && $pend['depois'] === $depois) continue;
        if ($pend) atualizar('loja_mudancas', (int)$pend['id'], ['status' => 'substituida', 'nota' => 'A loja mudou de novo; veja a mudança mais recente.', 'decidido_em' => agora()]);
        elseif (qv("SELECT COUNT(*) FROM loja_mudancas WHERE chave = ? AND status = 'ignorada' AND depois = ?", [$m['chave'], $depois])) continue;
        inserir('loja_mudancas', [
            'verificacao_id' => $vid, 'chave' => $m['chave'], 'tipo' => $m['tipo'], 'grupo' => mb_substr($m['grupo'], 0, 190),
            'url' => $m['url'], 'id_produto' => $m['id_produto'], 'titulo' => mb_substr($m['titulo'], 0, 255),
            'antes' => json_encode($m['antes'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'depois' => $depois,
            'status' => 'pendente', 'criado_em' => agora(),
        ]);
        $novas++;
    }
    // Pendências que deixaram de existir (a loja voltou ao valor do site, ou alguém já ajustou)
    foreach (q("SELECT id, chave, tipo, id_produto FROM loja_mudancas WHERE status = 'pendente'")->fetchAll() as $p) {
        if (isset($chaves[$p['chave']]) || in_array($p['tipo'], LOJA_INFORMATIVAS, true)) continue;
        if (!$semFalhas && !($p['id_produto'] && isset($vistos[(int)$p['id_produto']]))) continue;
        atualizar('loja_mudancas', (int)$p['id'], ['status' => 'substituida', 'nota' => 'Não aparece mais: site e loja já estão iguais.', 'decidido_em' => agora()]);
    }
    return $novas;
}

/* =====================================================================
 * Aprovação
 * ===================================================================== */

function loja_pendentes(): int
{
    try { return (int)qv("SELECT COUNT(*) FROM loja_mudancas WHERE status = 'pendente'"); }
    catch (Throwable $e) { return 0; }
}

/** Executa uma alteração no cadastro com trava de arquivo (duas pessoas aprovando ao mesmo tempo). */
function loja_com_trava(callable $fn)
{
    $dir = RAIZ . '/armazenamento';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $h = fopen($dir . '/produtos.lock', 'c');
    flock($h, LOCK_EX);
    try { return $fn(); }
    finally { flock($h, LOCK_UN); fclose($h); }
}

/** Remove preços próprios de cor que ficaram iguais à regra (preço base + acréscimo). */
function loja_limpar_cores(array &$v, array $coresBase): void
{
    if (empty($v['coresExtra'])) { unset($v['coresExtra']); return; }
    $cores = loja_cores_site($v);
    foreach ($v['coresExtra'] as $cor => &$info) {
        if (!isset($cores[$cor])) { $info = null; continue; }
        if (isset($info['preco']) && isset($v['preco']) && loja_iguais($info['preco'], (float)$v['preco'] + (in_array($cor, $coresBase, true) ? 0 : (float)($v['acrescimo'] ?? 0)))) unset($info['preco']);
        if (($info['disponivel'] ?? true) === true) unset($info['disponivel']);
        if (!$info) $info = null;
    }
    unset($info);
    $v['coresExtra'] = array_filter($v['coresExtra'], fn($i) => $i !== null);
    if (!$v['coresExtra']) unset($v['coresExtra']);
}

/**
 * Aplica (ou marca como vistas) as mudanças escolhidas.
 * Devolve ['aplicadas' => n, 'conflitos' => [msg], 'puladas' => [msg]].
 */
function loja_aplicar(array $ids, int $uid): array
{
    return loja_com_trava(function () use ($ids, $uid) {
        $c = catalogo_bruto();
        $coresBase = $c['coresBase'] ?? ['Cinza', 'Preto'];
        $r = ['aplicadas' => 0, 'conflitos' => [], 'puladas' => [], 'conteudos' => 0];
        $mudouCadastro = false;
        $mudouPreco = false;
        $decididas = [];

        foreach ($ids as $id) {
            $m = q1("SELECT * FROM loja_mudancas WHERE id = ? AND status = 'pendente'", [(int)$id]);
            if (!$m) continue;
            $rotulo = $m['titulo'] . ' (' . (LOJA_TIPOS[$m['tipo']] ?? $m['tipo']) . ')';
            if ($m['tipo'] === 'novo_produto') { $r['puladas'][] = $rotulo . ': use "Adicionar ao site" no próprio item.'; continue; }
            $antes = json_decode((string)$m['antes'], true);
            $depois = json_decode((string)$m['depois'], true);

            if (in_array($m['tipo'], LOJA_INFORMATIVAS, true)) {
                $decididas[(int)$m['id']] = 'Visto';
                $r['aplicadas']++;
                continue;
            }

            $erro = null;
            if ($m['tipo'] === 'ficha') {
                $achou = false;
                foreach ($c['modelos'] as &$mod) {
                    if ($mod['id'] !== $depois['modelo']) continue;
                    $achou = true;
                    $atual = isset($mod[$depois['campo']]) ? (float)$mod[$depois['campo']] : null;
                    if (!loja_iguais($atual, $antes)) { $erro = 'o valor no site mudou desde a verificação'; break; }
                    $mod[$depois['campo']] = $depois['valor'] == (int)$depois['valor'] ? (int)$depois['valor'] : $depois['valor'];
                    if ($depois['campo'] === 'potencia') $mod['potenciaEstimada'] = false;
                }
                unset($mod);
                if (!$achou) $erro = 'o modelo não existe mais no cadastro';
            } else {
                $refs = loja_indice_catalogo($c)[(int)$m['id_produto']] ?? [];
                if (!$refs) $erro = 'o produto não está mais vinculado no cadastro';
                foreach ($refs as $ref) {
                    $v = &$c[$ref['grupo']][$ref['p']]['variantes'][$ref['v']];
                    $cor = is_array($depois) && isset($depois['cor']) ? $depois['cor'] : (str_contains($m['chave'], ':') ? explode(':', $m['chave'], 3)[2] ?? null : null);
                    $cores = loja_cores_site($v);
                    switch ($m['tipo']) {
                        case 'preco':
                            $atual = isset($v['preco']) && $v['preco'] ? (float)$v['preco'] : null;
                            if (!loja_iguais($atual, $antes)) { $erro = 'o preço no site mudou desde a verificação'; break; }
                            $v['preco'] = $depois === null ? null : ((float)$depois == (int)$depois ? (int)$depois : (float)$depois);
                            $mudouPreco = true;
                            break;
                        case 'disponibilidade':
                        case 'removido':
                            $atual = ($v['disponivel'] ?? true) !== false;
                            if ($atual !== ($m['tipo'] === 'removido' ? true : $antes)) { $erro = 'a disponibilidade no site mudou desde a verificação'; break; }
                            $v['disponivel'] = $m['tipo'] === 'removido' ? false : (bool)$depois;
                            break;
                        case 'url':
                            if (trim((string)($v['url'] ?? ''), '/') !== trim((string)$antes, '/')) { $erro = 'o endereço no site mudou desde a verificação'; break; }
                            $v['url'] = $depois;
                            break;
                        case 'cor_nova':
                            if (isset($cores[$cor])) { $erro = 'a cor já existe no site'; break; }
                            $v['cores'] = trim(($v['cores'] ?? '') . ' ' . $cor . ':' . (int)$depois['sku']);
                            if ($depois['preco'] !== null) $v['coresExtra'][$cor]['preco'] = $depois['preco'];
                            if (!$depois['disponivel']) $v['coresExtra'][$cor]['disponivel'] = false;
                            $mudouPreco = true;
                            break;
                        case 'cor_removida':
                            if (!isset($cores[$cor])) { $erro = 'a cor já não está no site'; break; }
                            unset($cores[$cor], $v['coresExtra'][$cor]);
                            $v['cores'] = implode(' ', array_map(fn($k, $s) => "$k:$s", array_keys($cores), $cores));
                            if ($v['cores'] === '') unset($v['cores']);
                            break;
                        case 'cor_codigo':
                            if (($cores[$cor] ?? null) !== (int)$antes) { $erro = 'o código da cor no site mudou desde a verificação'; break; }
                            $cores[$cor] = (int)$depois;
                            $v['cores'] = implode(' ', array_map(fn($k, $s) => "$k:$s", array_keys($cores), $cores));
                            break;
                        case 'preco_cor':
                            if (!isset($cores[$cor])) { $erro = 'a cor não está mais no site'; break; }
                            if (!loja_iguais(loja_preco_cor_site($v, $cor, $coresBase), $antes)) { $erro = 'o preço da cor no site mudou desde a verificação'; break; }
                            $v['coresExtra'][$cor]['preco'] = $depois;
                            $mudouPreco = true;
                            break;
                        case 'conteudo':
                            if (loja_conteudo_normal($v['conteudo'] ?? null) !== loja_conteudo_normal($antes)) { $erro = 'o conteúdo no site mudou desde a verificação'; break; }
                            $v['conteudo'] = $depois;
                            $v['conteudoEm'] = date('d/m/Y');
                            break;
                        case 'disp_cor':
                            if (!isset($cores[$cor])) { $erro = 'a cor não está mais no site'; break; }
                            if ((($v['coresExtra'][$cor]['disponivel'] ?? true) !== false) !== $antes) { $erro = 'a disponibilidade da cor mudou desde a verificação'; break; }
                            $v['coresExtra'][$cor]['disponivel'] = (bool)$depois;
                            break;
                        default:
                            $erro = 'tipo de mudança desconhecido';
                    }
                    if (!$erro) loja_limpar_cores($v, $coresBase);
                    unset($v);
                    if ($erro) break;
                }
            }

            if ($erro) { $r['conflitos'][] = $rotulo . ': ' . $erro . '. Rode a verificação de novo.'; continue; }
            $decididas[(int)$m['id']] = 'Aplicada no site';
            if ($m['tipo'] === 'conteudo') $r['conteudos']++;
            $mudouCadastro = true;
            $r['aplicadas']++;
        }

        if ($mudouCadastro) {
            if ($mudouPreco) $c['dataPrecos'] = date('d/m/Y');
            salvar_catalogo($c);
        }
        foreach ($decididas as $id => $nota) {
            atualizar('loja_mudancas', $id, ['status' => 'aplicada', 'nota' => $nota, 'decidido_por' => $uid, 'decidido_em' => agora()]);
        }
        if ($decididas) registrar_atividade('loja.aplicar', count($decididas) . ' mudança(s) da loja aprovada(s): ' . implode(', ', array_keys($decididas)), $uid);
        return $r;
    });
}

function loja_ignorar(array $ids, int $uid, bool $sempre = false): int
{
    $n = 0;
    foreach ($ids as $id) {
        $m = q1("SELECT * FROM loja_mudancas WHERE id = ? AND status = 'pendente'", [(int)$id]);
        if (!$m) continue;
        if ($sempre && $m['tipo'] === 'novo_produto') {
            loja_com_trava(function () use ($m) {
                $c = catalogo_bruto();
                $c['lojaIgnorados'] = array_values(array_unique(array_merge(array_map('intval', $c['lojaIgnorados'] ?? []), [(int)$m['id_produto']])));
                salvar_catalogo($c);
            });
        }
        atualizar('loja_mudancas', (int)$m['id'], ['status' => 'ignorada', 'nota' => $sempre ? 'Ignorar sempre' : 'Ignorada', 'decidido_por' => $uid, 'decidido_em' => agora()]);
        $n++;
    }
    if ($n) registrar_atividade('loja.ignorar', "$n mudança(s) da loja ignorada(s)" . ($sempre ? ' (sempre)' : ''), $uid);
    return $n;
}

/** Monta uma versão (variante) do cadastro a partir do resumo do produto da loja. */
function loja_variante_de(array $resumo, string $nome, array $coresBase): array
{
    $v = ['nome' => $nome, 'preco' => null, 'idProd' => (int)$resumo['id'], 'url' => $resumo['url'], 'disponivel' => (bool)$resumo['disponivel']];
    if (!empty($resumo['conteudo'])) { $v['conteudo'] = $resumo['conteudo']; $v['conteudoEm'] = date('d/m/Y'); }
    $comCor = array_values(array_filter($resumo['skus'], fn($s) => !empty($s['cor'])));
    $vistas = [];
    $comCor = array_values(array_filter($comCor, function ($s) use (&$vistas) { if (isset($vistas[$s['cor']])) return false; return $vistas[$s['cor']] = true; }));
    $preco = loja_preco_base(['skus' => array_map(fn($s) => $s + ['tensao' => null], $resumo['skus']), 'preco' => $resumo['preco']], $coresBase);
    $v['preco'] = $preco === null ? null : ((float)$preco == (int)$preco ? (int)$preco : $preco);
    if ($comCor) {
        // acréscimo mais comum das cores fora da base
        $difs = [];
        foreach ($comCor as $s) if (!in_array($s['cor'], $coresBase, true) && $s['preco'] && $preco) $difs[] = (string)round($s['preco'] - $preco, 2);
        $acr = $difs ? (float)array_search(max($c = array_count_values($difs)), $c) : 0.0;
        if ($acr > 0) $v['acrescimo'] = $acr == (int)$acr ? (int)$acr : $acr;
        $v['cores'] = implode(' ', array_map(fn($s) => $s['cor'] . ':' . $s['sku'], $comCor));
        foreach ($comCor as $s) {
            if ($s['preco'] !== null) $v['coresExtra'][$s['cor']]['preco'] = $s['preco'];
            if (!$s['disponivel']) $v['coresExtra'][$s['cor']]['disponivel'] = false;
        }
        loja_limpar_cores($v, $coresBase);
    }
    return $v;
}

/**
 * Produto novo da loja → site. $op:
 *  acao = 'novo'     → categoria, nome, descricao
 *  acao = 'variante' → produto (slug existente), nome_versao, agua, litros
 */
function loja_adicionar_produto(int $mid, array $op, int $uid): string
{
    $m = q1("SELECT * FROM loja_mudancas WHERE id = ? AND status = 'pendente' AND tipo = 'novo_produto'", [$mid]);
    if (!$m) throw new RuntimeException('Esta mudança já foi decidida.');
    $res = json_decode((string)$m['depois'], true);

    $msg = loja_com_trava(function () use ($res, $op) {
        $c = catalogo_bruto();
        $coresBase = $c['coresBase'] ?? ['Cinza', 'Preto'];
        if (isset(loja_indice_catalogo($c)[(int)$res['id']])) throw new RuntimeException('Este produto da loja já está no cadastro do site.');

        if (($op['acao'] ?? '') === 'variante') {
            foreach (['modelos', 'outros'] as $g) {
                foreach ($c[$g] as $pi => $p) {
                    if ($p['slug'] !== ($op['produto'] ?? '')) continue;
                    $v = loja_variante_de($res, trim((string)($op['nome_versao'] ?? '')) ?: $res['nome'], $coresBase);
                    if ($g === 'modelos') {
                        $v['agua'] = ($op['agua'] ?? '') === 'rede' ? 'rede' : 'reservatorio';
                        if ($v['agua'] === 'reservatorio' && (int)($op['litros'] ?? 0) > 0) $v['litros'] = (int)$op['litros'];
                    }
                    if (!empty($res['imagem'])) $v['imagem'] = $res['imagem'];
                    $c[$g][$pi]['variantes'][] = $v;
                    salvar_catalogo($c);
                    return 'Adicionado como versão de ' . $p['nome'];
                }
            }
            throw new RuntimeException('Escolha o produto do site que vai receber esta versão.');
        }

        $nome = trim((string)($op['nome'] ?? '')) ?: $res['nome'];
        $cats = array_column($c['categorias'], 'id');
        $categoria = in_array($op['categoria'] ?? '', $cats, true) ? $op['categoria'] : ($cats[0] ?? 'climatizadores');
        if ($categoria === 'climatizadores') throw new RuntimeException('Climatizador novo entra na calculadora e precisa de ficha completa: adicione como versão de um modelo existente ou peça o cadastro do modelo ao desenvolvedor.');
        $slugs = array_merge(array_column($c['modelos'], 'slug'), array_column($c['outros'], 'slug'));
        $slug = $base = slugify($nome) ?: 'produto-' . $res['id'];
        for ($i = 2; in_array($slug, $slugs, true); $i++) $slug = $base . '-' . $i;
        $c['outros'][] = [
            'slug' => $slug, 'nome' => $nome, 'categoria' => $categoria,
            'imagem' => $res['imagem'] ?? '',
            'descricao' => trim((string)($op['descricao'] ?? '')) ?: mb_substr($res['descricao'], 0, 300),
            'variantes' => [loja_variante_de($res, $nome, $coresBase)],
        ];
        salvar_catalogo($c);
        return 'Adicionado ao catálogo como ' . $nome;
    });

    atualizar('loja_mudancas', $mid, ['status' => 'aplicada', 'nota' => $msg, 'decidido_por' => $uid, 'decidido_em' => agora()]);
    registrar_atividade('loja.aplicar', 'Produto da loja #' . $res['id'] . ' — ' . $msg, $uid);
    return $msg;
}

/* =====================================================================
 * Apresentação
 * ===================================================================== */

function loja_valor_legivel(string $tipo, $valor): string
{
    if ($valor === null) return '—';
    switch ($tipo) {
        case 'preco': case 'preco_cor': return is_numeric($valor) ? moeda((float)$valor) : 'Sob consulta';
        case 'disponibilidade': case 'disp_cor': return $valor ? 'Disponível' : 'Indisponível';
        case 'removido': return $valor === true ? 'No site como disponível' : (string)$valor;
        case 'cor_nova':
            return 'Código ' . $valor['sku'] . ($valor['preco'] !== null ? ' · ' . moeda((float)$valor['preco']) : '') . ($valor['disponivel'] ? '' : ' · indisponível');
        case 'cor_removida': return 'Código ' . $valor;
        case 'cor_codigo': return 'Código ' . $valor;
        case 'ficha':
            if (is_array($valor)) return rtrim(rtrim(number_format((float)$valor['valor'], 2, ',', '.'), '0'), ',') . ' ' . LOJA_FICHA[$valor['campo']]['unidade'] . ($valor['texto'] ? ' (loja: "' . $valor['texto'] . '")' : '');
            return rtrim(rtrim(number_format((float)$valor, 2, ',', '.'), '0'), ',');
        case 'imagens': return count((array)$valor) . ' foto(s)';
        default: return is_scalar($valor) ? (string)$valor : json_encode($valor, JSON_UNESCAPED_UNICODE);
    }
}

/** O que muda no conteúdo (descrição, fotos, vídeos, manuais), em frases curtas para o painel. */
function loja_resumo_conteudo(?array $antes, array $depois): array
{
    $a = $antes ?: ['descricao' => '', 'imagens' => [], 'videos' => [], 'manuais' => []];
    $r = [];
    $da = trim((string)($a['descricao'] ?? '')); $dd = trim((string)$depois['descricao']);
    if ($dd === '') $r[] = 'Descrição: a loja não tem';
    elseif ($da === '') $r[] = 'Descrição: nova (' . number_format(mb_strlen(strip_tags($dd)), 0, ',', '.') . ' caracteres)';
    elseif ($da !== $dd) $r[] = 'Descrição: alterada';
    else $r[] = 'Descrição: igual';
    $conta = function (string $rot, array $x, array $y, callable $chave) use (&$r) {
        $kx = array_map($chave, $x); $ky = array_map($chave, $y);
        $novas = count(array_diff($ky, $kx)); $saem = count(array_diff($kx, $ky));
        $txt = $rot . ': ' . count($y);
        if ($novas || $saem) $txt .= ' (' . implode(', ', array_filter([$novas ? "$novas nova(s)" : '', $saem ? "$saem sai(em)" : ''])) . ')';
        elseif ($kx !== $ky) $txt .= ' (nova ordem)';
        $r[] = $txt;
    };
    $conta('Fotos', $a['imagens'] ?? [], $depois['imagens'], fn($x) => $x);
    $conta('Vídeos', $a['videos'] ?? [], $depois['videos'], fn($x) => $x['provedor'] . ':' . $x['id']);
    $conta('Manuais', $a['manuais'] ?? [], $depois['manuais'], fn($x) => $x['url']);
    $fc = $depois['fotosCor'] ?? [];
    if ($fc) {
        $total = array_sum(array_map('count', $fc));
        $r[] = 'Fotos por cor: ' . count($fc) . ' cor(es), ' . $total . ' foto(s)' . (($a['fotosCor'] ?? []) == $fc ? '' : ' (' . (($a['fotosCor'] ?? []) ? 'alteradas' : 'novas') . ')');
    }
    if (!empty($depois['abas'])) $r[] = 'Outras abas: ' . implode(', ', array_column($depois['abas'], 'titulo'));
    $r[] = !empty($depois['avaliacoes']) ? 'Avaliações de clientes: sim' . (!empty($depois['nota']) ? ' (' . $depois['nota']['quantidade'] . ', média ' . number_format($depois['nota']['media'], 1, ',', '') . ')' : '') : 'Avaliações de clientes: nenhuma na loja';
    return $r;
}

function loja_miniatura_video(array $v): string
{
    return $v['provedor'] === 'youtube' ? 'https://img.youtube.com/vi/' . rawurlencode($v['id']) . '/mqdefault.jpg' : '';
}

function loja_link_video(array $v): string
{
    return $v['provedor'] === 'youtube' ? 'https://www.youtube.com/watch?v=' . rawurlencode($v['id']) : 'https://vimeo.com/' . rawurlencode($v['id']);
}
