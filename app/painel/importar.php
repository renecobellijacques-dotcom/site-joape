<section class="bloco form-estreito">
  <h2>Trazer as notícias do site atual (WordPress)</h2>
  <p>Busca as notícias em <code><?= e(config('wordpress_api')) ?></code> e as cria aqui, mantendo título, data, texto, imagem de capa e vídeos do YouTube. Já foram importadas: <strong id="imp-total"><?= (int)$importadas ?></strong>.</p>
  <ul class="lista-check">
    <li>Pode rodar quantas vezes quiser: notícias já importadas são <strong>atualizadas</strong>, não duplicadas.</li>
    <li>A marcação do Elementor é removida e listas repetidas são corrigidas.</li>
    <li>Notícias que falam de Covid, vírus, bactérias ou descontaminação entram como <strong>Aguardando revisão</strong>, para a Joape decidir se voltam ao ar.</li>
    <li>Os endereços antigos (joape.com.br/nome-da-noticia/) passam a redirecionar para os novos.</li>
  </ul>
  <label class="check"><input type="checkbox" id="imp-baixar" checked> Copiar as imagens para este servidor (recomendado — o site não depende mais do servidor antigo)</label>
  <button type="button" class="botao botao-cheio" id="imp-iniciar">Iniciar importação</button>
  <div class="progresso" id="imp-progresso" hidden><div class="progresso-barra"><span></span></div><p></p></div>
  <ul class="lista-log" id="imp-log"></ul>
</section>

<section class="bloco form-estreito">
  <h2>Copiar as imagens para este servidor</h2>
  <p>Banners, fotos de produtos, logos, PDFs de materiais e capas dos cases ainda são carregados de <code>joape.com.br/wp-content/uploads</code>,
     e as fotos trazidas da loja virtual (Painel › Loja virtual) vêm de <code>images.tcdn.com.br</code>.
     Rode esta cópia <strong>antes de desligar o WordPress</strong> e de novo depois de aprovar fotos novas da loja — assim o site não depende dos servidores de fora.</p>
  <p>Arquivos copiados: <strong id="orig-copiados"><?= (int)($originais['total'] - count($originais['faltam'])) ?></strong> de <strong><?= (int)$originais['total'] ?></strong> ·
     Capas ainda externas: <strong id="orig-externas"><?= (int)$originais['externas'] ?></strong></p>
  <button type="button" class="botao botao-cheio" id="orig-iniciar"<?= !$originais['faltam'] && !$originais['externas'] ? ' disabled' : '' ?>>Copiar imagens</button>
  <ul class="lista-log" id="orig-log"></ul>
</section>
