<?php
$catSel = entrada('categoria');
$busca = mb_substr(entrada('busca'), 0, 100);
$res = noticias_publicas(['categoria' => $catSel, 'busca' => $busca], pagina_atual(), 9);
$cats = array_filter(categorias(), fn($c) => (int)$c['total'] > 0);
$catAtual = $catSel ? (array_values(array_filter($cats, fn($c) => $c['slug'] === $catSel))[0] ?? null) : null;
cabecalho_pagina($catAtual['nome'] ?? 'Notícias', $catAtual['descricao'] ?? 'Novidades, eventos, cases e conteúdos sobre climatização.');
?>
<section class="secao">
  <div class="container">
    <form class="barra-noticias" method="get" action="<?= e(url('noticias')) ?>">
      <nav class="filtros" aria-label="Categorias">
        <a href="<?= e(url('noticias')) ?>" class="<?= !$catSel ? 'ativo' : '' ?>">Todas</a>
        <?php foreach ($cats as $c): ?>
          <a href="<?= e(url('noticias?categoria=' . $c['slug'])) ?>" class="<?= $catSel === $c['slug'] ? 'ativo' : '' ?>"><?= e($c['nome']) ?></a>
        <?php endforeach; ?>
      </nav>
      <?php if ($catSel): ?><input type="hidden" name="categoria" value="<?= e($catSel) ?>"><?php endif; ?>
      <div class="busca-campo">
        <input type="search" name="busca" value="<?= e($busca) ?>" placeholder="Buscar notícias…" aria-label="Buscar notícias">
        <button type="submit" class="botao">Buscar</button>
      </div>
    </form>

    <?php if ($busca): ?><p class="resultado-busca"><?= (int)$res['total'] ?> resultado(s) para “<?= e($busca) ?>”. <a href="<?= e(url('noticias' . ($catSel ? '?categoria=' . $catSel : ''))) ?>">Limpar busca</a></p><?php endif; ?>

    <?php if ($res['itens']): ?>
      <div class="grade-3"><?php foreach ($res['itens'] as $n) card_noticia($n); ?></div>
      <?php paginacao($res['pagina'], $res['paginas'], ['categoria' => $catSel ?: null, 'busca' => $busca ?: null]); ?>
    <?php else: ?>
      <p class="vazio">Nenhuma notícia encontrada.</p>
    <?php endif; ?>
  </div>
</section>
