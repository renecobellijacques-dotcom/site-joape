<?php
declare(strict_types=1);

/** Carrega os cases e as notícias mais recentes do site atual (rodado na instalação). */
function carregar_conteudo_inicial(?int $uid): void
{
    $d = json_decode((string)file_get_contents(RAIZ . '/dados/conteudo-inicial.json'), true);
    $cat = array_column(categorias(), 'id', 'slug');
    $agora = agora();

    // Cases: datas escalonadas para manter a ordem original da página Cases
    foreach ($d['cases'] as $i => $c) {
        if (q1('SELECT id FROM noticias WHERE slug = ?', [$c['slug']])) continue;
        $capa = $c['img'] ? registrar_midia_externa($c['img'], $c['titulo']) : null;
        inserir('noticias', [
            'titulo' => $c['titulo'], 'slug' => $c['slug'], 'resumo' => $c['resumo'],
            'conteudo' => '<p><strong>' . e($c['local']) . '</strong></p>' . sanitizar_html($c['html']),
            'capa_id' => $capa, 'categoria_id' => $cat['cases'] ?? null, 'status' => 'publicada',
            'publicar_em' => date('Y-m-d H:i:s', strtotime('2024-06-30 12:00:00') - $i * 86400),
            'produtos' => $c['produtos'] ?: null, 'autor_id' => null, 'criado_em' => $agora, 'atualizado_em' => $agora,
        ]);
    }

    foreach ($d['noticias'] as $n) {
        if (q1('SELECT id FROM noticias WHERE wp_id = ? OR slug = ?', [$n['wp_id'], $n['slug']])) continue;
        $capa = $n['img'] ? registrar_midia_externa($n['img'], $n['titulo']) : null;
        $html = sanitizar_html($n['html']);
        inserir('noticias', [
            'titulo' => $n['titulo'], 'slug' => $n['slug'], 'resumo' => texto_curto($html, 220),
            'conteudo' => $html, 'capa_id' => $capa, 'categoria_id' => $cat[$n['cat']] ?? null, 'status' => 'publicada',
            'publicar_em' => $n['data'], 'produtos' => $n['produtos'] ?? null, 'wp_id' => $n['wp_id'], 'wp_slug' => $n['slug'],
            'autor_id' => null, 'criado_em' => $agora, 'atualizado_em' => $agora,
        ]);
    }
}
