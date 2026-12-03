<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Instalação · Site Joape</title>
<link rel="stylesheet" href="<?= asset('css/painel.css') ?>">
</head>
<body class="painel tela-acesso">
<main class="acesso acesso-largo">
  <img src="<?= e(upl('joape-novo-site-retina.png')) ?>" alt="Joape" width="220">
  <h1>Instalação do novo site</h1>
  <p>O banco de dados foi criado. Agora cadastre o primeiro <strong>administrador</strong> — ele poderá criar os demais usuários e perfis.</p>
  <?php if (!empty($erro)): ?><div class="alerta alerta-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
  <form method="post" action="<?= e(url('instalar')) ?>">
    <?= csrf_campo() ?>
    <label>Seu nome <input name="nome" required value="<?= e(entrada('nome')) ?>"></label>
    <label>E-mail <input type="email" name="email" required autocomplete="username" value="<?= e(entrada('email')) ?>"></label>
    <label>Senha <input type="password" name="senha" required autocomplete="new-password" minlength="<?= (int)config('senha_min_caracteres', 10) ?>">
      <small>Mínimo de <?= (int)config('senha_min_caracteres', 10) ?> caracteres, com letras e números.</small></label>
    <label>Repita a senha <input type="password" name="senha2" required autocomplete="new-password"></label>
    <label class="check"><input type="checkbox" name="conteudo_inicial" value="1" checked> Carregar o conteúdo inicial (11 cases e as 12 notícias mais recentes do site atual)</label>
    <button class="botao botao-cheio">Instalar</button>
  </form>
  <p class="dica">Depois, use <strong>Importar site antigo</strong> no painel para trazer as 127 notícias completas, com imagens.</p>
</main>
</body>
</html>
