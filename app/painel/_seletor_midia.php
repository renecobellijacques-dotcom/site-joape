<dialog class="seletor" id="seletor-midia" aria-labelledby="seletor-titulo">
  <div class="seletor-topo">
    <h2 id="seletor-titulo">Imagens e vídeos</h2>
    <button type="button" class="seletor-fechar" data-fechar aria-label="Fechar">✕</button>
  </div>
  <div class="seletor-abas" role="tablist">
    <button type="button" role="tab" data-aba="biblioteca" aria-selected="true">Biblioteca</button>
    <?php if (pode('midia.enviar')): ?><button type="button" role="tab" data-aba="enviar" aria-selected="false">Enviar do computador</button><?php endif; ?>
    <button type="button" role="tab" data-aba="link" aria-selected="false" hidden>Link do YouTube / Instagram</button>
  </div>

  <div class="seletor-corpo">
    <section data-painel="biblioteca">
      <div class="seletor-filtros">
        <input type="search" placeholder="Buscar por nome ou descrição…" data-busca>
        <select data-tipo><option value="">Imagens e vídeos</option><option value="imagem">Só imagens</option><option value="video">Só vídeos</option></select>
      </div>
      <div class="grade-midia" data-grade></div>
      <button type="button" class="botao botao-contorno" data-mais hidden>Carregar mais</button>
    </section>

    <?php if (pode('midia.enviar')): ?>
    <section data-painel="enviar" hidden>
      <label class="soltar" data-soltar>
        <input type="file" multiple accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime" data-arquivos>
        <strong>Arraste arquivos aqui ou clique para escolher</strong>
        <span>Imagens: JPG, PNG, WebP ou GIF até <?= (int)config('upload.imagem_max_mb', 15) ?> MB — reduzidas e convertidas automaticamente.<br>
        Vídeos: MP4 (recomendado), WebM ou MOV até <?= (int)config('upload.video_max_mb', 200) ?> MB. Vídeos longos: prefira o YouTube.</span>
      </label>
      <ul class="lista-envios" data-envios></ul>
    </section>
    <?php endif; ?>

    <section data-painel="link" hidden>
      <label class="rotulo" for="seletor-link">Cole o link do vídeo</label>
      <input type="url" id="seletor-link" placeholder="https://www.youtube.com/watch?v=… ou https://www.instagram.com/reel/…" data-link>
      <p class="mini-info">Aceita YouTube (inclusive Shorts), Vimeo e Instagram. O vídeo continua hospedado lá — o site não fica mais pesado.</p>
      <label class="rotulo" for="seletor-legenda">Legenda <small>(opcional)</small></label>
      <input id="seletor-legenda" data-legenda-link>
      <p class="erro-campo" data-link-erro></p>
    </section>
  </div>

  <div class="seletor-detalhe" data-detalhe hidden>
    <img alt="" data-det-img>
    <div>
      <p data-det-info></p>
      <label class="rotulo">Descrição da imagem (para acessibilidade e Google)
        <input data-det-alt maxlength="255" placeholder="Ex.: Climatizador Guarujá instalado em galpão de madeireira"></label>
      <label class="rotulo">Legenda <small>(opcional)</small><input data-det-legenda maxlength="255"></label>
    </div>
  </div>

  <div class="seletor-rodape">
    <span data-contagem></span>
    <button type="button" class="botao botao-contorno" data-fechar>Cancelar</button>
    <button type="button" class="botao botao-cheio" data-confirmar-selecao disabled>Inserir</button>
  </div>
</dialog>
