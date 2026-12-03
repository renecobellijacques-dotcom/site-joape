<?php
$novo = empty($n['id']);
$st = $n['status'] ?? 'rascunho';
$capa = !empty($n['capa_id']) ? midia_por_id((int)$n['capa_id']) : null;
$produtosSel = array_filter(explode(',', (string)($n['produtos'] ?? '')));
$dataLocal = !empty($n['publicar_em']) ? date('Y-m-d\TH:i', strtotime($n['publicar_em'])) : '';
$somenteRevisao = !$novo && $podeRevisar && !pode_editar_noticia($n);
?>
<?php foreach ($erros as $er): ?><div class="alerta alerta-erro" role="alert"><?= e($er) ?></div><?php endforeach; ?>

<?php if (!$novo && !empty($n['nota_revisao']) && $st === 'rascunho'): ?>
  <div class="alerta alerta-aviso"><strong>💬 Observações do revisor:</strong><br><?= nl2br(e($n['nota_revisao'])) ?></div>
<?php endif; ?>
<?php if ($st === 'revisao' && !$podeRevisar): ?>
  <div class="alerta alerta-aviso">Esta notícia está aguardando revisão de um editor.</div>
<?php endif; ?>

<form method="post" class="form-noticia" id="form-noticia" action="<?= e(url($novo ? 'painel/noticias/nova' : 'painel/noticias/' . $n['id'])) ?>">
  <?= csrf_campo() ?>
  <input type="hidden" name="versao" value="<?= e($n['atualizado_em'] ?? '') ?>">
  <input type="hidden" name="conteudo" id="campo-conteudo">
  <input type="hidden" name="capa_id" id="campo-capa" value="<?= e((string)($n['capa_id'] ?? '')) ?>">
  <input type="hidden" name="galeria" id="campo-galeria" value="<?= e(implode(',', array_column($galeriaMidias, 'id'))) ?>">

  <div class="editor-colunas">
    <div class="editor-principal">
      <label class="rotulo" for="titulo">Título</label>
      <input id="titulo" name="titulo" class="campo-titulo" required maxlength="255" value="<?= e($n['titulo'] ?? '') ?>" placeholder="Escreva um título claro e direto" <?= $somenteRevisao ? 'readonly' : '' ?>>
      <p class="endereco-previa">Endereço: <?= e(url_absoluta('noticias/')) ?><input name="slug" id="slug" value="<?= e($n['slug'] ?? '') ?>" placeholder="gerado-a-partir-do-titulo" aria-label="Endereço da notícia" <?= $somenteRevisao ? 'readonly' : '' ?>></p>

      <div class="editor" id="editor" data-somente-leitura="<?= $somenteRevisao ? '1' : '0' ?>">
        <div class="editor-barra" role="toolbar" aria-label="Formatação">
          <button type="button" data-cmd="formatBlock" data-valor="h2" title="Título de seção">T1</button>
          <button type="button" data-cmd="formatBlock" data-valor="h3" title="Subtítulo">T2</button>
          <button type="button" data-cmd="formatBlock" data-valor="p" title="Parágrafo">¶</button>
          <span class="sep"></span>
          <button type="button" data-cmd="bold" title="Negrito (Ctrl+B)"><b>N</b></button>
          <button type="button" data-cmd="italic" title="Itálico (Ctrl+I)"><i>I</i></button>
          <button type="button" data-cmd="insertUnorderedList" title="Lista">• Lista</button>
          <button type="button" data-cmd="insertOrderedList" title="Lista numerada">1. Lista</button>
          <button type="button" data-cmd="formatBlock" data-valor="blockquote" title="Citação">❝</button>
          <button type="button" data-cmd="link" title="Inserir link">🔗</button>
          <button type="button" data-cmd="unlink" title="Remover link">⛓️‍💥</button>
          <span class="sep"></span>
          <button type="button" data-cmd="imagem" class="destaque" title="Inserir imagem">🖼️ Imagem</button>
          <button type="button" data-cmd="video" class="destaque" title="Inserir vídeo">🎬 Vídeo</button>
          <span class="sep"></span>
          <button type="button" data-cmd="removeFormat" title="Limpar formatação">⌫</button>
          <button type="button" data-cmd="html" title="Ver código HTML">&lt;/&gt;</button>
        </div>
        <div class="editor-area" id="editor-area" contenteditable="<?= $somenteRevisao ? 'false' : 'true' ?>" aria-label="Texto da notícia"><?= $n['conteudo'] ?? '' ?></div>
        <textarea class="editor-html" id="editor-html" hidden aria-label="Código HTML"></textarea>
        <p class="editor-rodape"><span id="contador-palavras">0 palavras</span> · Imagens e vídeos são inseridos onde o cursor estiver.</p>
      </div>

      <label class="rotulo" for="resumo">Resumo <small>(aparece nas listas e no Google; até 400 caracteres)</small></label>
      <textarea id="resumo" name="resumo" rows="3" maxlength="400" data-contador <?= $somenteRevisao ? 'readonly' : '' ?>><?= e($n['resumo'] ?? '') ?></textarea>

      <section class="bloco">
        <h2>Galeria de fotos e vídeos <small>(opcional — aparece no fim da notícia)</small></h2>
        <div class="galeria-editor" id="galeria-editor">
          <?php foreach ($galeriaMidias as $g): $j = midia_json($g); ?>
            <div class="gal-item" data-id="<?= (int)$g['id'] ?>"><img src="<?= e($j['miniatura']) ?>" alt=""><?= $g['tipo'] === 'video' ? '<span class="gal-video">▶</span>' : '' ?>
              <div class="gal-acoes"><button type="button" data-gal="esq" title="Mover para a esquerda">←</button><button type="button" data-gal="dir" title="Mover para a direita">→</button><button type="button" data-gal="rem" title="Remover da galeria">✕</button></div></div>
          <?php endforeach; ?>
        </div>
        <?php if (!$somenteRevisao): ?><button type="button" class="botao botao-contorno" id="galeria-adicionar">＋ Adicionar fotos ou vídeos</button><?php endif; ?>
      </section>
    </div>

    <aside class="editor-lateral">
      <section class="bloco bloco-publicar">
        <h2>Publicação</h2>
        <p>Status: <span class="selo selo-<?= e($st) ?>"><?= e(STATUS_NOTICIA[$st] ?? $st) ?></span></p>
        <?php if (!$novo): ?><p class="mini-info">Autor: <?= e($autorNome ?? '—') ?><br>Última alteração: <?= e(data_br($n['atualizado_em'] ?? '', true)) ?></p><?php endif; ?>

        <?php if (pode('noticias.publicar') || $podeRevisar): ?>
          <label class="rotulo" for="publicar_em">Data de publicação <small>(futura = agendar)</small></label>
          <input type="datetime-local" id="publicar_em" name="publicar_em" value="<?= e($dataLocal) ?>">
          <?php if (pode('noticias.publicar')): ?><label class="check"><input type="checkbox" name="destaque" value="1"<?= !empty($n['destaque']) ? ' checked' : '' ?>> ⭐ Destacar no topo das notícias</label><?php endif; ?>
          <label class="check check-saude"><input type="checkbox" name="confirmo_saude" value="1"> Revisei: o texto não promete proteção contra doenças, vírus ou bactérias</label>
        <?php endif; ?>

        <?php if ($podeRevisar): ?>
          <div class="revisao-caixa">
            <label class="rotulo" for="nota_revisao">Observações para o autor (ao devolver)</label>
            <textarea id="nota_revisao" name="nota_revisao" rows="3"></textarea>
            <div class="botoes-col">
              <button class="botao botao-cheio" name="acao" value="aprovar">✅ Aprovar e publicar</button>
              <button class="botao botao-contorno" name="acao" value="devolver" formnovalidate>↩ Devolver ao autor</button>
            </div>
          </div>
        <?php endif; ?>

        <?php if (!$somenteRevisao): ?>
        <div class="botoes-col">
          <?php if (pode('noticias.publicar')): ?>
            <?php if (in_array($st, ['publicada', 'agendada'], true)): ?>
              <button class="botao botao-cheio" name="acao" value="publicar">Atualizar publicação</button>
            <?php else: ?>
              <button class="botao botao-cheio" name="acao" value="publicar" id="botao-publicar">Publicar</button>
            <?php endif; ?>
          <?php elseif ($st === 'rascunho'): ?>
            <button class="botao botao-cheio" name="acao" value="revisao">Enviar para revisão</button>
          <?php endif; ?>
          <button class="botao botao-contorno" name="acao" value="salvar"><?= in_array($st, ['publicada', 'agendada'], true) ? 'Salvar' : 'Salvar rascunho' ?></button>
          <?php if (!$novo): ?><a class="botao botao-contorno" href="<?= e(url('painel/noticias/' . $n['id'] . '/previa')) ?>" target="_blank">👁 Pré-visualizar</a><?php endif; ?>
          <?php if (!$novo && pode('noticias.publicar') && in_array($st, ['publicada', 'agendada'], true)): ?>
            <button class="botao botao-texto" name="acao" value="despublicar" formnovalidate data-confirmar="Retirar esta notícia do site? Ela volta a ser rascunho.">Retirar do site</button>
          <?php endif; ?>
          <?php if (!$novo && pode('noticias.publicar') && $st !== 'arquivada'): ?>
            <button class="botao botao-texto" name="acao" value="arquivar" formnovalidate data-confirmar="Arquivar esta notícia? Ela sai do site, mas continua no painel.">Arquivar</button>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </section>

      <section class="bloco">
        <h2>Imagem de capa</h2>
        <div class="capa-previa" id="capa-previa"><?php if ($capa): ?><img src="<?= e(midia_url($capa, 800)) ?>" alt=""><?php else: ?><span>Sem capa</span><?php endif; ?></div>
        <?php if (!$somenteRevisao): ?>
          <button type="button" class="botao botao-contorno" id="capa-escolher">Escolher imagem</button>
          <button type="button" class="botao botao-texto" id="capa-remover"<?= $capa ? '' : ' hidden' ?>>Remover</button>
        <?php endif; ?>
      </section>

      <section class="bloco">
        <h2>Categoria</h2>
        <select name="categoria_id" <?= $somenteRevisao ? 'disabled' : '' ?>>
          <option value="">Sem categoria</option>
          <?php foreach (categorias() as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)($n['categoria_id'] ?? 0) === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['nome']) ?></option><?php endforeach; ?>
        </select>
        <?php if ($somenteRevisao): ?><input type="hidden" name="categoria_id" value="<?= e((string)($n['categoria_id'] ?? '')) ?>"><?php endif; ?>
        <p class="mini-info">Notícias em “Cases” aparecem na página Cases do site.</p>
      </section>

      <section class="bloco">
        <h2>Produtos citados</h2>
        <p class="mini-info">Aparecem no fim da notícia com o botão de compra.</p>
        <div class="lista-checks">
          <?php foreach (produtos() as $p): ?>
            <label class="check"><input type="checkbox" name="produtos[]" value="<?= e($p['slug']) ?>"<?= in_array($p['slug'], $produtosSel, true) ? ' checked' : '' ?> <?= $somenteRevisao ? 'disabled' : '' ?>> <?= e($p['nome']) ?></label>
          <?php endforeach; ?>
        </div>
        <?php if ($somenteRevisao): foreach ($produtosSel as $ps): ?><input type="hidden" name="produtos[]" value="<?= e($ps) ?>"><?php endforeach; endif; ?>
      </section>

      <details class="bloco">
        <summary><h2>Google e redes sociais (SEO)</h2></summary>
        <label class="rotulo" for="seo_titulo">Título para o Google <small>(opcional)</small></label>
        <input id="seo_titulo" name="seo_titulo" maxlength="255" value="<?= e($n['seo_titulo'] ?? '') ?>" data-contador="60">
        <label class="rotulo" for="seo_descricao">Descrição para o Google <small>(opcional)</small></label>
        <textarea id="seo_descricao" name="seo_descricao" rows="3" maxlength="300" data-contador="160"><?= e($n['seo_descricao'] ?? '') ?></textarea>
      </details>
    </aside>
  </div>
</form>

<?php if (!$novo && pode('noticias.excluir')): ?>
  <form method="post" action="<?= e(url('painel/noticias/' . $n['id'] . '/excluir')) ?>" class="zona-perigo">
    <?= csrf_campo() ?>
    <button class="botao botao-perigo" data-confirmar="Excluir esta notícia definitivamente? Esta ação não pode ser desfeita.">Excluir notícia</button>
  </form>
<?php endif; ?>
