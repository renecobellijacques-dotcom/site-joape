<div class="topo-acoes">
  <p class="intro">Perfis são níveis de acesso. Marque o que cada perfil pode fazer — as mudanças valem na hora para todos os usuários do perfil.</p>
  <a class="botao" href="<?= e(url('painel/perfis/novo')) ?>">＋ Novo perfil</a>
</div>
<div class="tabela-rolagem">
<table class="tabela tabela-matriz">
  <thead><tr><th>Permissão</th><?php foreach ($perfis as $p): ?><th><a href="<?= e(url('painel/perfis/' . $p['id'])) ?>"><?= e($p['nome']) ?></a><br><small><?= (int)$p['usuarios'] ?> usuário(s)</small></th><?php endforeach; ?></tr></thead>
  <tbody>
  <?php $grupo = null; foreach (PERMISSOES as $k => [$g, $desc]): if ($g !== $grupo): $grupo = $g; ?>
    <tr class="grupo"><th colspan="<?= count($perfis) + 1 ?>"><?= e($g) ?></th></tr>
  <?php endif; ?>
    <tr><td><?= e($desc) ?></td><?php foreach ($perfis as $p): ?><td><?= in_array($k, json_decode($p['permissoes'], true) ?: [], true) ? '✔' : '<span class="nao">—</span>' ?></td><?php endforeach; ?></tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<p class="mini-info">Fluxo de aprovação: quem tem “Criar notícias” mas não tem “Publicar” só consegue <strong>enviar para revisão</strong>. Quem tem “Aprovar ou devolver” recebe essas notícias no Início do painel.</p>
