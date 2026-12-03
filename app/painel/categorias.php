<div class="duas">
  <section class="bloco">
    <h2>Categorias</h2>
    <table class="tabela">
      <thead><tr><th>Nome</th><th>Endereço</th><th>Notícias</th><th>Ordem</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($cats as $c): ?>
        <tr>
          <td><strong><?= e($c['nome']) ?></strong><br><small><?= e($c['descricao']) ?></small></td>
          <td><code>?categoria=<?= e($c['slug']) ?></code></td>
          <td><?= (int)$c['total'] ?></td>
          <td><?= (int)$c['ordem'] ?></td>
          <td class="acoes-linha">
            <button type="button" class="botao botao-texto" data-editar-cat='<?= e(json_encode($c, JSON_UNESCAPED_UNICODE)) ?>'>Editar</button>
            <?php if ($c['slug'] !== 'cases'): ?>
            <form method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
              <button class="botao botao-texto perigo" data-confirmar="Excluir a categoria “<?= e($c['nome']) ?>”? As <?= (int)$c['total'] ?> notícias dela ficarão sem categoria.">Excluir</button></form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <section class="bloco">
    <h2 id="cat-form-titulo">Nova categoria</h2>
    <form method="post" id="cat-form">
      <?= csrf_campo() ?>
      <input type="hidden" name="acao" value="salvar"><input type="hidden" name="id" value="">
      <label class="rotulo">Nome <input name="nome" required maxlength="100"></label>
      <label class="rotulo">Endereço <small>(opcional — gerado pelo nome)</small><input name="slug" maxlength="120"></label>
      <label class="rotulo">Descrição <input name="descricao" maxlength="255"></label>
      <label class="rotulo">Ordem <input type="number" name="ordem" value="0"></label>
      <button class="botao botao-cheio">Salvar categoria</button>
      <button type="reset" class="botao botao-texto" id="cat-cancelar">Cancelar edição</button>
    </form>
  </section>
</div>
