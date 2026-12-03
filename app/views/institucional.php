<?php
/* Páginas institucionais: Quem Somos, Benefícios, Contato, Política de Privacidade.
 * $pagina define qual bloco é exibido. */
$E = empresa();

if ($pagina === 'quem-somos'):
    cabecalho_pagina('Quem Somos', 'Clima e Saúde no Ar desde ' . $E['fundacao']); ?>
<section class="secao">
  <div class="container texto-longo duas-colunas">
    <div>
      <h2>Trajetória</h2>
      <p>A Joape é referência em climatização evaporativa e a maior fabricante de equipamentos com sistema de evaporação por disco centrífugo do país. São <?= e($E['unidades']) ?> de climatizadores comercializados no Brasil e em <?= e($E['paises']) ?> países, levando conforto e bem-estar a pessoas, empresas e comunidades.</p>
      <p>Fundada em <?= (int)$E['fundacao'] ?>, em Porto Alegre (RS), a Joape nasceu dentro de um ambiente industrial real e desafiador. Foi ali, no chão de fábrica, que aprendemos na prática a importância da inovação e da eficiência para transformar o ar em qualidade de vida.</p>
      <p>Em seu crescimento, a empresa estabeleceu sua sede e fábrica em Santo Antônio da Patrulha (RS), ampliando a capacidade produtiva e tecnológica — e mantém em Porto Alegre sua sede administrativa, sem perder a essência gaúcha que inspira cada novo projeto.</p>
      <p>Mais do que fabricar equipamentos, a Joape cria soluções inteligentes de climatização, ventilação e renovação do ar, pensadas para ambientes onde conforto, eficiência e segurança são indispensáveis.</p>
      <blockquote class="destaque-frase">Nosso propósito cabe em uma frase: <strong>CLIMA E SAÚDE NO AR.</strong></blockquote>
    </div>
    <aside class="caixa-lateral">
      <h3>Joape em números</h3>
      <ul class="lista-numeros">
        <li><strong><?= (int)date('Y') - $E['fundacao'] ?> anos</strong> de história</li>
        <li><strong><?= e($E['unidades']) ?></strong> de climatizadores vendidos</li>
        <li><strong><?= e($E['paises']) ?></strong> países</li>
        <li><strong>100%</strong> nacional</li>
        <li>Patentes no Brasil, EUA e México</li>
      </ul>
      <?php foreach ($E['enderecos'] as $end): ?>
        <h4><?= e($end['titulo']) ?></h4>
        <address><?= implode('<br>', array_map('e', $end['linhas'])) ?></address>
      <?php endforeach; ?>
    </aside>
  </div>
</section>

<?php elseif ($pagina === 'beneficios'):
    cabecalho_pagina('Benefícios', 'Reduz a temperatura, limpa e hidrata o ar'); ?>
<section class="secao">
  <div class="container grade-3 beneficios">
    <?php foreach (beneficios_principais() as $b): ?>
      <article class="beneficio"><span class="beneficio-icone"><?= icone($b['icone']) ?></span><h2><?= e($b['titulo']) ?></h2><p><?= e($b['texto']) ?></p></article>
    <?php endforeach; ?>
  </div>
</section>
<section class="secao secao-clara">
  <div class="container duas-colunas texto-longo">
    <div>
      <h2>O único 4 em 1 do mercado</h2>
      <p>O Climatizador Evaporativo Joape reúne quatro funções em um só produto: <strong>climatização, pulverização, purificação e umidificação</strong> (quando desejado).</p>
      <p>O sistema de disco pulveriza uma névoa de microgotículas de água que evaporam instantaneamente, sem molhar o ambiente ou as pessoas. Por funcionar também como pulverizador, é possível adicionar essências à base de água para marketing olfativo.</p>
      <p>Sempre que a água evapora, a temperatura cai — por isso ele é um climatizador. Em ambientes totalmente fechados, sem troca de ar (como uma câmara fria), o equipamento funciona como umidificador, aumentando a umidade interna.</p>
      <h3>Grandes ambientes</h3>
      <p>Em indústrias e comércios com grandes áreas e pé-direito alto, o Sistema Joape deixa a temperatura agradável sem gerar altos custos de energia. Usado junto com o ar-condicionado, deixa a temperatura mais homogênea, o ar mais hidratado e reduz o consumo de energia do ar-condicionado.</p>
    </div>
    <aside class="caixa-lateral">
      <h3>Outras vantagens</h3>
      <ul class="lista-check"><?php foreach (beneficios_extras() as $b): ?><li><?= e($b) ?></li><?php endforeach; ?></ul>
      <a class="botao" href="<?= e(url('calculadora')) ?>">Calcular meu ambiente</a>
    </aside>
  </div>
