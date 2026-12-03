<form method="get" class="filtros-painel">
  <select name="usuario" onchange="this.form.submit()"><option value="">Todos os usuários</option>
    <?php foreach ($usuarios as $us): ?><option value="<?= (int)$us['id'] ?>"<?= $usuarioSel === (int)$us['id'] ? ' selected' : '' ?>><?= e($us['nome']) ?></option><?php endforeach; ?></select>
</form>
<div class="tabela-rolagem">
<table class="tabela">
  <thead><tr><th>Quando</th><th>Quem</th><th>O quê</th><th>Detalhes</th><th>IP</th></tr></thead>
  <tbody><?php foreach ($lista as $a): ?>
    <tr class="<?= $a['acao'] === 'login.falha' ? 'linha-alerta' : '' ?>"><td><small><?= e(data_br($a['criado_em'], true)) ?></small></td><td><?= e($a['nome'] ?? '—') ?></td><td><code><?= e($a['acao']) ?></code></td><td><?= e($a['detalhes']) ?></td><td><small><?= e($a['ip']) ?></small></td></tr>
  <?php endforeach; ?></tbody>
</table>
</div>
<p class="mini-info">Mostra as últimas 300 ações. “login.falha” em sequência pode indicar tentativa de invasão — o sistema bloqueia após <?= (int)config('login_tentativas_max', 5) ?> erros.</p>
