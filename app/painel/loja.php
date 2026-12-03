<?php
/** @var array $pendentes @var array $historico @var array $verificacoes @var ?array $andamento @var bool $temReferencia */
$podeAplicar = pode('loja.aplicar');
$loja = loja_base();
$ultima = null;
foreach ($verificacoes as $v) if ($v['status'] === 'concluida') { $ultima = $v; break; }
$novos = array_values(array_filter($pendentes, fn($m) => $m['tipo'] === 'novo_produto'));
$demais = array_values(array_filter($pendentes, fn($m) => $m['tipo'] !== 'novo_produto'));
$grupos = [];
foreach ($demais as $m) $grupos[$m['grupo']][] = $m;
$statusVer = ['concluida' => 'Concluída', 'andamento' => 'Em andamento', 'cancelada' => 'Cancelada', 'interrompida' => 'Interrompida', 'falhou' => 'Falhou'];
?>
<section class="bloco">
  <h2>Verificar a loja</h2>
  <p>O site lê as páginas públicas de <a href="<?= e($loja) ?>" target="_blank" rel="noopener"><?= e(parse_url($loja, PHP_URL_HOST)) ?></a>:
     produtos, preços, cores, disponibilidade, ficha técnica e páginas como garantia e trocas. Depois mostra aqui o que estiver diferente do site.
     <strong>Nada muda no site sem a aprovação de alguém</strong> — e, ao aprovar, o sistema confere de novo se o cadastro ainda está como na verificação.</p>

  <div class="mini-info">
    <?php if ($ultima): ?>
      Última verificação: <strong><?= e(data_br($ultima['concluido_em'], true)) ?></strong>
      (<?= $ultima['origem'] === 'agendada' ? 'automática' : 'por ' . e($ultima['quem'] ?? '—') ?>) ·
      <?= (int)$ultima['paginas'] ?> páginas lidas · <?= (int)$ultima['mudancas'] ?> mudança(s) nova(s)
      <?php $errosUlt = json_decode($ultima['erros'] ?: '[]', true) ?: []; if ($errosUlt): ?>
        · <details class="det-inline"><summary><?= count($errosUlt) ?> página(s) com erro</summary><ul><?php foreach ($errosUlt as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></details>
      <?php endif; ?>
    <?php else: ?>
      A loja ainda não foi verificada.
    <?php endif; ?>
    · Preços do site atualizados em <strong><?= e($dataPrecos) ?></strong>
  </div>
  <?php if (!$temReferencia): ?>
    <p class="dica">A primeira verificação já compara preços, cores, disponibilidade e produtos novos. Ela também guarda uma “fotografia” dos textos e fotos da loja; mudanças de texto e de fotos aparecem a partir da verificação seguinte.</p>
  <?php endif; ?>

  <div class="botoes-linha">
    <button type="button" class="botao botao-cheio" id="loja-verificar" data-andamento="<?= $andamento ? (int)$andamento['id'] : '' ?>">
      <?= $andamento ? 'Continuar a verificação em andamento' : '🔎 Verificar a loja agora' ?></button>
    <?php if ($andamento): ?>
      <form method="post" action="<?= e(url('painel/loja/cancelar')) ?>"><?= csrf_campo() ?><button class="botao botao-texto">Cancelar verificação</button></form>
    <?php endif; ?>
  </div>
  <div class="progresso" id="loja-progresso" hidden><div class="progresso-barra"><span></span></div><p></p></div>
  <ul class="lista-log" id="loja-log"></ul>
</section>

<?php if ($novos): ?>
<section class="bloco">
  <h2>Produtos novos na loja <span class="contador"><?= count($novos) ?></span></h2>
  <p>Estes produtos estão à venda na loja e ainda não aparecem no site.</p>
  <?php foreach ($novos as $m): $d = json_decode($m['depois'], true); ?>
    <article class="loja-novo">
      <div class="loja-novo-info">
        <?php if (!empty($d['imagem'])): ?><img src="<?= e($d['imagem']) ?>" alt="" loading="lazy" width="120" height="120"><?php endif; ?>
        <div>
          <h3><?= e($d['nome']) ?></h3>
          <p><?= $d['preco'] ? e(moeda((float)$d['preco'])) : 'Sob consulta' ?> · <?= $d['disponivel'] ? 'Disponível' : 'Indisponível' ?> · Categoria na loja: <?= e($d['categoria'] ?: '—') ?> · Código <?= (int)$d['id'] ?>
            · <a href="<?= e($loja . $d['url']) ?>" target="_blank" rel="noopener">ver na loja ↗</a></p>
          <?php if ($d['skus']): ?><p class="nota">Variações: <?= e(implode(' · ', array_map(fn($s) => $s['nome'] . ($s['preco'] ? ' ' . moeda((float)$s['preco']) : '') . ($s['disponivel'] ? '' : ' (indisponível)'), $d['skus']))) ?></p><?php endif; ?>
          <?php if ($d['ficha']): ?><details><summary>Ficha técnica da loja</summary><ul><?php foreach ($d['ficha'] as $r => $val): ?><li><strong><?= e($r) ?>:</strong> <?= e($val) ?></li><?php endforeach; ?></ul></details><?php endif; ?>
          <small>Encontrado em <?= e(data_br($m['criado_em'], true)) ?></small>
        </div>
      </div>
      <?php if ($podeAplicar): ?>
      <form method="post" action="<?= e(url('painel/loja/adicionar')) ?>" class="loja-novo-form">
        <?= csrf_campo() ?>
        <input type="hidden" name="mid" value="<?= (int)$m['id'] ?>">
        <input type="hidden" name="ids[]" value="<?= (int)$m['id'] ?>">
        <fieldset>
          <label class="check"><input type="radio" name="modo" value="novo" checked> Adicionar como produto novo no catálogo</label>
          <div class="loja-modo" data-modo="novo">
            <label class="rotulo">Nome no site <input type="text" name="nome" value="<?= e($d['nome']) ?>" maxlength="120"></label>
            <label class="rotulo">Categoria
              <select name="categoria"><?php foreach ($categoriasSite as $cid => $cn): if ($cid === 'climatizadores') continue; ?><option value="<?= e($cid) ?>"><?= e($cn) ?></option><?php endforeach; ?></select></label>
            <label class="rotulo">Descrição curta <textarea name="descricao" rows="3" maxlength="400"><?= e(texto_curto(trim(preg_split('~\bFicha t[ée]cnica\b~iu', $d['descricao'])[0]), 300)) ?></textarea></label>
          </div>
          <label class="check"><input type="radio" name="modo" value="variante"> Adicionar como versão de um produto que já está no site</label>
          <div class="loja-modo" data-modo="variante" hidden>
            <label class="rotulo">Produto do site
              <select name="produto"><option value="">— escolha —</option>
                <?php foreach ($produtosSite as $gn => $lista): ?><optgroup label="<?= e($gn) ?>"><?php foreach ($lista as $slug => $pn): ?><option value="<?= e($slug) ?>"><?= e($pn) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?>
              </select></label>
            <label class="rotulo">Nome da versão <input type="text" name="nome_versao" value="<?= e($d['nome']) ?>" maxlength="120"></label>
            <div class="duas-colunas">
              <label class="rotulo">Água (climatizadores)
                <select name="agua"><option value="reservatorio">Reservatório</option><option value="rede">Rede hidráulica</option></select></label>
              <label class="rotulo">Litros do reservatório <input type="number" name="litros" min="0" max="500"></label>
            </div>
          </div>
        </fieldset>
        <div class="botoes-linha">
          <button class="botao botao-cheio">Adicionar ao site</button>
          <button class="botao botao-contorno" formaction="<?= e(url('painel/loja/decidir')) ?>" name="acao" value="ignorar">Ignorar desta vez</button>
          <button class="botao botao-texto" formaction="<?= e(url('painel/loja/decidir')) ?>" name="acao" value="ignorar_sempre"
                  data-confirmar="Ignorar este produto sempre? Ele não vai mais aparecer como novo nas próximas verificações.">Ignorar sempre</button>
        </div>
      </form>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<section class="bloco">
  <h2>Mudanças para aprovar <?php if ($demais): ?><span class="contador"><?= count($demais) ?></span><?php endif; ?></h2>
  <?php if (!$demais): ?>
    <p class="vazio"><?= $ultima ? 'Nada pendente: o site está igual à loja na última verificação. ✅' : 'Rode a primeira verificação para comparar o site com a loja.' ?></p>
  <?php else: ?>
    <?php if (!$podeAplicar): ?><p class="dica">Você pode ver as mudanças; a aprovação é feita por quem tem a permissão “Aprovar ou ignorar mudanças da loja”.</p><?php endif; ?>
    <form method="post" action="<?= e(url('painel/loja/decidir')) ?>" id="loja-form">
      <?= csrf_campo() ?>
      <?php if ($podeAplicar): ?><label class="check"><input type="checkbox" data-marcar-todos="loja-form"> Marcar todas</label><?php endif; ?>
      <?php foreach ($grupos as $grupo => $itens): ?>
        <h3 class="loja-grupo"><?= e($grupo) ?></h3>
        <div class="tabela-rolagem">
        <table class="tabela loja-tabela">
          <thead><tr><?php if ($podeAplicar): ?><th class="col-check"><input type="checkbox" data-marcar-grupo aria-label="Marcar o grupo"></th><?php endif; ?><th>O que mudou</th><th>No site hoje</th><th>Na loja</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($itens as $m):
              $antes = json_decode((string)$m['antes'], true); $depois = json_decode((string)$m['depois'], true);
              $info = in_array($m['tipo'], LOJA_INFORMATIVAS, true);
              $longo = in_array($m['tipo'], ['descricao', 'pagina', 'pagina_nova'], true); ?>
            <tr class="<?= $info ? 'loja-info' : '' ?>">
              <?php if ($podeAplicar): ?><td class="col-check"><input type="checkbox" name="ids[]" value="<?= (int)$m['id'] ?>" aria-label="Selecionar"></td><?php endif; ?>
              <td><span class="selo <?= $info ? 'selo-rascunho' : 'selo-revisao' ?>"><?= e(LOJA_TIPOS[$m['tipo']] ?? $m['tipo']) ?></span>
                  <?= e($m['titulo']) ?><?php if ($info): ?><small class="nota">Só informa — ao aprovar, fica marcada como vista.</small><?php endif; ?></td>
              <?php if ($m['tipo'] === 'conteudo'): $sens = termos_sensiveis_em((string)$depois['descricao'] . ' ' . implode(' ', array_column($depois['abas'] ?? [], 'html'))); ?>
                <td colspan="2" class="loja-conteudo">
                  <ul class="loja-resumo"><?php foreach (loja_resumo_conteudo($antes, $depois) as $linha): ?><li><?= e($linha) ?></li><?php endforeach; ?></ul>
                  <?php if ($sens): ?><p class="loja-alerta">⚠ A descrição da loja cita termos de saúde/eficiência que pedem conferência: <strong><?= e(implode(', ', $sens)) ?></strong>.</p><?php endif; ?>
                  <details><summary>Ver o que vai para o site</summary>
                    <?php if ($depois['imagens']): ?><p class="nota">Galeria principal</p><div class="loja-fotos"><?php foreach ($depois['imagens'] as $img): ?><a href="<?= e($img) ?>" target="_blank" rel="noopener"><img src="<?= e($img) ?>" alt="" loading="lazy" width="56" height="56"></a><?php endforeach; ?></div><?php endif; ?>
                    <?php foreach ($depois['fotosCor'] ?? [] as $corNome => $imgs): ?><p class="nota">Cor <?= e($corNome) ?></p><div class="loja-fotos"><?php foreach ($imgs as $img): ?><a href="<?= e($img) ?>" target="_blank" rel="noopener"><img src="<?= e($img) ?>" alt="" loading="lazy" width="56" height="56"></a><?php endforeach; ?></div><?php endforeach; ?>
                    <?php if ($depois['videos']): ?><div class="loja-fotos"><?php foreach ($depois['videos'] as $vd): ?><a href="<?= e(loja_link_video($vd)) ?>" target="_blank" rel="noopener" class="loja-video" title="Abrir o vídeo"><?php if ($mv = loja_miniatura_video($vd)): ?><img src="<?= e($mv) ?>" alt="" loading="lazy" width="100" height="56"><?php endif; ?><span>▶</span></a><?php endforeach; ?></div><?php endif; ?>
                    <?php if ($depois['manuais']): ?><p><?php foreach ($depois['manuais'] as $mn): ?><a href="<?= e($mn['url']) ?>" target="_blank" rel="noopener">📄 <?= e($mn['titulo']) ?></a> <?php endforeach; ?></p><?php endif; ?>
                    <?php if ($depois['descricao'] !== ''): ?><div class="loja-descricao"><?= renderizar_conteudo(sanitizar_html($depois['descricao'])) ?></div><?php endif; ?>
                    <?php foreach ($depois['abas'] ?? [] as $aba): ?><div class="loja-descricao"><h4><?= e($aba['titulo']) ?></h4><?= sanitizar_html($aba['html']) ?></div><?php endforeach; ?>
                    <?php if (!empty($depois['avaliacoes'])): ?><div class="loja-descricao"><h4>Avaliações</h4><?= sanitizar_html($depois['avaliacoes']) ?></div><?php endif; ?>
                  </details></td>
              <?php elseif ($m['tipo'] === 'imagens'): ?>
                <td><?= e(loja_valor_legivel('imagens', $antes)) ?></td>
                <td><div class="loja-fotos"><?php foreach (array_slice((array)$depois, 0, 6) as $img): ?><img src="<?= e($img) ?>" alt="" loading="lazy" width="56" height="56"><?php endforeach; ?></div></td>
              <?php elseif ($longo): ?>
                <td colspan="2"><details><summary>Ver o trecho que mudou</summary>
                  <?php if ($antes !== null): ?><p class="loja-antes"><strong>Antes:</strong> <?= e((string)$antes) ?></p><?php endif; ?>
                  <p class="loja-depois"><strong><?= $antes !== null ? 'Agora' : 'Texto' ?>:</strong> <?= e((string)$depois) ?></p></details>
                  <?php if (in_array($m['tipo'], ['pagina', 'descricao'], true)): ?><small class="nota">Se for uma regra (garantia, trocas, prazo), confira se o site precisa da mesma alteração.</small><?php endif; ?></td>
              <?php else: ?>
                <td><?= e(loja_valor_legivel($m['tipo'], $antes)) ?></td>
                <td><strong><?= e(loja_valor_legivel($m['tipo'], $depois)) ?></strong></td>
              <?php endif; ?>
              <td class="loja-ver"><?php if ($m['url'] !== null): ?><a href="<?= e($loja . $m['url']) ?>" target="_blank" rel="noopener" title="Abrir na loja">↗</a><?php endif; ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
      <?php endforeach; ?>
      <?php if ($podeAplicar): ?>
      <div class="botoes-linha loja-acoes">
        <button class="botao botao-cheio" name="acao" value="aplicar" data-confirmar="Aplicar no site as mudanças marcadas?">✔ Aplicar selecionadas</button>
        <button class="botao botao-contorno" name="acao" value="ignorar">Ignorar selecionadas</button>
      </div>
      <p class="nota">Ignorar não muda o site. Se a loja mudar de novo o mesmo item, ele volta a aparecer aqui.</p>
      <?php endif; ?>
    </form>
  <?php endif; ?>
</section>

<details class="bloco">
  <summary><h2>Histórico de decisões</h2></summary>
  <?php if ($historico): ?>
  <div class="tabela-rolagem"><table class="tabela">
    <thead><tr><th>Quando</th><th>Item</th><th>Decisão</th><th>Por</th></tr></thead>
    <tbody><?php foreach ($historico as $h): ?>
      <tr><td><?= e(data_br((string)$h['decidido_em'], true)) ?></td>
          <td><?= e(LOJA_TIPOS[$h['tipo']] ?? $h['tipo']) ?> · <?= e($h['titulo']) ?>
            <?php if (!in_array($h['tipo'], array_merge(LOJA_INFORMATIVAS, ['novo_produto', 'conteudo']), true)): ?><small class="nota"><?= e(loja_valor_legivel($h['tipo'], json_decode((string)$h['antes'], true))) ?> → <?= e(loja_valor_legivel($h['tipo'], json_decode((string)$h['depois'], true))) ?></small><?php endif; ?></td>
          <td><span class="selo <?= $h['status'] === 'aplicada' ? 'selo-publicada' : 'selo-arquivada' ?>"><?= $h['status'] === 'aplicada' ? 'Aprovada' : 'Ignorada' ?></span> <small><?= e((string)$h['nota']) ?></small></td>
          <td><?= e($h['quem'] ?? '—') ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php else: ?><p class="vazio">Nenhuma decisão ainda.</p><?php endif; ?>
</details>

<details class="bloco">
  <summary><h2>Verificações recentes</h2></summary>
  <?php if ($verificacoes): ?>
  <div class="tabela-rolagem"><table class="tabela">
    <thead><tr><th>Início</th><th>Origem</th><th>Situação</th><th>Páginas</th><th>Mudanças novas</th></tr></thead>
    <tbody><?php foreach ($verificacoes as $v): ?>
      <tr><td><?= e(data_br($v['iniciado_em'], true)) ?></td><td><?= $v['origem'] === 'agendada' ? 'Automática' : e($v['quem'] ?? '—') ?></td>
          <td><?= e($statusVer[$v['status']] ?? $v['status']) ?></td><td><?= (int)$v['paginas'] ?></td><td><?= (int)$v['mudancas'] ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php else: ?><p class="vazio">Nenhuma verificação ainda.</p><?php endif; ?>
  <p class="nota">Verificação diária automática (opcional): peça ao responsável pelo servidor para agendar <code>php ferramentas/verificar-loja.php</code>. Ela só prepara a lista para aprovação.</p>
</details>
