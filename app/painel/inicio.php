<?php $u = usuario_atual(); ?>
<p class="saudacao">Olá, <?= e(explode(' ', $u['nome'])[0]) ?>! Você entrou como <strong><?= e($u['perfil_nome']) ?></strong>.</p>

<div class="cartoes">
  <?php foreach (['publicada' => '✅', 'agendada' => '🕒', 'revisao' => '👀', 'rascunho' => '📝'] as $s => $ic): ?>
    <a class="cartao" href="<?= e(url('painel/noticias?status=' . $s)) ?>"><span><?= $ic ?></span><strong><?= (int)$contagem[$s] ?></strong><?= e(STATUS_NOTICIA[$s]) ?></a>
  <?php endforeach; ?>
  <a class="cartao" href="<?= e(url('painel/midia')) ?>"><span>🖼️</span><strong><?= (int)$totalMidia ?></strong>Imagens e vídeos</a>
  <?php if ($lojaPendentes !== null): ?>
    <a class="cartao" href="<?= e(url('painel/loja')) ?>"><span>🛒</span><strong><?= (int)$lojaPendentes ?></strong>Mudanças da loja para aprovar
      <small><?= $lojaUltima ? 'verificada em ' . e(data_br($lojaUltima['concluido_em'], true)) : 'loja ainda não verificada' ?></small></a>
  <?php endif; ?>
</div>

<div class="duas">
  <?php if (pode('noticias.revisar')): ?>
  <section class="bloco">
    <h2>Aguardando sua revisão</h2>
    <?php if ($revisao): ?>
      <ul class="lista-simples">
        <?php foreach ($revisao as $r): ?><li><a href="<?= e(url('painel/noticias/' . $r['id'])) ?>"><?= e($r['titulo']) ?></a><small>por <?= e($r['autor'] ?? '—') ?> · <?= e(data_br($r['atualizado_em'], true)) ?></small></li><?php endforeach; ?>
      </ul>
    <?php else: ?><p class="vazio">Nada para revisar. 🎉</p><?php endif; ?>
  </section>
  <?php endif; ?>

  <section class="bloco">
    <h2>Minhas notícias</h2>
    <?php if ($meus): ?>
      <ul class="lista-simples">
        <?php foreach ($meus as $m): ?>
          <li><a href="<?= e(url('painel/noticias/' . $m['id'])) ?>"><?= e($m['titulo']) ?></a>
            <small><span class="selo selo-<?= e($m['status']) ?>"><?= e(STATUS_NOTICIA[$m['status']]) ?></span> <?= e(data_br($m['atualizado_em'], true)) ?></small>
            <?php if ($m['nota_revisao']): ?><small class="nota">💬 Devolvida pelo revisor: <?= e(texto_curto($m['nota_revisao'], 90)) ?></small><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?><p class="vazio">Você ainda não escreveu notícias.</p><?php endif; ?>
    <?php if (pode('noticias.criar')): ?><a class="botao" href="<?= e(url('painel/noticias/nova')) ?>">＋ Escrever notícia</a><?php endif; ?>
  </section>

  <?php if ($agendadas): ?>
  <section class="bloco">
    <h2>Próximas publicações agendadas</h2>
    <ul class="lista-simples"><?php foreach ($agendadas as $a): ?><li><a href="<?= e(url('painel/noticias/' . $a['id'])) ?>"><?= e($a['titulo']) ?></a><small>🕒 <?= e(data_br($a['publicar_em'], true)) ?></small></li><?php endforeach; ?></ul>
  </section>
  <?php endif; ?>
</div>
