<?php
declare(strict_types=1);

/*
 * IMPORTADOR DO WORDPRESS
 * Lê as notícias pela API pública do site antigo (wp-json), em lotes de 10,
 * e cria/atualiza as notícias no novo sistema.
 */

/** Baixa uma imagem do site antigo para a biblioteca (uma vez só por endereço). */
function importar_imagem(string $url, string $alt, ?int $uid): ?int
{
    $url = html_entity_decode($url, ENT_QUOTES, 'UTF-8');
    if (!preg_match('~^https?://~', $url)) return null;
    $ja = q1('SELECT id FROM midias WHERE origem = ? OR url_externa = ?', [$url, $url]);
    if ($ja) return (int)$ja['id'];
    // tenta a versão original (sem o sufixo -800x600 do WordPress)
    $tentativas = array_unique([preg_replace('~-\d{2,4}x\d{2,4}(\.\w+)$~', '$1', $url), $url]);
    foreach ($tentativas as $t) {
        try {
            [$cod, $corpo] = http_baixar($t, 40);
            if ($cod !== 200 || strlen($corpo) < 100) continue;
            $tmp = RAIZ . '/armazenamento/tmp/' . nome_aleatorio();
            file_put_contents($tmp, $corpo);
            try {
                $m = processar_imagem($tmp, basename(parse_url($t, PHP_URL_PATH) ?: 'imagem'), $uid, $alt);
            } finally {
                @unlink($tmp);
            }
            atualizar('midias', (int)$m['id'], ['origem' => $url]);
            return (int)$m['id'];
        } catch (Throwable $e) {
            continue;
        }
    }
    return registrar_midia_externa($url, $alt); // não conseguiu baixar: mantém o endereço original
}

/** O Elementor guarda vídeos em data-settings; convertemos em iframe antes de limpar o HTML. */
function extrair_videos_elementor(string $html): string
{
    return preg_replace_callback('~<(\w+)([^>]*?)data-settings="([^"]*)"([^>]*)>~', function ($m) {
        $cfg = html_entity_decode($m[3], ENT_QUOTES, 'UTF-8');
        $iframe = '';
        if (preg_match('~"(?:youtube_url|vimeo_url|external_url)"\s*:\s*"([^"]+)"~', $cfg, $u)) {
            $link = stripslashes($u[1]);
            if (identificar_video($link)) $iframe = '<iframe src="' . htmlspecialchars($link, ENT_QUOTES) . '"></iframe>';
        }
        return '<' . $m[1] . $m[2] . $m[4] . '>' . $iframe;
    }, $html) ?? $html;
}

function classificar_categoria(string $titulo, array $catsWp): string
{
    if (in_array(111, $catsWp, true)) return 'cases';
    $t = mb_strtolower($titulo);
    if (preg_match('~\bcase\b|sucesso no cultivo~u', $t)) return 'cases';
    if (preg_match('~lançamento|lancamento|novos modelos|novo purificador|novos suportes~u', $t)) return 'lancamentos';
    if (preg_match('~feira|expo|evento|campeonato|fipan|fisp|superminas|construsul|eletrolar|tecnot[eê]xtil|afubra|ahr |casar|enfort|outdoor|show~u', $t)) return 'eventos-e-feiras';
    if (preg_match('~\?|como |por que|guia|entenda|dicas|benef[ií]cios|diferença|solução|soluções para|climatização (de|em) ~u', $t)) return 'artigos';
    return 'noticias';
}

