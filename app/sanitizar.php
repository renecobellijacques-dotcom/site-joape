<?php
declare(strict_types=1);

/*
 * Limpa o HTML das notícias: mantém só a formatação permitida e transforma
 * vídeos (YouTube, Vimeo, Instagram) em blocos seguros. Usado tanto no editor
 * do painel quanto na importação do WordPress (remove a marcação do Elementor).
 */

const HTML_PERMITIDO = [
    'p' => [], 'br' => [], 'h2' => [], 'h3' => [], 'h4' => [],
    'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'sup' => [], 'sub' => [],
    'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [],
    'a' => ['href', 'title', 'target'],
    'img' => ['src', 'alt', 'width', 'height', 'data-midia'],
    'figure' => ['class', 'data-midia', 'data-provedor', 'data-id'],
    'figcaption' => [],
    'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => [],
    'hr' => [],
];

const CLASSES_FIGURE = ['midia-imagem', 'midia-video', 'midia-embed'];

function sanitizar_html(string $html): string
{
    $html = trim($html);
    if ($html === '') return '';
    $doc = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><div id="raiz">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
    libxml_clear_errors();
    $raiz = $doc->getElementById('raiz');
    if (!$raiz) return '';
    limpar_no($raiz, $doc);

    $saida = '';
    foreach ($raiz->childNodes as $filho) $saida .= $doc->saveHTML($filho);
    // remove parágrafos vazios e espaços repetidos
    $saida = preg_replace('~<p>(\s|&nbsp;|<br>)*</p>~u', '', $saida);
    $saida = preg_replace("~\n{3,}~", "\n\n", (string)$saida);
    return trim((string)$saida);
}

function limpar_no(DOMNode $no, DOMDocument $doc): void
{
    // percorre de trás para frente porque vamos alterar a lista
    for ($i = $no->childNodes->length - 1; $i >= 0; $i--) {
        $filho = $no->childNodes->item($i);
        if ($filho instanceof DOMComment) { $no->removeChild($filho); continue; }
        if (!($filho instanceof DOMElement)) continue;

        $tag = strtolower($filho->tagName);

        if (in_array($tag, ['script', 'style', 'noscript', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'object', 'embed', 'link', 'meta'], true)) {
            $no->removeChild($filho);
            continue;
        }

        if ($tag === 'iframe' || $tag === 'video') {
            $bloco = bloco_video_de($filho, $doc);
            if ($bloco) $no->replaceChild($bloco, $filho); else $no->removeChild($filho);
            continue;
        }

        // Links do Instagram/YouTube soltos em blockquote (embeds) viram bloco de vídeo
        if ($tag === 'blockquote' && $filho->hasAttribute('data-instgrm-permalink')) {
            $bloco = criar_bloco_embed($doc, 'instagram', $filho->getAttribute('data-instgrm-permalink'));
            $no->replaceChild($bloco, $filho);
            continue;
        }

        if (!array_key_exists($tag, HTML_PERMITIDO)) {
            // Mantém o conteúdo, descarta a tag (div/span/section do Elementor etc.)
            limpar_no($filho, $doc);
            $eBloco = in_array($tag, ['div', 'section', 'article', 'header', 'footer', 'aside', 'main', 'center'], true);
            while ($filho->firstChild) $no->insertBefore($filho->firstChild, $filho);
            $no->removeChild($filho);
            continue;
        }

        // Atributos permitidos
        $permitidos = HTML_PERMITIDO[$tag];
        foreach (iterator_to_array($filho->attributes) as $attr) {
            $nome = strtolower($attr->name);
            if (!in_array($nome, $permitidos, true)) { $filho->removeAttribute($attr->name); continue; }
            $valor = trim($attr->value);
            if (in_array($nome, ['href', 'src'], true) && !url_segura($valor, $nome === 'href')) {
                $filho->removeAttribute($attr->name);
            }
            if ($nome === 'class' && $tag === 'figure') {
                $cls = array_intersect(preg_split('~\s+~', $valor), CLASSES_FIGURE);
                $cls ? $filho->setAttribute('class', implode(' ', $cls)) : $filho->removeAttribute('class');
            }
            if (str_starts_with($nome, 'data-') && !preg_match('~^[\w.:/-]{1,200}$~', $valor)) $filho->removeAttribute($attr->name);
            if ($nome === 'target') $filho->setAttribute('target', '_blank');
        }
        if ($tag === 'a') {
            if ($filho->getAttribute('target') === '_blank' || preg_match('~^https?://~', $filho->getAttribute('href'))) {
                $filho->setAttribute('rel', 'noopener');
            }
        }
        if ($tag === 'img' && !$filho->getAttribute('src')) { $no->removeChild($filho); continue; }
        if ($tag === 'img') $filho->setAttribute('loading', 'lazy');

        limpar_no($filho, $doc);
    }
}

function url_segura(string $url, bool $link): bool
{
    if ($url === '') return false;
    if (preg_match('~^(https?:)?//~i', $url)) return true;
    if (str_starts_with($url, '/') || str_starts_with($url, '#')) return true;
    if ($link && preg_match('~^(mailto|tel):~i', $url)) return true;
    if (!preg_match('~^[a-z][a-z0-9+.-]*:~i', $url)) return true; // relativo
    return false;
}

/** Converte iframe/video em <figure class="midia-embed" data-provedor data-id>. */
function bloco_video_de(DOMElement $el, DOMDocument $doc): ?DOMElement
{
    $src = $el->getAttribute('src') ?: $el->getAttribute('data-src');
    if ($el->tagName === 'video') {
        $fonte = $el->getElementsByTagName('source')->item(0);
        if (!$src && $fonte) $src = $fonte->getAttribute('src');
        return $src ? criar_bloco_embed($doc, 'arquivo', $src) : null;
    }
    $emb = identificar_video($src);
    return $emb ? criar_bloco_embed($doc, $emb[0], $emb[1]) : null;
}

