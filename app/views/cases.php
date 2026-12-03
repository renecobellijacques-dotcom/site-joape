<?php
$res = noticias_publicas(['categoria' => 'cases'], pagina_atual(), 12);
cabecalho_pagina('Cases', 'Empresas e pessoas que transformaram seus ambientes com a Joape.');
?>
<section class="secao">
  <div class="container">
    <?php if ($res['itens']): ?>
      <div class="grade-3"><?php foreach ($res['itens'] as $n) card_noticia($n); ?></div>
      <?php paginacao($res['pagina'], $res['paginas']); ?>
    <?php else: ?><p class="vazio">Nenhum case publicado ainda.</p><?php endif; ?>
    <div class="faixa-calc-in caixa-lateral" style="margin-top:2rem">
      <p><strong>Quer resultados assim no seu negócio?</strong> Calcule seu ambiente ou fale com um especialista.</p>
      <div class="produto-botoes"><a class="botao" href="<?= e(url('calculadora')) ?>">Usar a calculadora</a><a class="botao botao-contorno" href="<?= e(link_whatsapp()) ?>" target="_blank" rel="noopener">WhatsApp</a></div>
    </div>
  </div>
</section>
