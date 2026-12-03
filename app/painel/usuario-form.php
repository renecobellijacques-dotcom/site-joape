<?php foreach ($erros as $er): ?><div class="alerta alerta-erro" role="alert"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" class="bloco form-estreito">
  <?= csrf_campo() ?>
  <label class="rotulo">Nome completo <input name="nome" required maxlength="120" value="<?= e($alvo['nome'] ?? '') ?>"></label>
  <label class="rotulo">E-mail (usado para entrar) <input type="email" name="email" required value="<?= e($alvo['email'] ?? '') ?>" autocomplete="off"></label>
  <label class="rotulo">Perfil
    <select name="perfil_id" required>
      <?php foreach ($perfis as $p): ?><option value="<?= (int)$p['id'] ?>"<?= (int)($alvo['perfil_id'] ?? 0) === (int)$p['id'] ? ' selected' : '' ?>><?= e($p['nome']) ?> — <?= e($p['descricao']) ?></option><?php endforeach; ?>
    </select>
  </label>
  <details class="perms-resumo"><summary>O que cada perfil pode fazer?</summary>
    <table class="tabela tabela-matriz"><thead><tr><th>Permissão</th><?php foreach ($perfis as $p): ?><th><?= e($p['nome']) ?></th><?php endforeach; ?></tr></thead><tbody>
      <?php foreach (PERMISSOES as $k => [$grupo, $desc]): ?><tr><td><?= e($desc) ?></td><?php foreach ($perfis as $p): ?><td><?= in_array($k, json_decode($p['permissoes'], true) ?: [], true) ? '✔' : '' ?></td><?php endforeach; ?></tr><?php endforeach; ?>
    </tbody></table>
  </details>
  <label class="rotulo"><?= $novo ? 'Senha inicial' : 'Nova senha <small>(deixe em branco para manter a atual)</small>' ?>
    <input type="password" name="senha" autocomplete="new-password" <?= $novo ? 'required' : '' ?> minlength="<?= (int)config('senha_min_caracteres', 10) ?>">
    <small>Mínimo de <?= (int)config('senha_min_caracteres', 10) ?> caracteres, com letras e números.</small></label>
  <button type="button" class="botao botao-texto" id="gerar-senha">Gerar senha forte</button> <code id="senha-gerada"></code>
  <label class="check"><input type="checkbox" name="ativo" value="1"<?= ($alvo['ativo'] ?? 1) ? ' checked' : '' ?>> Usuário ativo (pode entrar no painel)</label>
  <div class="botoes-linha">
    <button class="botao botao-cheio">Salvar</button>
    <a class="botao botao-contorno" href="<?= e(url('painel/usuarios')) ?>">Voltar</a>
  </div>
</form>
