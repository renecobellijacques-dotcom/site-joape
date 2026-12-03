<?php
/** @var array $n @var bool $previa */
$capa = capa_url($n, 1600);
$galeria = galeria_da_noticia((int)$n['id']);
$urlNoticia = url_absoluta('noticias/' . $n['slug']);
$produtosRel = array_filter(array_map(fn($s) => produto_por_slug(trim($s)), array_filter(explode(',', (string)$n['produtos']))));
?>
<?php if (!empty($previa)): ?>
  <div class="faixa-previa">Pré-visualização — status: <strong><?= e(STATUS_NOTICIA[$n['status']] ?? $n['status']) ?></strong>. Esta página ainda não está visível para o público. <a href="<?= e(url('painel/noticias/' . $n['id'])) ?>">Voltar ao editor</a></div>
<?php endif; ?>
<article class="artigo">
  <header class="artigo-topo">
    <div class="container estreito">
      <nav class="trilha" aria-label="Você está em"><a href="<?= e(url()) ?>">Início</a> › <a href="<?= e(url('noticias')) ?>">Notícias</a><?php if ($n['categoria_nome']): ?> › <a href="<?= e(url('noticias?categoria=' . $n['categoria_slug'])) ?>"><?= e($n['categoria_nome']) ?></a><?php endif; ?></nav>
      <h1><?= e($n['titulo']) ?></h1>
      <p class="meta"><time datetime="<?= e(substr((string)$n['publicar_em'], 0, 10)) ?>"><?= e(data_extenso($n['publicar_em'] ?: $n['criado_em'])) ?></time><?php if (!empty($n['autor_nome'])): ?> · por <?= e($n['autor_nome']) ?><?php endif; ?></p>
    </div>
  </header>
  <?php if ($capa): $cm = midia_por_id((int)$n['capa_id']); ?>
    <figure class="artigo-capa container estreito"><img src="<?= e($capa) ?>" <?php if ($cm && ($ss = midia_srcset($cm))): ?>srcset="<?= e($ss) ?>" sizes="(max-width: 860px) 100vw, 820px"<?php endif; ?> alt="<?= e($cm['alt'] ?? '') ?>"><?php if (!empty($cm['legenda'])): ?><figcaption><?= e($cm['legenda']) ?></figcaption><?php endif; ?></figure>
  <?php endif; ?>
  <div class="container estreito artigo-corpo">
    <?= renderizar_conteudo((string)$n['conteudo']) ?>

    <?php if ($galeria): ?>
      <section class="galeria" aria-label="Galeria de fotos">
        <h2>Galeria</h2>
        <div class="galeria-grade">
          <?php foreach ($galeria as $g): if ($g['tipo'] === 'video'): ?>
            <figure class="midia-video"><video controls preload="metadata" <?= $g['capa'] ? 'poster="' . e(url('uploads/' . $g['capa'])) . '"' : '' ?>><source src="<?= e(midia_url($g)) ?>" type="<?= e($g['mime']) ?>"></video></figure>
          <?php else: ?>
            <a href="<?= e(midia_url($g, 1600)) ?>" class="galeria-item" data-legenda="<?= e($g['legenda'] ?: $g['alt']) ?>"><img src="<?= e(midia_url($g, 400)) ?>" alt="<?= e($g['alt']) ?>" loading="lazy"></a>
          <?php endif; endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($produtosRel): ?>
      <section class="produtos-citados">
        <h2>Produtos citados</h2>
        <div class="grade-2"><?php foreach ($produtosRel as $p) card_produto($p); ?></div>
      </section>
    <?php endif; ?>

    <div class="compartilhar">
      <span>Compartilhe:</span>
      <a href="https://wa.me/?text=<?= e(rawurlencode($n['titulo'] . ' ' . $urlNoticia)) ?>" target="_blank" rel="noopener">WhatsApp</a>
      <a href="https://www.facebook.com/sharer/sharer.php?u=<?= e(rawurlencode($urlNoticia)) ?>" target="_blank" rel="noopener">Facebook</a>
      <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= e(rawurlencode($urlNoticia)) ?>" target="_blank" rel="noopener">LinkedIn</a>
      <button type="button" class="copiar-link" data-url="<?= e($urlNoticia) ?>">Copiar link</button>
    </div>
  </div>
</article>

<?php if (empty($previa)): $mais = noticias_publicas(['categoria' => $n['categoria_slug'], 'excluir_id' => $n['id']], 1, 3)['itens']; if ($mais): ?>
<section class="secao secao-clara">
  <div class="container">
    <div class="secao-titulo"><h2>Leia também</h2></div>
    <div class="grade-3"><?php foreach ($mais as $m) card_noticia($m); ?></div>
  </div>
</section>
<?php endif; endif; ?>
