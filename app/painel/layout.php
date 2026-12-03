<?php
$u = usuario_atual();
$caminhoAtual = trim(substr(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', strlen(base_path())), '/');
$ativo = fn(string $prefixo) => ($caminhoAtual === $prefixo || str_starts_with($caminhoAtual, $prefixo . '/')) ? ' aria-current="page"' : '';
$contaRevisao = $u && pode('noticias.revisar') ? (int)qv("SELECT COUNT(*) FROM noticias WHERE status = 'revisao'") : 0;
$contaLoja = $u && pode('loja.verificar') ? loja_pendentes() : 0;
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($titulo ?? 'Painel') ?> · Painel Joape</title>
<link rel="icon" href="<?= e(upl('cropped-J-verde-32x32.gif')) ?>">
<link rel="stylesheet" href="<?= asset('css/painel.css') ?>">
</head>
<body class="painel" data-base="<?= e(base_path()) ?>" data-csrf="<?= e(csrf_token()) ?>"
      data-parte-bytes="<?= tamanho_parte_bytes() ?>" data-video-max="<?= (int)config('upload.video_max_mb', 200) ?>" data-imagem-max="<?= (int)config('upload.imagem_max_mb', 15) ?>">
<?php if ($u): ?>
<aside class="lateral" id="lateral">
  <a class="lateral-logo" href="<?= e(url('painel')) ?>"><img src="<?= e(upl('Joape-negativo-2.png')) ?>" alt="Joape" width="130"><span>Painel</span></a>
  <nav aria-label="Painel">
    <a href="<?= e(url('painel')) ?>"<?= $caminhoAtual === 'painel' ? ' aria-current="page"' : '' ?>>🏠 Início</a>
    <a href="<?= e(url('painel/noticias')) ?>"<?= $ativo('painel/noticias') ?>>📰 Notícias<?php if ($contaRevisao): ?> <span class="contador" title="Aguardando revisão"><?= $contaRevisao ?></span><?php endif; ?></a>
    <?php if (pode('noticias.criar')): ?><a href="<?= e(url('painel/noticias/nova')) ?>" class="lateral-novo">＋ Nova notícia</a><?php endif; ?>
    <a href="<?= e(url('painel/midia')) ?>"<?= $ativo('painel/midia') ?>>🖼️ Imagens e vídeos</a>
    <?php if (pode('categorias.gerenciar')): ?><a href="<?= e(url('painel/categorias')) ?>"<?= $ativo('painel/categorias') ?>>🏷️ Categorias</a><?php endif; ?>
    <?php if (pode('loja.verificar')): ?><a href="<?= e(url('painel/loja')) ?>"<?= $ativo('painel/loja') ?>>🛒 Loja virtual<?php if ($contaLoja): ?> <span class="contador" title="Mudanças da loja para aprovar"><?= $contaLoja ?></span><?php endif; ?></a><?php endif; ?>
    <?php if (pode('usuarios.gerenciar') || pode('perfis.gerenciar') || pode('sistema.importar') || pode('sistema.atividades')): ?>
      <span class="lateral-grupo">Administração</span>
      <?php if (pode('usuarios.gerenciar')): ?><a href="<?= e(url('painel/usuarios')) ?>"<?= $ativo('painel/usuarios') ?>>👥 Usuários</a><?php endif; ?>
      <?php if (pode('perfis.gerenciar')): ?><a href="<?= e(url('painel/perfis')) ?>"<?= $ativo('painel/perfis') ?>>🔐 Perfis e permissões</a><?php endif; ?>
      <?php if (pode('sistema.importar')): ?><a href="<?= e(url('painel/importar')) ?>"<?= $ativo('painel/importar') ?>>⬇️ Importar site antigo</a><?php endif; ?>
      <?php if (pode('sistema.atividades')): ?><a href="<?= e(url('painel/atividades')) ?>"<?= $ativo('painel/atividades') ?>>📋 Atividades</a><?php endif; ?>
    <?php endif; ?>
  </nav>
  <div class="lateral-rodape">
    <a href="<?= e(url()) ?>" target="_blank" rel="noopener">↗ Ver o site</a>
  </div>
</aside>
<?php endif; ?>
<div class="area">
  <?php if ($u): ?>
  <header class="barra">
    <button class="barra-menu" aria-controls="lateral" aria-expanded="false" aria-label="Menu">☰</button>
    <h1><?= e($titulo ?? '') ?></h1>
    <div class="barra-usuario">
      <a href="<?= e(url('painel/minha-conta')) ?>"><?= e($u['nome']) ?> <small><?= e($u['perfil_nome']) ?></small></a>
      <form method="post" action="<?= e(url('painel/sair')) ?>"><?= csrf_campo() ?><button class="link">Sair</button></form>
    </div>
  </header>
  <?php endif; ?>
  <main class="conteudo">
    <?php foreach (flashes() as $f): ?><div class="alerta alerta-<?= e($f['tipo']) ?>" role="status"><?= e($f['msg']) ?></div><?php endforeach; ?>
    <?php view($conteudoView, get_defined_vars()); ?>
  </main>
</div>
<?php if (!empty($editor)): ?>
<?php view('painel/_seletor_midia'); ?>
<?php endif; ?>
<script src="<?= asset('js/painel.js') ?>"></script>
</body>
</html>
