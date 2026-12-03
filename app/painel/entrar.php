<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Entrar · Painel Joape</title>
<link rel="stylesheet" href="<?= asset('css/painel.css') ?>">
</head>
<body class="painel tela-acesso">
<main class="acesso">
  <img src="<?= e(upl('joape-novo-site-retina.png')) ?>" alt="Joape – Clima e Saúde no Ar" width="220">
  <h1>Painel de notícias</h1>
  <?php if (!empty($erro)): ?><div class="alerta alerta-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
  <?php foreach (flashes() as $f): ?><div class="alerta alerta-<?= e($f['tipo']) ?>"><?= e($f['msg']) ?></div><?php endforeach; ?>
  <form method="post" action="<?= e(url('painel/entrar')) ?>">
    <?= csrf_campo() ?>
    <label>E-mail <input type="email" name="email" required autocomplete="username" autofocus value="<?= e(entrada('email')) ?>"></label>
    <label>Senha <input type="password" name="senha" required autocomplete="current-password"></label>
    <button class="botao botao-cheio">Entrar</button>
  </form>
  <p class="dica">Esqueceu a senha? Peça a um administrador para redefini-la em Usuários.</p>
  <p><a href="<?= e(url()) ?>">← Voltar ao site</a></p>
</main>
</body>
</html>
