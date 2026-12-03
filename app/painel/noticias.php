<div class="topo-acoes">
  <form class="filtros-painel" method="get">
    <input type="search" name="busca" placeholder="Buscar pelo título…" value="<?= e($filtro['busca']) ?>">
    <select name="status"><option value="">Todos os status</option><?php foreach (STATUS_NOTICIA as $k => $v): ?><option value="<?= e($k) ?>"<?= $filtro['status'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
    <select name="categoria"><option value="">Todas as categorias</option><?php foreach (categorias() as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)$filtro['cat'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['nome']) ?></option><?php endforeach; ?></select>
    <?php if (pode('noticias.editar_todas') || pode('noticias.revisar')): ?>
      <select name="autor"><option value="">De todos</option><option value="eu"<?= $filtro['autor'] === 'eu' ? ' selected' : '' ?>>Só as minhas</option></select>
    <?php endif; ?>
    <button class="botao botao-contorno">Filtrar</button>
  </form>
  <?php if (pode('noticias.criar')): ?><a class="botao" href="<?= e(url('painel/noticias/nova')) ?>">＋ Nova notícia</a><?php endif; ?>
</div>

<p class="contagem"><?= (int)$total ?> notícia(s)</p>
<div class="tabela-rolagem">
<table class="tabela">
  <thead><tr><th></th><th>Título</th><th>Status</th><th>Categoria</th><th>Autor</th><th>Data</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($itens as $n): $md = $n['capa_id'] ? midia_por_id((int)$n['capa_id']) : null; ?>
    <tr>
      <td class="mini"><?php if ($md): ?><img src="<?= e(midia_url($md, 400)) ?>" alt="" loading="lazy"><?php endif; ?></td>
      <td><a href="<?= e(url('painel/noticias/' . $n['id'])) ?>"><strong><?= e($n['titulo']) ?></strong></a><?= $n['destaque'] ? ' ⭐' : '' ?>
        <?php if ($n['nota_revisao'] && $n['status'] === 'rascunho'): ?><br><small class="nota">💬 <?= e(texto_curto($n['nota_revisao'], 80)) ?></small><?php endif; ?></td>
      <td><span class="selo selo-<?= e($n['status']) ?>"><?= e(STATUS_NOTICIA[$n['status']] ?? $n['status']) ?></span></td>
      <td><?= e($n['categoria'] ?? '—') ?></td>
      <td><?= e($n['autor'] ?? '—') ?></td>
      <td><small><?= e(data_br($n['publicar_em'] ?: $n['atualizado_em'], true)) ?></small></td>
      <td class="acoes-linha">
        <?php if (in_array($n['status'], ['publicada', 'agendada'], true) && $n['publicar_em'] <= agora()): ?><a href="<?= e(url('noticias/' . $n['slug'])) ?>" target="_blank" rel="noopener" title="Ver no site">↗</a><?php else: ?><a href="<?= e(url('painel/noticias/' . $n['id'] . '/previa')) ?>" target="_blank" title="Pré-visualizar">👁</a><?php endif; ?>
      </td>
    </tr>
  <?php endforeach; if (!$itens): ?><tr><td colspan="7" class="vazio">Nenhuma notícia encontrada.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php if ($paginas > 1): ?>
  <nav class="paginacao"><?php for ($i = 1; $i <= $paginas; $i++): $qs = http_build_query(array_filter(['status' => $filtro['status'], 'categoria' => $filtro['cat'] ?: null, 'busca' => $filtro['busca'], 'autor' => $filtro['autor'], 'pagina' => $i > 1 ? $i : null])); ?>
    <?= $i === $pagina ? '<span aria-current="page">' . $i . '</span>' : '<a href="?' . e($qs) . '">' . $i . '</a>' ?>
  <?php endfor; ?></nav>
<?php endif; ?>
