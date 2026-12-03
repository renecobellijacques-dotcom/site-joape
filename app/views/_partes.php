<?php
/* Pequenos componentes reutilizados pelas páginas públicas. */

function cabecalho_pagina(string $titulo, string $subtitulo = '', array $trilha = []): void
{ ?>
  <section class="topo-pagina">
    <div class="container">
      <nav class="trilha" aria-label="Você está em">
        <a href="<?= e(url()) ?>">Início</a>
        <?php foreach ($trilha as $rot => $lnk): ?> › <a href="<?= e(url($lnk)) ?>"><?= e($rot) ?></a><?php endforeach; ?>
        › <span><?= e($titulo) ?></span>
      </nav>
      <h1><?= e($titulo) ?></h1>
      <?php if ($subtitulo): ?><p><?= e($subtitulo) ?></p><?php endif; ?>
    </div>
  </section>
<?php }

function card_noticia(array $n): void
{
    $capa = capa_url($n, 800);
    $link = url('noticias/' . $n['slug']); ?>
  <article class="card-noticia">
    <a href="<?= e($link) ?>" class="card-noticia-img" tabindex="-1" aria-hidden="true">
      <?php if ($capa): ?><img src="<?= e($capa) ?>" alt="" loading="lazy"><?php else: ?><span class="sem-imagem">Joape</span><?php endif; ?>
    </a>
    <div class="card-noticia-txt">
      <p class="meta"><?php if ($n['categoria_nome']): ?><a href="<?= e(url('noticias?categoria=' . $n['categoria_slug'])) ?>"><?= e($n['categoria_nome']) ?></a> · <?php endif; ?><time datetime="<?= e(substr($n['publicar_em'], 0, 10)) ?>"><?= e(data_br($n['publicar_em'])) ?></time></p>
      <h3><a href="<?= e($link) ?>"><?= e($n['titulo']) ?></a></h3>
      <p><?= e(texto_curto($n['resumo'] ?: (string)$n['conteudo'], 150)) ?></p>
    </div>
  </article>
<?php }

function card_produto(array $p): void
{
    $link = url('produtos/' . $p['slug']); ?>
  <article class="card-produto" data-linha="<?= e($p['linha'] ?? '') ?>" data-categoria="<?= e($p['categoria']) ?>">
    <a href="<?= e($link) ?>" class="card-produto-img"><img src="<?= e($p['imagem']) ?>" alt="<?= e($p['nome']) ?>" loading="lazy"></a>
    <div class="card-produto-txt">
      <?php if (!empty($p['linha'])): ?><span class="etiqueta">Linha <?= e($p['linha']) ?></span><?php endif; ?>
      <?php if (!$p['disponivel']): ?><span class="etiqueta etiqueta-ind">Indisponível</span><?php endif; ?>
      <h3><a href="<?= e($link) ?>"><?= e($p['nome']) ?></a></h3>
      <?php if (!empty($p['area'])): ?>
        <ul class="specs-mini"><li>Até <?= (int)$p['area'] ?> m²</li><li><?= (int)$p['alcance'] ?> m de alcance</li><li><?= number_format($p['vazao'], 0, ',', '.') ?> m³/h</li></ul>
      <?php endif; ?>
      <p class="preco"><?php if ($p['preco_min'] && $p['disponivel']): ?><small>a partir de</small> <?= moeda((float)$p['preco_min']) ?><?php elseif (!$p['disponivel']): ?><small>Consulte disponibilidade</small><?php else: ?>Sob consulta<?php endif; ?></p>
      <a class="botao botao-contorno" href="<?= e($link) ?>">Ver detalhes</a>
    </div>
  </article>
<?php }

function paginacao(int $pagina, int $paginas, array $params = []): void
{
    if ($paginas <= 1) return;
    $q = fn($p) => '?' . http_build_query(array_filter($params + ['pagina' => $p > 1 ? $p : null]));
    echo '<nav class="paginacao" aria-label="Páginas">';
    if ($pagina > 1) echo '<a href="' . e($q($pagina - 1)) . '">← Anterior</a>';
    for ($i = max(1, $pagina - 2); $i <= min($paginas, $pagina + 2); $i++) {
        echo $i === $pagina ? '<span aria-current="page">' . $i . '</span>' : '<a href="' . e($q($i)) . '">' . $i . '</a>';
    }
    if ($pagina < $paginas) echo '<a href="' . e($q($pagina + 1)) . '">Próxima →</a>';
    echo '</nav>';
}

function icone(string $nome): string
{
    $p = [
        'temp' => '<path d="M14 14.8V5a2 2 0 1 0-4 0v9.8a4 4 0 1 0 4 0z"/><path d="M12 9v7"/>',
        'ar'   => '<path d="M3 8h10a3 3 0 1 0-3-3M3 12h15a3 3 0 1 1-3 3M3 16h7"/>',
        'gota' => '<path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11z"/>',
    ][$nome] ?? '';
    return '<svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}