function importar_lote_wordpress(int $pagina, bool $baixarImagens, ?int $uid): array
{
    $api = rtrim((string)config('wordpress_api'), '/');
    $url = $api . '/posts?per_page=10&page=' . $pagina . '&orderby=date&order=desc&_embed=wp:featuredmedia';
    [$cod, $corpo, $h] = http_baixar($url, 60);
    if ($cod === 400 && $pagina > 1) return ['fim' => true, 'pagina' => $pagina, 'log' => []];
    if ($cod !== 200) throw new RuntimeException("O site antigo respondeu com erro $cod. Verifique o endereço da API em config.php.");
    $posts = json_decode($corpo, true);
    if (!is_array($posts)) throw new RuntimeException('Resposta inesperada da API do WordPress.');

    $totalPaginas = (int)($h['x-wp-totalpages'] ?? 1);
    $total = (int)($h['x-wp-total'] ?? count($posts));
    $catIds = array_column(categorias(), 'id', 'slug');
    $log = [];
    $cont = ['novas' => 0, 'atualizadas' => 0, 'mantidas' => 0, 'revisao' => 0];

    foreach ($posts as $p) {
        $wpId = (int)$p['id'];
        $titulo = trim(html_entity_decode(strip_tags($p['title']['rendered'] ?? ''), ENT_QUOTES, 'UTF-8')) ?: 'Sem título';
        $existente = q1('SELECT id, criado_em, atualizado_em, status FROM noticias WHERE wp_id = ?', [$wpId]);
        if ($existente && $existente['atualizado_em'] > $existente['criado_em'] && $existente['status'] !== 'revisao') {
            $cont['mantidas']++;
            $log[] = ['tipo' => 'info', 'msg' => "Mantida (já editada no painel): $titulo"];
            continue;
        }

        $html = extrair_videos_elementor((string)($p['content']['rendered'] ?? ''));
        $conteudo = sanitizar_html($html);

        // Imagens dentro do texto
        if ($baixarImagens) {
            $conteudo = preg_replace_callback('~<img([^>]*?)src="([^"]+)"([^>]*)>~', function ($m) use ($uid) {
                preg_match('~alt="([^"]*)"~', $m[0], $a);
                $mid = importar_imagem($m[2], html_entity_decode($a[1] ?? '', ENT_QUOTES, 'UTF-8'), $uid);
                if (!$mid) return $m[0];
                $md = midia_por_id_fresca($mid);
                return '<img src="' . e(midia_url($md, 1600)) . '" alt="' . e($a[1] ?? '') . '" data-midia="' . $mid . '" loading="lazy">';
            }, $conteudo) ?? $conteudo;
        }
        // Remove parágrafos duplicados em sequência (comum no Elementor)
        $conteudo = preg_replace('~(<p>(.{20,}?)</p>)\s*<p>\2</p>~su', '$1', $conteudo) ?? $conteudo;

        $capaId = null;
        $capaUrl = $p['_embedded']['wp:featuredmedia'][0]['source_url'] ?? null;
        if ($capaUrl) {
            $alt = $p['_embedded']['wp:featuredmedia'][0]['alt_text'] ?? '';
            $capaId = $baixarImagens ? importar_imagem($capaUrl, $alt ?: $titulo, $uid) : registrar_midia_externa($capaUrl, $alt ?: $titulo);
        }

        $termos = termos_sensiveis_em($titulo . ' ' . $conteudo);
        $status = $termos ? 'revisao' : 'publicada';
        $slugWp = rawurldecode((string)$p['slug']);
        $catSlug = classificar_categoria($titulo, array_map('intval', $p['categories'] ?? []));
        $data = date('Y-m-d H:i:s', strtotime((string)$p['date']));

        $dados = [
            'titulo' => mb_substr($titulo, 0, 255),
            'resumo' => texto_curto((string)($p['excerpt']['rendered'] ?? ''), 300),
            'conteudo' => $conteudo,
            'capa_id' => $capaId,
            'categoria_id' => $catIds[$catSlug] ?? null,
            'status' => $status,
            'publicar_em' => $data,
            'nota_revisao' => $termos ? 'Importada do site antigo. O texto menciona: ' . implode(', ', $termos) . '. Revise as alegações de saúde antes de publicar novamente.' : null,
            'wp_id' => $wpId,
            'wp_slug' => $slugWp,
        ];
        $agora = agora();
        if ($existente) {
            atualizar('noticias', (int)$existente['id'], $dados + ['atualizado_em' => $existente['criado_em']]);
            $cont['atualizadas']++;
        } else {
            // mantém o endereço antigo (bom para o Google), corrigindo os que vieram com erro
            $base = preg_match('~^elementor-\d+$|^oape-~', $slugWp) ? $titulo : $slugWp;
            $slug = slug_unico($base);
            inserir('noticias', $dados + ['slug' => $slug, 'autor_id' => null, 'criado_em' => $agora, 'atualizado_em' => $agora]);
            $cont['novas']++;
        }
        if ($termos) {
            $cont['revisao']++;
            $log[] = ['tipo' => 'aviso', 'msg' => "Para revisão (saúde): $titulo"];
        } else {
            $log[] = ['tipo' => 'ok', 'msg' => $titulo];
        }
    }
    registrar_atividade('sistema.importar', "página $pagina/$totalPaginas: " . json_encode($cont));
    return ['pagina' => $pagina, 'paginas' => $totalPaginas, 'total' => $total, 'fim' => $pagina >= $totalPaginas,
        'contagem' => $cont, 'log' => $log, 'importadas' => (int)qv('SELECT COUNT(*) FROM noticias WHERE wp_id IS NOT NULL')];
}

