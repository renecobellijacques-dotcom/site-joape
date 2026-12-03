<?php
declare(strict_types=1);

const STATUS_NOTICIA = [
    'rascunho'  => 'Rascunho',
    'revisao'   => 'Aguardando revisão',
    'agendada'  => 'Agendada',
    'publicada' => 'Publicada',
    'arquivada' => 'Arquivada',
];

/** Condição SQL de "visível no site": publicada, ou agendada cuja data já chegou. */
function sql_visivel(string $alias = 'n'): string
{
    return "($alias.status = 'publicada' OR ($alias.status = 'agendada' AND $alias.publicar_em <= ?)) AND $alias.publicar_em <= ?";
}

/** Publica automaticamente as notícias agendadas cuja hora chegou. */
function publicar_agendadas(): void
{
    static $feito = false;
    if ($feito) return;
    $feito = true;
    q("UPDATE noticias SET status = 'publicada' WHERE status = 'agendada' AND publicar_em <= ?", [agora()]);
}

function noticias_publicas(array $filtro = [], int $pagina = 1, int $porPagina = 9): array
{
    publicar_agendadas();
    $where = [sql_visivel()];
    $p = [agora(), agora()];
    if (!empty($filtro['categoria'])) { $where[] = 'c.slug = ?'; $p[] = $filtro['categoria']; }
    if (!empty($filtro['excluir_categoria'])) { $where[] = '(c.slug IS NULL OR c.slug <> ?)'; $p[] = $filtro['excluir_categoria']; }
    if (!empty($filtro['busca'])) {
        $where[] = '(n.titulo LIKE ? OR n.resumo LIKE ? OR n.conteudo LIKE ?)';
        $b = '%' . $filtro['busca'] . '%';
        array_push($p, $b, $b, $b);
    }
    if (!empty($filtro['excluir_id'])) { $where[] = 'n.id <> ?'; $p[] = (int)$filtro['excluir_id']; }
    $w = implode(' AND ', $where);
    $total = (int)qv("SELECT COUNT(*) FROM noticias n LEFT JOIN categorias c ON c.id = n.categoria_id WHERE $w", $p);
    $off = ($pagina - 1) * $porPagina;
    $itens = q("SELECT n.*, c.nome AS categoria_nome, c.slug AS categoria_slug FROM noticias n
                LEFT JOIN categorias c ON c.id = n.categoria_id WHERE $w
                ORDER BY n.destaque DESC, n.publicar_em DESC LIMIT " . (int)$porPagina . ' OFFSET ' . (int)$off, $p)->fetchAll();
    return ['itens' => $itens, 'total' => $total, 'paginas' => max(1, (int)ceil($total / $porPagina)), 'pagina' => $pagina];
}

function noticia_publica(string $slug): ?array
{
    publicar_agendadas();
    return q1('SELECT n.*, c.nome AS categoria_nome, c.slug AS categoria_slug, u.nome AS autor_nome FROM noticias n
               LEFT JOIN categorias c ON c.id = n.categoria_id LEFT JOIN usuarios u ON u.id = n.autor_id
               WHERE n.slug = ? AND ' . sql_visivel(), [$slug, agora(), agora()]);
}

function galeria_da_noticia(int $id): array
{
    return q('SELECT m.* FROM noticia_galeria g JOIN midias m ON m.id = g.midia_id WHERE g.noticia_id = ? ORDER BY g.ordem, g.id', [$id])->fetchAll();
}

function capa_url(?array $n, int $largura = 800): string
{
    if (!$n || empty($n['capa_id'])) return '';
    return midia_url(midia_por_id((int)$n['capa_id']), $largura);
}

function slug_unico(string $base, ?int $ignorarId = null): string
{
    $slug = slugify($base);
    $tentativa = $slug;
    $i = 2;
    while (q1('SELECT id FROM noticias WHERE slug = ?' . ($ignorarId ? ' AND id <> ' . (int)$ignorarId : ''), [$tentativa])) {
        $tentativa = $slug . '-' . $i++;
    }
    return $tentativa;
}

function categorias(): array
{
    return q('SELECT c.*, (SELECT COUNT(*) FROM noticias n WHERE n.categoria_id = c.id) AS total FROM categorias c ORDER BY c.ordem, c.nome')->fetchAll();
}

/** Palavras que indicam alegação de saúde — a notícia vai para revisão antes de publicar. */
const TERMOS_SENSIVEIS = ['covid', 'coronav', 'vírus', 'virus', 'bactéria', 'bacteria', 'microrganism', 'microorganism',
    'microbian', 'descontamina', 'sanitizante', 'nanoprata', 'pandemia', 'rinite', 'doença'];

function termos_sensiveis_em(string $texto): array
{
    $t = mb_strtolower(strip_tags($texto));
    return array_values(array_filter(TERMOS_SENSIVEIS, fn($termo) => str_contains($t, $termo)));
}
