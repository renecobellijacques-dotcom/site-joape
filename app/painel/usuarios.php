<div class="topo-acoes">
  <p class="intro">Cada usuário tem um perfil, que define o que ele pode fazer. <?php if (pode('perfis.gerenciar')): ?><a href="<?= e(url('painel/perfis')) ?>">Gerenciar perfis e permissões →</a><?php endif; ?></p>
  <a class="botao" href="<?= e(url('painel/usuarios/novo')) ?>">＋ Novo usuário</a>
</div>
<div class="tabela-rolagem">
<table class="tabela">
  <thead><tr><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Notícias</th><th>Último acesso</th><th>Situação</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($lista as $l): ?>
    <tr class="<?= $l['ativo'] ? '' : 'inativo' ?>">
      <td><strong><?= e($l['nome']) ?></strong><?= (int)$l['id'] === (int)usuario_atual()['id'] ? ' <small>(você)</small>' : '' ?></td>
      <td><?= e($l['email']) ?></td>
      <td><?= e($l['perfil']) ?></td>
      <td><?= (int)$l['noticias'] ?></td>
      <td><small><?= $l['ultimo_acesso'] ? e(data_br($l['ultimo_acesso'], true)) : 'nunca' ?></small></td>
      <td><?= $l['ativo'] ? '<span class="selo selo-publicada">Ativo</span>' : '<span class="selo selo-arquivada">Desativado</span>' ?></td>
      <td><a class="botao botao-texto" href="<?= e(url('painel/usuarios/' . $l['id'])) ?>">Editar</a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
