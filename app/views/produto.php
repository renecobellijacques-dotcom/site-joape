<?php
/** @var array $p */
$cat = catalogo();
$catNome = array_column($cat['categorias'], 'nome', 'id')[$p['categoria']] ?? 'Produtos';
cabecalho_pagina($p['nome'], '', ['Produtos' => 'produtos']);
$variantes = $p['variantes'];
$dadosJs = array_map(fn($v) => [
    'nome' => $v['nome'], 'preco' => $v['preco'], 'disponivel' => $v['disponivel'] ?? true, 'imagem' => $v['imagem'] ?? $p['imagem'],
    'url' => $cat['loja'] . $v['url'], 'cores' => cores_variante($v), 'temCores' => !empty($v['cores']), 'idProd' => $v['idProd'] ?? null,
    'agua' => $v['agua'] ?? null, 'litros' => $v['litros'] ?? null,
], $variantes);
?>
<section class="secao">
  <div class="container produto">
    <div class="produto-galeria">
      <img id="produto-foto" src="<?= e($p['imagem']) ?>" alt="<?= e($p['nome']) ?>">
    </div>
    <div class="produto-info">
      <p class="sobretitulo"><?= e($catNome) ?><?= !empty($p['linha']) ? ' · Linha ' . e($p['linha']) : '' ?></p>
      <h2 class="produto-nome"><?= e($p['nome']) ?></h2>
      <p class="produto-desc"><?= e($p['descricao']) ?></p>

      <?php if ($variantes): ?>
        <div class="produto-compra" data-variantes='<?= e(json_encode($dadosJs, JSON_UNESCAPED_UNICODE)) ?>' data-loja="<?= e($cat['loja']) ?>" data-codigo="<?= e($cat['lojaCodigo']) ?>" data-desconto="<?= e((string)$cat['descontoVista']) ?>">
          <div<?= count($variantes) === 1 ? ' hidden' : '' ?>><label class="rotulo" for="pv-versao">Versão</label>
          <select id="pv-versao"><?php foreach ($variantes as $i => $v): ?><option value="<?= $i ?>"><?= e($v['nome']) ?><?= ($v['disponivel'] ?? true) ? '' : ' — indisponível' ?></option><?php endforeach; ?></select></div>
          <div class="produto-linha">
            <div id="pv-cor-box"><label class="rotulo" for="pv-cor">Cor</label><select id="pv-cor"></select></div>
            <div><label class="rotulo" for="pv-qtd">Quantidade</label><input type="number" id="pv-qtd" min="1" max="99" value="1"></div>
          </div>
          <p class="produto-preco" id="pv-preco"></p>
          <div class="produto-botoes">
            <a class="botao" id="pv-carrinho" target="_blank" rel="noopener">🛒 Colocar no carrinho</a>
            <a class="botao botao-contorno" id="pv-loja" target="_blank" rel="noopener">Ver na loja</a>
          </div>
        </div>
      <?php else: ?>
        <p class="produto-preco"><?= $p['preco_min'] ? moeda((float)$p['preco_min']) : 'Sob consulta' ?></p>
        <div class="produto-botoes">
          <a class="botao botao-contorno" href="<?= e(link_whatsapp('Olá! Tenho interesse no ' . $p['nome'] . '.')) ?>" target="_blank" rel="noopener">Pedir orçamento</a>
        </div>
      <?php endif; ?>

      <?php if (!empty($p['area'])): ?>
        <table class="tabela-specs">
          <caption>Características</caption>
          <tr><th>Abrangência</th><td>até <?= (int)$p['area'] ?> m²</td></tr>
          <tr><th>Alcance frontal</th><td><?= (int)$p['alcance'] ?> m</td></tr>
          <tr><th>Fluxo de ar</th><td><?= number_format($p['vazao'], 0, ',', '.') ?> m³/h</td></tr>
          <tr><th>Nível de ruído</th><td><?= (int)$p['ruido'] ?> dB</td></tr>
          <tr><th>Consumo</th><td>≈ <?= (int)$p['potencia'] ?> W<?= $p['potenciaEstimada'] ? ' (estimado)' : '' ?></td></tr>
          <tr><th>Tensão</th><td>220 V</td></tr>
          <tr><th>Abastecimento</th><td id="pv-agua">—</td></tr>
          <tr><th>Garantia</th><td><?= e($p['garantia'] ?? '1 ano') ?></td></tr>
        </table>
        <p class="aviso-calc">Quantos <?= e($p['nome']) ?> o seu ambiente precisa? <a href="<?= e(url('calculadora')) ?>">Calcule aqui</a>.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php
// Notícias que citam este produto
$rel = q("SELECT n.*, c.nome AS categoria_nome, c.slug AS categoria_slug FROM noticias n LEFT JOIN categorias c ON c.id = n.categoria_id
          WHERE " . sql_visivel() . " AND (n.produtos LIKE ? OR n.titulo LIKE ?) ORDER BY n.publicar_em DESC LIMIT 3",
          [agora(), agora(), '%' . $p['slug'] . '%', '%' . preg_replace('~^(Climatizador|Ventilador|Exaustor|Pulverizador) (Joape )?~', '', $p['nome']) . '%'])->fetchAll();
if ($rel): ?>
<section class="secao secao-clara">
  <div class="container">
    <div class="secao-titulo"><h2>Conteúdos sobre este produto</h2></div>
    <div class="grade-3"><?php foreach ($rel as $n) card_noticia($n); ?></div>
  </div>
</section>
<?php endif; ?>
