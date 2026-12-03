<?php
$todos = produtos();
$cats = catalogo()['categorias'];
$linhaSel = mb_strtolower(entrada('linha'));
$catSel = entrada('categoria');
cabecalho_pagina('Produtos', 'Climatizadores evaporativos, ventiladores, exaustores e soluções para o varejo.');
?>
<section class="secao">
  <div class="container">
    <div class="filtros" role="group" aria-label="Filtrar produtos">
      <button type="button" data-filtro="todos" class="<?= !$linhaSel && !$catSel ? 'ativo' : '' ?>">Todos</button>
      <?php foreach (linhas_produto() as $l => $rot): ?>
        <button type="button" data-filtro="linha:<?= e($l) ?>" class="<?= $linhaSel === mb_strtolower($l) ? 'ativo' : '' ?>"><?= e($rot) ?></button>
      <?php endforeach; ?>
      <?php foreach ($cats as $c): if ($c['id'] === 'climatizadores') continue; ?>
        <button type="button" data-filtro="categoria:<?= e($c['id']) ?>" class="<?= $catSel === $c['id'] ? 'ativo' : '' ?>"><?= e($c['nome']) ?></button>
      <?php endforeach; ?>
    </div>
    <p class="aviso-calc">Não sabe qual escolher? <a href="<?= e(url('calculadora')) ?>">Use a calculadora</a> e descubra o modelo e a quantidade ideais para o seu ambiente.</p>
    <div class="grade-produtos" id="grade-produtos">
      <?php foreach ($todos as $p) card_produto($p); ?>
    </div>
    <p class="nota">Preços da Loja Joape em <?= e(catalogo()['dataPrecos']) ?>, nas cores cinza e preto. Outras cores podem ter acréscimo. Pagamento à vista (boleto ou Pix) com 5% de desconto na loja.</p>
  </div>
</section>