/* ---------------------------------------------------------------
 * CÓPIA DAS IMAGENS ORIGINAIS
 * Banners, fotos de produtos, logos e PDFs ainda vêm de
 * joape.com.br/wp-content/uploads. Esta rotina copia tudo para
 * /uploads/originais e transforma as capas externas em mídias locais,
 * para o site continuar completo quando o WordPress for desligado.
 * --------------------------------------------------------------- */

function lista_originais(): array
{
    $nomes = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(RAIZ . '/app', FilesystemIterator::SKIP_DOTS));
    foreach ($it as $arq) {
        if ($arq->getExtension() !== 'php') continue;
        preg_match_all("~upl\\('([\\w.\\-]+)'\\)~", (string)file_get_contents($arq->getPathname()), $m);
        foreach ($m[1] as $n) $nomes[$n] = true;
    }
    foreach (['produtos.json', 'conteudo-inicial.json'] as $j) {
        preg_match_all('~' . preg_quote(UPL, '~') . '([\w.\-]+)~', (string)file_get_contents($j === 'produtos.json' ? catalogo_arquivo() : RAIZ . '/dados/' . $j), $m);
        foreach ($m[1] as $n) $nomes[$n] = true;
    }
    foreach (materiais() as $mt) if (preg_match('~/([\w.\-]+\.pdf)$~', $mt['url'], $m)) $nomes[$m[1]] = true;
    // Fotos dos produtos trazidas da loja virtual (aprovadas na Sincronização) → uploads/originais/loja/
    preg_match_all('~' . preg_quote(LOJA_IMG, '~') . '([\w.\-]+\.(?:jpe?g|png|webp|gif))~i', (string)json_encode(catalogo_bruto(), JSON_UNESCAPED_SLASHES), $m);
    foreach ($m[1] as $n) $nomes['loja/' . $n] = true;
    return array_keys($nomes);
}

function situacao_originais(): array
{
    $todos = lista_originais();
    $faltam = array_values(array_filter($todos, fn($n) => !is_file(RAIZ . '/uploads/originais/' . $n)));
    $externas = (int)qv("SELECT COUNT(*) FROM midias WHERE url_externa LIKE ?", [UPL . '%']);
    return ['total' => count($todos), 'faltam' => $faltam, 'externas' => $externas];
}

