<?php
$perms = json_decode($perfil['permissoes'] ?? '[]', true) ?: [];
$sistema = !empty($perfil['sistema']);
foreach ($erros as $er): ?><div class="alerta alerta-erro" role="alert"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" class="bloco form-estreito">
  <?= csrf_campo() ?>
  <label class="rotulo">Nome do perfil <input name="nome" required maxlength="80" value="<?= e($perfil['nome'] ?? '') ?>"></label>
  <label class="rotulo">Descrição <input name="descricao" maxlength="255" value="<?= e($perfil['descricao'] ?? '') ?>" placeholder="Ex.: Equipe de marketing — escreve e publica"></label>
  <?php if ($sistema): ?><div class="alerta alerta-aviso">O perfil Administrador sempre tem todas as permissões.</div><?php endif; ?>
  <fieldset class="permissoes" <?= $sistema ? 'disabled' : '' ?>>
    <legend>Permissões</legend>
    <?php $grupo = null; foreach (PERMISSOES as $k => [$g, $desc]): if ($g !== $grupo): $grupo = $g; ?><h3><?= e($g) ?></h3><?php endif; ?>
      <label class="check"><input type="checkbox" name="permissoes[]" value="<?= e($k) ?>"<?= in_array($k, $perms, true) || $sistema ? ' checked' : '' ?>> <?= e($desc) ?></label>
    <?php endforeach; ?>
  </fieldset>
  <div class="botoes-linha">
    <button class="botao botao-cheio">Salvar perfil</button>
    <a class="botao botao-contorno" href="<?= e(url('painel/perfis')) ?>">Voltar</a>
  </div>
</form>
<?php if (!empty($perfil['id']) && !$sistema): ?>
<form method="post" action="<?= e(url('painel/perfis/' . $perfil['id'] . '/excluir')) ?>" class="zona-perigo"><?= csrf_campo() ?>
  <button class="botao botao-perigo" data-confirmar="Excluir este perfil?">Excluir perfil</button></form>
<?php endif; ?>
