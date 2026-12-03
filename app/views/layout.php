<?php
/** @var string $titulo @var string $conteudoView */
$E = empresa();
$descricao = $descricao ?? 'Joape – Clima e Saúde no Ar. Climatizadores evaporativos, ventiladores e exaustores industriais. Fabricante 100% nacional desde ' . $E['fundacao'] . '.';
$imagemOg = $imagemOg ?? $E['logo'];
$menuAtivo = $menuAtivo ?? '';
$menu = [
    '' => 'Início', 'quem-somos' => 'Quem Somos', 'beneficios' => 'Benefícios', 'produtos' => 'Produtos',
    'calculadora' => 'Calculadora', 'cases' => 'Cases', 'noticias' => 'Notícias', 'contato' => 'Contato',
];
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo ? $titulo . ' | Joape – Clima e Saúde no Ar' : 'Joape – Clima e Saúde no Ar') ?></title>
<meta name="description" content="<?= e(texto_curto($descricao, 160)) ?>">
<link rel="canonical" href="<?= e(url_absoluta(trim(substr(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', strlen(base_path())), '/'))) ?>">
<meta property="og:type" content="<?= isset($ogArtigo) ? 'article' : 'website' ?>">
<meta property="og:site_name" content="Joape">
<meta property="og:title" content="<?= e($titulo ?: 'Joape – Clima e Saúde no Ar') ?>">
<meta property="og:description" content="<?= e(texto_curto($descricao, 200)) ?>">
<meta property="og:image" content="<?= e(preg_match('~^https?://~', $imagemOg) ? $imagemOg : url_absoluta($imagemOg)) ?>">
<meta name="theme-color" content="#399989">
<link rel="icon" href="<?= e(upl('cropped-J-verde-32x32.gif')) ?>" sizes="32x32">
<link rel="apple-touch-icon" href="<?= e(upl('cropped-J-verde-180x180.gif')) ?>">
<link rel="stylesheet" href="<?= asset('css/site.css') ?>">
<?php foreach (($cssExtra ?? []) as $c): ?><link rel="stylesheet" href="<?= asset($c) ?>"><?php endforeach; ?>
</head>
<body>
<a class="pular" href="#conteudo">Pular para o conteúdo</a>

<div class="barra-topo">
  <div class="container">
    <span>📞 <a href="tel:+555132052555"><?= e($E['telefone']) ?></a> / <a href="tel:+555130852222"><?= e($E['telefone2']) ?></a></span>
    <span class="oculta-celular">✉ <a href="mailto:<?= e($E['email']) ?>"><?= e($E['email']) ?></a></span>
    <a class="topo-zap" href="<?= e(link_whatsapp()) ?>" target="_blank" rel="noopener">WhatsApp <?= e($E['whatsapp_fmt']) ?></a>
  </div>
</div>

<header class="cabecalho">
  <div class="container cabecalho-in">
    <a class="logo" href="<?= e(url()) ?>"><img src="<?= e($E['logo']) ?>" alt="Joape – Clima e Saúde no Ar" width="240" height="64"></a>
    <button class="menu-botao" aria-expanded="false" aria-controls="menu-principal" aria-label="Abrir menu"><span></span><span></span><span></span></button>
    <nav id="menu-principal" class="menu" aria-label="Principal">
      <?php foreach ($menu as $rota => $rotulo): ?>
        <a href="<?= e(url($rota)) ?>"<?= $menuAtivo === $rota ? ' aria-current="page"' : '' ?>><?= e($rotulo) ?></a>
      <?php endforeach; ?>
      <a class="menu-loja" href="<?= e($E['loja']) ?>" target="_blank" rel="noopener">🛒 Loja Virtual</a>
    </nav>
  </div>
</header>

<main id="conteudo">
<?php view($conteudoView, get_defined_vars()); ?>
</main>

<footer class="rodape">
  <div class="container rodape-grade">
    <div>
      <img src="<?= e($E['logo_negativo']) ?>" alt="Joape" width="180" height="48" loading="lazy" class="rodape-logo">
      <p>Fabricante 100% nacional de climatizadores evaporativos, ventiladores e exaustores desde <?= (int)$E['fundacao'] ?>.</p>
      <p class="rodape-redes">
        <?php foreach ($E['redes'] as $rede => $link): ?><a href="<?= e($link) ?>" target="_blank" rel="noopener"><?= e($rede) ?></a><?php endforeach; ?>
      </p>
    </div>
    <?php foreach ($E['enderecos'] as $end): ?>
    <div>
      <h3><?= e($end['titulo']) ?></h3>
      <address><?= implode('<br>', array_map('e', $end['linhas'])) ?></address>
      <a href="<?= e($end['mapa']) ?>" target="_blank" rel="noopener">Ver no mapa →</a>
    </div>
    <?php endforeach; ?>
    <div>
      <h3>Atendimento</h3>
      <p><a href="tel:+555132052555"><?= e($E['telefone']) ?></a> · <a href="tel:+555130852222"><?= e($E['telefone2']) ?></a><br>
      WhatsApp <a href="<?= e(link_whatsapp()) ?>" target="_blank" rel="noopener"><?= e($E['whatsapp_fmt']) ?></a><br>
      <a href="mailto:<?= e($E['email']) ?>"><?= e($E['email']) ?></a></p>
      <img src="<?= e($E['selo']) ?>" alt="Selo de empresa associada" width="90" loading="lazy" class="rodape-selo">
    </div>
  </div>
  <div class="rodape-final">
    <div class="container">
      © <?= date('Y') ?> <?= e($E['razao']) ?> · CNPJ <?= e($E['cnpj']) ?> ·
      <a href="<?= e(url('politica-de-privacidade')) ?>">Política de Privacidade</a>
    </div>
  </div>
</footer>

<a class="zap-flutuante" href="<?= e(link_whatsapp()) ?>" target="_blank" rel="noopener" aria-label="Falar no WhatsApp">
  <svg viewBox="0 0 32 32" width="30" height="30" aria-hidden="true"><path fill="#fff" d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3zm0 23.7c-2 0-4-.6-5.7-1.6l-.4-.2-3.9 1 1-3.8-.3-.4A10.7 10.7 0 1 1 16 26.7zm5.9-8c-.3-.2-1.9-1-2.2-1.1-.3-.1-.5-.2-.7.2l-1 1.2c-.2.2-.4.2-.7.1-.3-.2-1.4-.5-2.6-1.6-1-.9-1.6-1.9-1.8-2.2-.2-.3 0-.5.1-.7l.5-.6.3-.5c.1-.2 0-.4 0-.6l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.6.1-.9.4-.3.3-1.2 1.1-1.2 2.8s1.2 3.2 1.4 3.5c.2.2 2.4 3.6 5.7 5 .8.4 1.4.6 1.9.7.8.3 1.5.2 2.1.1.6-.1 1.9-.8 2.2-1.5.3-.7.3-1.4.2-1.5-.1-.2-.3-.2-.6-.4z"/></svg>
</a>

<script src="<?= asset('js/site.js') ?>" defer></script>
<?php foreach (($jsExtra ?? []) as $j): ?><script src="<?= asset($j) ?>" defer></script><?php endforeach; ?>
</body>
</html>