function copiar_originais_lote(?int $uid, bool $reiniciar = false): array
{
    @set_time_limit(300);
    $dir = RAIZ . '/uploads/originais';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $arqFalhas = RAIZ . '/armazenamento/originais-falhas.json';
    if ($reiniciar) {
        @unlink($arqFalhas);
        q("UPDATE midias SET origem = NULL WHERE origem LIKE 'falhou:%'");
    }
    $falhas = is_file($arqFalhas) ? (json_decode((string)file_get_contents($arqFalhas), true) ?: []) : [];
    $log = [];

    $fila = array_values(array_filter(situacao_originais()['faltam'], fn($n) => empty($falhas[$n])));
    foreach (array_slice($fila, 0, 8) as $nome) {
        try {
            $daLoja = str_starts_with($nome, 'loja/');
            [$cod, $corpo] = http_baixar($daLoja ? LOJA_IMG . rawurlencode(substr($nome, 5)) : UPL . rawurlencode($nome), 60);
            if ($cod !== 200 || $corpo === '') throw new RuntimeException("servidor respondeu $cod");
            $tmp = RAIZ . '/armazenamento/tmp/' . nome_aleatorio();
            file_put_contents($tmp, $corpo);
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
            if (!isset(TIPOS_IMAGEM[$mime]) && $mime !== 'application/pdf') { @unlink($tmp); throw new RuntimeException("tipo inesperado ($mime)"); }
            $destino = $daLoja ? "$dir/loja" : $dir;
            if (!is_dir($destino)) mkdir($destino, 0775, true);
            rename($tmp, "$destino/" . basename($nome));
            $log[] = ['tipo' => 'ok', 'msg' => "Copiado: $nome"];
        } catch (Throwable $e) {
            $falhas[$nome] = $e->getMessage();
            $log[] = ['tipo' => 'erro', 'msg' => "Falhou: $nome (" . $e->getMessage() . ')'];
        }
    }
    file_put_contents($arqFalhas, json_encode($falhas));

    // Capas das notícias/cases que ainda apontam para o site antigo
    foreach (q("SELECT * FROM midias WHERE url_externa LIKE ? AND (origem IS NULL OR origem NOT LIKE 'falhou:%') LIMIT 4", [UPL . '%'])->fetchAll() as $m) {
        try {
            [$cod, $corpo] = http_baixar($m['url_externa'], 60);
            if ($cod !== 200) throw new RuntimeException("servidor respondeu $cod");
            $tmp = RAIZ . '/armazenamento/tmp/' . nome_aleatorio();
            file_put_contents($tmp, $corpo);
            try { $nova = processar_imagem($tmp, basename($m['url_externa']), $uid, $m['alt'] ?? ''); } finally { @unlink($tmp); }
            // a mídia antiga passa a usar os arquivos novos (mantém o mesmo id nas notícias)
            atualizar('midias', (int)$m['id'], ['arquivo' => $nova['arquivo'], 'variantes' => $nova['variantes'], 'mime' => $nova['mime'],
                'tamanho' => $nova['tamanho'], 'largura' => $nova['largura'], 'altura' => $nova['altura'],
                'origem' => $m['url_externa'], 'url_externa' => null]);
            q('DELETE FROM midias WHERE id = ?', [$nova['id']]);
            $log[] = ['tipo' => 'ok', 'msg' => 'Capa copiada: ' . $m['nome_original']];
        } catch (Throwable $e) {
            $log[] = ['tipo' => 'erro', 'msg' => 'Falhou: ' . $m['nome_original'] . ' (' . $e->getMessage() . ')'];
            atualizar('midias', (int)$m['id'], ['origem' => 'falhou:' . $m['url_externa']]);
        }
    }

    $sit = situacao_originais();
    $pendentes = array_filter($sit['faltam'], fn($n) => empty($falhas[$n]));
    $externasPend = (int)qv("SELECT COUNT(*) FROM midias WHERE url_externa LIKE ? AND (origem IS NULL OR origem NOT LIKE 'falhou:%')", [UPL . '%']);
    $fim = !$pendentes && !$externasPend;
    if ($fim) registrar_atividade('sistema.copiar_imagens', ($sit['total'] - count($sit['faltam'])) . '/' . $sit['total'] . ' arquivos locais; falhas: ' . count($falhas));
    return ['fim' => $fim, 'log' => $log, 'total' => $sit['total'], 'copiados' => $sit['total'] - count($sit['faltam']),
        'externas' => $sit['externas'], 'falhas' => count($falhas) + (int)qv("SELECT COUNT(*) FROM midias WHERE origem LIKE 'falhou:%'")];
}
