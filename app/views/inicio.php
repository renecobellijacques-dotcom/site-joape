<?php $E = empresa(); $anos = (int)date('Y') - $E['fundacao']; ?>

<section class="carrossel" aria-roledescription="carrossel" aria-label="Destaques">
  <div class="carrossel-trilho">
    <?php foreach (banners() as $i => $b): ?>
      <a class="carrossel-item<?= $i === 0 ? ' ativo' : '' ?>" href="<?= e($b['link']) ?>" target="_blank" rel="noopener" aria-hidden="<?= $i ? 'true' : 'false' ?>" <?= $i ? 'tabindex="-1"' : '' ?>>
        <img src="<?= e($b['img']) ?>" alt="<?= e($b['alt']) ?>" <?= $i ? 'loading="lazy"' : 'fetchpriority="high"' ?> width="1920" height="600">
      </a>
    <?php endforeach; ?>
  </div>
  <button class="carrossel-seta anterior" aria-label="Banner anterior">‹</button>
  <button class="carrossel-seta proxima" aria-label="Próximo banner">›</button>
  <div class="carrossel-pontos" role="tablist"></div>
</section>

<section class="secao">
  <div class="container grade-3 beneficios">
    <?php foreach (beneficios_principais() as $b): ?>
      <article class="beneficio">
        <span class="beneficio-icone"><?= icone($b['icone']) ?></span>
        <h2><?= e($b['titulo']) ?></h2>
        <p><?= e($b['texto']) ?></p>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="faixa-calculadora">
  <div class="container faixa-calc-in">
    <div>
      <p class="sobretitulo">Novo</p>
      <h2>Qual climatizador é ideal para o seu ambiente?</h2>
      <p>Informe as medidas e o tipo de uso. A calculadora indica o modelo, a quantidade, o custo de operação e até coloca os produtos no carrinho da loja.</p>
    </div>
    <a class="botao botao-claro" href="<?= e(url('calculadora')) ?>">Calcular agora →</a>
  </div>
</section>

<section class="secao">
  <div class="container">
    <div class="secao-titulo">
      <h2>Linhas de climatizadores</h2>
      <p>Do quarto ao galpão industrial: uma solução Joape para cada espaço.</p>
    </div>
    <div class="grade-3">
      <?php
      $linhas = [
        ['Residencial', 'Quartos, salas, varandas e escritórios de até 30 m².', upl('BOB-Branco-01-480x480.jpg')],
        ['Comercial', 'Lojas, restaurantes, cozinhas e ambientes de até 100 m².', upl('Copacabana-Suporte-Cinza-01-1-480x480.jpg')],
        ['Industrial', 'Galpões, fábricas, eventos e áreas de até 300 m² por aparelho.', upl('Ciclone-A-Cinza-01-480x480.jpg')],
      ];
      foreach ($linhas as [$l, $t, $img]): ?>
        <a class="card-linha" href="<?= e(url('produtos?linha=' . mb_strtolower($l))) ?>">
          <img src="<?= e($img) ?>" alt="" loading="lazy">
          <span><strong>Linha <?= e($l) ?></strong><?= e($t) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="secao secao-numeros">
  <div class="container grade-4 numeros">
    <div><strong><?= $anos ?> anos</strong><span>de história, desde <?= (int)$E['fundacao'] ?></span></div>
    <div><strong><?= e(str_replace('mais de ', '+', $E['unidades'])) ?></strong><span>de climatizadores vendidos</span></div>
    <div><strong><?= e(str_replace('mais de ', '+', $E['paises'])) ?></strong><span>países atendidos</span></div>
    <div><strong><?= e($E['reducao']) ?></strong><span>de redução de temperatura</span></div>
  </div>
</section>

<?php $ultimas = noticias_publicas(['excluir_categoria' => 'cases'], 1, 3)['itens']; if ($ultimas): ?>
<section class="secao">
  <div class="container">
    <div class="secao-titulo secao-titulo-linha">
      <h2>Últimas notícias</h2>
      <a href="<?= e(url('noticias')) ?>">Ver todas →</a>
    </div>
    <div class="grade-3"><?php foreach ($ultimas as $n) card_noticia($n); ?></div>
  </div>
</section>
<?php endif; ?>

<?php $cases = noticias_publicas(['categoria' => 'cases'], 1, 3)['itens']; if ($cases): ?>
<section class="secao secao-clara">
  <div class="container">
    <div class="secao-titulo secao-titulo-linha">
      <h2>Quem usa, recomenda</h2>
      <a href="<?= e(url('cases')) ?>">Ver todos os cases →</a>
    </div>
    <div class="grade-3"><?php foreach ($cases as $n) card_noticia($n); ?></div>
  </div>
</section>
<?php endif; ?>

<section class="secao">
  <div class="container faq-bloco">
    <div class="secao-titulo">
      <h2>Perguntas frequentes</h2>
      <p>Tire suas dúvidas sobre os climatizadores Joape.</p>
    </div>
    <input type="search" class="faq-busca" placeholder="Buscar uma dúvida…" aria-label="Buscar nas perguntas frequentes">
    <div class="faq">
      <?php foreach (faq() as [$p, $r]): ?>
        <details><summary><?= e($p) ?></summary><div><?= $r ?></div></details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="faixa-contato">
  <div class="container faixa-calc-in">
    <h2>Precisa de ajuda para dimensionar seu projeto?</h2>
    <a class="botao botao-claro" href="<?= e(link_whatsapp('Olá! Gostaria de ajuda para dimensionar climatizadores Joape.')) ?>" target="_blank" rel="noopener">Falar com um especialista</a>
  </div>
</section>