/** Retorna [provedor, id] para links de YouTube/Vimeo/Instagram, ou null. */
function identificar_video(string $url): ?array
{
    if (preg_match('~(?:youtube(?:-nocookie)?\.com/(?:embed/|watch\?v=|shorts/|live/)|youtu\.be/)([\w-]{11})~', $url, $m)) return ['youtube', $m[1]];
    if (preg_match('~vimeo\.com/(?:video/)?(\d{5,12})~', $url, $m)) return ['vimeo', $m[1]];
    if (preg_match('~instagram\.com/(?:p|reel|tv)/([\w-]{5,40})~', $url, $m)) return ['instagram', $m[1]];
    return null;
}

function criar_bloco_embed(DOMDocument $doc, string $provedor, string $id): DOMElement
{
    $f = $doc->createElement('figure');
    if ($provedor === 'arquivo') {
        $f->setAttribute('class', 'midia-embed');
        $f->setAttribute('data-provedor', 'arquivo');
        $f->setAttribute('data-id', preg_replace('~[^\w.:/-]~', '', $id));
        return $f;
    }
    if ($provedor === 'instagram' && !preg_match('~^[\w-]+$~', $id)) {
        $id = identificar_video($id)[1] ?? '';
    }
    $f->setAttribute('class', 'midia-embed');
    $f->setAttribute('data-provedor', $provedor);
    $f->setAttribute('data-id', $id);
    return $f;
}

/** Transforma os blocos guardados no banco em players na página pública. */
function renderizar_conteudo(string $html): string
{
    $attr = function (string $attrs, string $nome): string {
        return preg_match('~\s' . preg_quote($nome, '~') . '="([^"]*)"~', $attrs, $m) ? html_entity_decode($m[1], ENT_QUOTES, 'UTF-8') : '';
    };
    $html = preg_replace_callback('~<figure\b([^>]*)>(.*?)</figure>~s', function ($m) use ($attr) {
        $classe = $attr($m[1], 'class');
        $leg = '';
        if (preg_match('~<figcaption>(.*?)</figcaption>~s', $m[2], $fc)) $leg = trim(html_entity_decode(strip_tags($fc[1]), ENT_QUOTES, 'UTF-8'));
        $cap = $leg !== '' ? '<figcaption>' . e($leg) . '</figcaption>' : '';

        // Vídeo enviado ao painel
        if (str_contains($classe, 'midia-video') && ($mid = (int)$attr($m[1], 'data-midia'))) {
            $md = midia_por_id($mid);
            if (!$md || $md['tipo'] !== 'video') return '';
            if ($cap === '' && !empty($md['legenda'])) $cap = '<figcaption>' . e($md['legenda']) . '</figcaption>';
            $poster = $md['capa'] ? ' poster="' . e(url('uploads/' . $md['capa'])) . '"' : '';
            return '<figure class="midia-video"><video controls preload="metadata" playsinline' . $poster . '>'
                . '<source src="' . e(midia_url($md)) . '" type="' . e($md['mime']) . '"></video>' . $cap . '</figure>';
        }
        // YouTube / Vimeo / Instagram / arquivo externo
        if (str_contains($classe, 'midia-embed')) {
            $prov = $attr($m[1], 'data-provedor');
            $id = $attr($m[1], 'data-id');
            switch ($prov) {
                case 'youtube':
                    if (!preg_match('~^[\w-]{11}$~', $id)) return '';
                    return '<figure class="midia-video"><div class="video-16x9"><iframe src="https://www.youtube-nocookie.com/embed/' . e($id)
                        . '" title="Vídeo do YouTube" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen></iframe></div>' . $cap . '</figure>';
                case 'vimeo':
                    if (!ctype_digit($id)) return '';
                    return '<figure class="midia-video"><div class="video-16x9"><iframe src="https://player.vimeo.com/video/' . e($id)
                        . '" title="Vídeo do Vimeo" loading="lazy" allow="fullscreen; picture-in-picture" allowfullscreen></iframe></div>' . $cap . '</figure>';
                case 'instagram':
                    return '<figure class="midia-instagram"><a href="https://www.instagram.com/p/' . e($id) . '/" target="_blank" rel="noopener">'
                        . '<span>▶</span> Ver este vídeo no Instagram</a>' . $cap . '</figure>';
                case 'arquivo':
                    if (!url_segura($id, false)) return '';
                    return '<figure class="midia-video"><video controls preload="metadata" playsinline src="' . e($id) . '"></video>' . $cap . '</figure>';
            }
            return '';
        }
        return $m[0];
    }, $html) ?? $html;

    // Imagens da biblioteca: usa os tamanhos responsivos
    $html = preg_replace_callback('~<img([^>]*?)data-midia="(\d+)"([^>]*)>~', function ($m) {
        $md = midia_por_id((int)$m[2]);
        if (!$md) return $m[0];
        $srcset = midia_srcset($md);
        $attrs = preg_replace('~\s(src|srcset|sizes)="[^"]*"~', '', $m[1] . $m[3]);
        return '<img' . $attrs . ' src="' . e(midia_url($md, 1600)) . '"' . ($srcset ? ' srcset="' . e($srcset) . '" sizes="(max-width: 800px) 100vw, 760px"' : '') . '>';
    }, $html) ?? $html;

    return $html;
}
