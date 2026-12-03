<section class="secao">
  <div class="container texto-longo" style="text-align:center">
    <h1>Página não encontrada</h1>
    <p>O endereço pode ter mudado com o novo site. Tente a busca de notícias ou volte ao início.</p>
    <form action="<?= e(url('noticias')) ?>" method="get" class="busca-campo" style="max-width:420px;margin:1.5rem auto">
      <input type="search" name="busca" placeholder="Buscar notícias…" aria-label="Buscar notícias"><button class="botao">Buscar</button>
    </form>
    <p><a class="botao" href="<?= e(url()) ?>">Ir para o início</a></p>
  </div>
</section>
