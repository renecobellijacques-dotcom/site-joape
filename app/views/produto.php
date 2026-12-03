<?php
/** @var array $p */
$cat = catalogo();
$catNome = array_column($cat['categorias'], 'nome', 'id')[$p['categoria']] ?? 'Produtos';
cabecalho_pagina($p['nome'], '', ['Produtos' => 'produtos']);
$variantes = $p['variantes'];
// Conteúdo trazido da loja (aprovado no painel): fotos de todas as versões, descrição, vídeos e manuais
$comConteudo = array_values(array_filter($variantes, fn($v) => !empty($v['conteudo'])));
usort($comConteudo, fn($a, $b) => (int)(($b['disponivel'] ?? true) !== false) - (int)(($a['disponivel'] ?? true) !== false));
$principal = $comConteudo[0]['conteudo'] ?? null;
$fotos = []; $videos = []; $manuais = []; $abas = []; $avaliacoes = ''; $nota = null;
foreach ($comConteudo as $v) {
    foreach ($v['conteudo']['imagens'] ?? [] as $f) $fotos[$f] = true;
    foreach ($v['conteudo']['abas'] ?? [] as $ab) $abas[$ab['titulo']] ??= $ab;
    if ($avaliacoes === '' && !empty($v['conteudo']['avaliacoes'])) { $avaliacoes = $v['conteudo']['avaliacoes']; $nota = $v['conteudo']['nota'] ?? null; }
    foreach ($v['conteudo']['videos'] ?? [] as $vd) $videos[$vd['provedor'] . ':' . $vd['id']] = $vd;
    foreach ($v['conteudo']['manuais'] ?? [] as $mn) $manuais[$mn['url']] = $mn;
}
$fotos = array_keys($fotos) ?: [$p['imagem']];
// Fotos que aparecem ao abrir a página: as da 1ª versão, na 1ª cor (cada cor tem a sua galeria na loja)
$v0 = $variantes[0] ?? [];
$cor0 = cores_variante($v0)[0]['cor'] ?? null;
$fotosGerais0 = !empty($v0['conteudo']['imagens']) ? $v0['conteudo']['imagens'] : $fotos;
$fotosCor0 = $cor0 ? ($v0['conteudo']['fotosCor'][$cor0] ?? []) : [];
// cor com galeria completa (3+ fotos): só ela; cor com 1 ou 2 fotos: elas primeiro e depois as fotos gerais
$fotosIniciais = count($fotosCor0) >= 3 ? $fotosCor0 : array_values(array_unique(array_merge($fotosCor0, $fotosGerais0)));
$descricaoLoja = '';
foreach ($comConteudo as $v) if (!empty($v['conteudo']['descricao'])) { $descricaoLoja = $v['conteudo']['descricao']; break; }
$dadosJs = array_map(fn($v) => [
    'nome' => $v['nome'], 'preco' => $v['preco'], 'disponivel' => $v['disponivel'] ?? true, 'imagem' => $v['conteudo']['imagens'][0] ?? $v['imagem'] ?? $fotos[0],
    'fotos' => $v['conteudo']['imagens'] ?? [], 'fotosCor' => (object)($v['conteudo']['fotosCor'] ?? []),
    'url' => $cat['loja'] . $v['url'], 'cores' => cores_variante($v), 'temCores' => !empty($v['cores']), 'idProd' => $v['idProd'] ?? null,
    'agua' => $v['agua'] ?? null, 'litros' => $v['litros'] ?? null,
], $variantes);
?>
<section class="secao">
  <div class="container produto">
    <div class="produto-galeria">
      <img id="produto-foto" src="<?= e($fotosIniciais[0]) ?>" alt="<?= e($p['nome']) ?>">
      <div class="produto-miniaturas" aria-label="Fotos do produto"<?= count($fotosIniciais) > 1 ? '' : ' hidden' ?>>
        <?php foreach ($fotosIniciais as $i => $f): ?><button type="button" data-foto="<?= e($f) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?> aria-label="Foto <?= $i + 1 ?>"><img src="<?= e($f) ?>" alt="" loading="lazy"></button><?php endforeach; ?>
      </div>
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

<?php if ($descricaoLoja !== '' || $videos || $manuais || $abas || $avaliacoes !== ''): ?>
<section class="secao secao-clara" id="sobre-produto">
  <div class="container produto-detalhes">
    <?php if ($descricaoLoja !== ''): ?>
      <div class="produto-descricao artigo-corpo"><h2>Sobre o <?= e($p['nome']) ?></h2><?= renderizar_conteudo(sanitizar_html($descricaoLoja)) ?>
        <?php foreach ($abas as $ab): ?><h2><?= e($ab['titulo']) ?></h2><?= renderizar_conteudo(sanitizar_html($ab['html'])) ?><?php endforeach; ?>
        <?php if ($avaliacoes !== ''): ?>
          <h2 id="avaliacoes">Avaliações de clientes<?php if ($nota): ?> <small class="produto-nota"><?= str_repeat('★', (int)round($nota['media'])) . str_repeat('☆', 5 - (int)round($nota['media'])) ?> <?= number_format($nota['media'], 1, ',', '') ?> (<?= (int)$nota['quantidade'] ?>)</small><?php endif; ?></h2>
          <?= sanitizar_html($avaliacoes) ?>
        <?php endif; ?>
      </div>
    <?php elseif ($abas || $avaliacoes !== ''): ?>
      <div class="produto-descricao artigo-corpo"><?php foreach ($abas as $ab): ?><h2><?= e($ab['titulo']) ?></h2><?= renderizar_conteudo(sanitizar_html($ab['html'])) ?><?php endforeach; ?>
        <?php if ($avaliacoes !== ''): ?><h2 id="avaliacoes">Avaliações de clientes</h2><?= sanitizar_html($avaliacoes) ?><?php endif; ?></div>
    <?php endif; ?>
    <?php if ($videos || $manuais): ?>
      <aside class="produto-extras">
        <?php if ($videos): ?><h3>Vídeo<?= count($videos) > 1 ? 's' : '' ?></h3>
          <?php foreach ($videos as $vd) echo renderizar_conteudo('<figure class="midia-embed" data-provedor="' . e($vd['provedor']) . '" data-id="' . e($vd['id']) . '"></figure>'); ?>
        <?php endif; ?>
        <?php if ($manuais): ?><h3>Manuais e documentos</h3>
          <div class="produto-manuais"><?php foreach ($manuais as $mn): ?><a class="material" href="<?= e($mn['url']) ?>" target="_blank" rel="noopener"><span>PDF</span><?= e($mn['titulo']) ?></a><?php endforeach; ?></div>
        <?php endif; ?>
      </aside>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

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
