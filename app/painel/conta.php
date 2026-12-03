<?php $u = usuario_atual(); foreach ($erros as $er): ?><div class="alerta alerta-erro" role="alert"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" class="bloco form-estreito">
  <?= csrf_campo() ?>
  <p>E-mail: <strong><?= e($u['email']) ?></strong> · Perfil: <strong><?= e($u['perfil_nome']) ?></strong></p>
  <label class="rotulo">Seu nome <input name="nome" required value="<?= e($u['nome']) ?>"></label>
  <h2>Trocar senha</h2>
  <label class="rotulo">Senha atual <input type="password" name="senha_atual" autocomplete="current-password"></label>
  <label class="rotulo">Nova senha <input type="password" name="senha_nova" autocomplete="new-password" minlength="<?= (int)config('senha_min_caracteres', 10) ?>"></label>
  <label class="rotulo">Repita a nova senha <input type="password" name="senha_nova2" autocomplete="new-password"></label>
  <button class="botao botao-cheio">Salvar</button>
</form>