</section>
<section class="secao">
  <div class="container">
    <div class="secao-titulo"><h2>Veja funcionando</h2><p>No vídeo, o termômetro registra redução de 12 °C com o residencial BOB.</p></div>
    <div class="grade-2">
      <?php foreach (array_slice(videos_institucionais(), 0, 2) as $v): ?>
        <figure class="midia-video"><div class="video-16x9"><iframe src="https://www.youtube-nocookie.com/embed/<?= e($v['id']) ?>" title="<?= e($v['titulo']) ?>" loading="lazy" allow="encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe></div><figcaption><?= e($v['titulo']) ?></figcaption></figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<section class="secao secao-clara">
  <div class="container">
    <div class="secao-titulo"><h2>Materiais para download</h2><p>Veja onde você pode utilizar os climatizadores Joape.</p></div>
    <div class="grade-materiais">
      <?php foreach (materiais() as $m): ?>
        <a class="material" href="<?= e($m['url']) ?>" target="_blank" rel="noopener"><span>PDF</span><?= e($m['nome']) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php elseif ($pagina === 'contato'):
    cabecalho_pagina('Contato', 'A Joape está sempre pronta para ouvir você.'); ?>
<section class="secao">
  <div class="container grade-3 contato-cartoes">
    <div class="caixa-lateral">
      <h2>Central de Atendimento</h2>
      <p class="contato-grande"><a href="tel:+555132052555"><?= e($E['telefone']) ?></a><br><a href="tel:+555130852222"><?= e($E['telefone2']) ?></a></p>
      <p><a href="mailto:<?= e($E['email']) ?>"><?= e($E['email']) ?></a><br>Dimensionamento: <a href="mailto:<?= e($E['email_comercial']) ?>"><?= e($E['email_comercial']) ?></a></p>
    </div>
    <div class="caixa-lateral">
      <h2>WhatsApp</h2>
      <p class="contato-grande"><?= e($E['whatsapp_fmt']) ?></p>
      <a class="botao" href="<?= e(link_whatsapp()) ?>" target="_blank" rel="noopener">Iniciar conversa</a>
    </div>
    <div class="caixa-lateral">
      <h2>Fale com o CEO</h2>
      <p><?= e($E['ceo']['nome']) ?></p>
      <p class="contato-grande"><?= e($E['ceo']['fone']) ?></p>
    </div>
  </div>
</section>
<section class="secao secao-clara">
  <div class="container grade-2">
    <?php foreach ($E['enderecos'] as $end): ?>
      <div class="caixa-lateral">
        <h2><?= e($end['titulo']) ?></h2>
        <address><?= implode('<br>', array_map('e', $end['linhas'])) ?></address>
        <div class="mapa"><iframe src="<?= e($end['embed']) ?>" title="Mapa – <?= e($end['titulo']) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe></div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<section class="secao">
  <div class="container">
    <div class="secao-titulo"><h2>Encontre um representante</h2><p>Escolha seu estado para ver o telefone de atendimento.</p></div>
    <div class="representantes">
      <label for="rep-uf" class="rotulo">Seu estado</label>
      <select id="rep-uf">
        <option value="">Selecione…</option>
        <?php foreach (representantes() as $regiao => $lista): ?>
          <optgroup label="<?= e($regiao) ?>">
            <?php foreach ($lista as $uf => $fone): ?><option value="<?= e($fone) ?>"><?= e($uf) ?></option><?php endforeach; ?>
          </optgroup>
        <?php endforeach; ?>
      </select>
      <p id="rep-resultado" class="rep-resultado" aria-live="polite"></p>
      <details class="rep-todos"><summary>Ver todos os representantes</summary>
        <div class="grade-3">
          <?php foreach (representantes() as $regiao => $lista): ?>
            <div><h3><?= e($regiao) ?></h3><ul><?php foreach ($lista as $uf => $fone): ?><li><?= e($uf) ?>: <a href="tel:+55<?= e(preg_replace('~\D~', '', $fone)) ?>"><?= e($fone) ?></a></li><?php endforeach; ?></ul></div>
          <?php endforeach; ?>
        </div>
      </details>
    </div>
  </div>
</section>

<?php elseif ($pagina === 'privacidade'):
    cabecalho_pagina('Política de Privacidade'); ?>
<section class="secao">
  <div class="container texto-longo">
    <p>Esta política explica como o site da <?= e($E['razao']) ?> (CNPJ <?= e($E['cnpj']) ?>) trata dados pessoais, conforme a Lei Geral de Proteção de Dados (Lei 13.709/2018).</p>
    <h2>Quais dados coletamos</h2>
    <p>Este site não exige cadastro dos visitantes. Quando você nos chama pelo WhatsApp, telefone ou e-mail, usamos os dados que você nos enviar apenas para responder ao seu contato. A calculadora de climatização funciona no seu navegador e não envia as medidas do seu ambiente para nossos servidores.</p>
    <h2>Conteúdos de terceiros</h2>
    <p>Algumas páginas exibem vídeos do YouTube (em modo de privacidade reforçada), mapas do Google e links para a Loja Joape, que tem sua própria política de privacidade. Esses serviços podem registrar dados de navegação conforme suas próprias regras.</p>
    <h2>Cookies</h2>
    <p>Usamos apenas o cookie técnico necessário para o funcionamento da área administrativa. Não usamos cookies de publicidade.</p>
    <h2>Seus direitos</h2>
    <p>Você pode pedir acesso, correção ou exclusão dos seus dados pelo e-mail <a href="mailto:<?= e($E['email']) ?>"><?= e($E['email']) ?></a>.</p>
    <p><small>Texto-base sugerido — recomenda-se a revisão pelo responsável jurídico da Joape.</small></p>
  </div>
</section>
<?php endif; ?>
