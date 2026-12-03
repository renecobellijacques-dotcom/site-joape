<?php
declare(strict_types=1);

/*
 * PAINEL ADMINISTRATIVO JOAPE
 * Rotas: /painel/... — notícias, mídia, categorias, usuários, perfis, importação, loja virtual.
 */

function painel(string $view, array $vars = []): never
{
    view('painel/layout', $vars + ['conteudoView' => 'painel/' . $view]);
    exit;
}

function painel_despachar(string $caminho): void
{
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    $p = explode('/', $caminho);
    $id = isset($p[2]) && ctype_digit($p[2]) ? (int)$p[2] : null;

    if ($caminho === 'instalar') { painel_instalar(); return; }
    if ($caminho === 'painel/entrar') { painel_entrar(); return; }
    if ($caminho === 'painel/sair') { if (eh_post()) { verificar_csrf(); fazer_logout(); } redirecionar('painel/entrar'); }

    exigir_login();
    if (eh_post()) verificar_csrf();

    match (true) {
        $caminho === 'painel' => painel_inicio(),

        $caminho === 'painel/noticias' => painel_noticias(),
        $caminho === 'painel/noticias/nova' => painel_noticia_form(null),
        $p[1] === 'noticias' && $id && ($p[3] ?? '') === '' => painel_noticia_form($id),
        $p[1] === 'noticias' && $id && ($p[3] ?? '') === 'excluir' => painel_noticia_excluir($id),
        $p[1] === 'noticias' && $id && ($p[3] ?? '') === 'previa' => painel_noticia_previa($id),

        $caminho === 'painel/midia' => painel_midia(),
        $caminho === 'painel/midia/lista' => painel_midia_lista(),
        $caminho === 'painel/midia/enviar' => painel_midia_enviar(),
        $p[1] === 'midia' && $id && ($p[3] ?? '') === 'salvar' => painel_midia_salvar($id),
        $p[1] === 'midia' && $id && ($p[3] ?? '') === 'excluir' => painel_midia_excluir($id),

        $caminho === 'painel/categorias' => painel_categorias(),

        $caminho === 'painel/usuarios' => painel_usuarios(),
        $caminho === 'painel/usuarios/novo' => painel_usuario_form(null),
        $p[1] === 'usuarios' && $id => painel_usuario_form($id),

        $caminho === 'painel/perfis' => painel_perfis(),
        $caminho === 'painel/perfis/novo' => painel_perfil_form(null),
        $p[1] === 'perfis' && $id && ($p[3] ?? '') === 'excluir' => painel_perfil_excluir($id),
        $p[1] === 'perfis' && $id => painel_perfil_form($id),

        $caminho === 'painel/minha-conta' => painel_conta(),
        $caminho === 'painel/atividades' => painel_atividades(),
        $caminho === 'painel/importar' => painel_importar(),
        $caminho === 'painel/importar/lote' => painel_importar_lote(),
        $caminho === 'painel/importar/originais' => painel_copiar_originais(),

        $caminho === 'painel/loja' => painel_loja(),
        $caminho === 'painel/loja/verificar' => painel_loja_verificar(),
        $caminho === 'painel/loja/decidir' => painel_loja_decidir(),
        $caminho === 'painel/loja/adicionar' => painel_loja_adicionar(),
        $caminho === 'painel/loja/cancelar' => painel_loja_cancelar(),

        default => painel('nao-encontrado', ['titulo' => 'Página não encontrada']),
    };
}

/* ================= Instalação e login ================= */

function painel_instalar(): void
{
    if (db_instalado()) redirecionar('painel/entrar');
    $erro = null;
    if (eh_post()) {
        verificar_csrf();
        $nome = entrada('nome'); $email = mb_strtolower(entrada('email')); $senha = $_POST['senha'] ?? '';
        if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $erro = 'Informe nome e um e-mail válido.';
        elseif ($e = validar_senha($senha)) $erro = $e;
        elseif ($senha !== ($_POST['senha2'] ?? '')) $erro = 'As senhas não conferem.';
        if (!$erro) {
            $perfilAdmin = (int)qv("SELECT id FROM perfis WHERE sistema = 1 ORDER BY id LIMIT 1");
            $uid = inserir('usuarios', ['nome' => $nome, 'email' => $email, 'senha_hash' => password_hash($senha, PASSWORD_DEFAULT),
                'perfil_id' => $perfilAdmin, 'ativo' => 1, 'criado_em' => agora()]);
            if (!empty($_POST['conteudo_inicial'])) {
                require RAIZ . '/app/painel/conteudo_inicial.php';
                carregar_conteudo_inicial($uid);
            }
            registrar_atividade('sistema.instalado', $email, $uid);
            fazer_login($email, $senha);
            flash('ok', 'Site instalado! Bem-vindo ao painel da Joape.');
            redirecionar('painel');
        }
    }
    view('painel/instalar', ['erro' => $erro]);
}

function painel_entrar(): void
{
    if (usuario_atual()) redirecionar('painel');
    $erro = null;
    if (eh_post()) {
        verificar_csrf();
        $erro = fazer_login(entrada('email'), (string)($_POST['senha'] ?? ''));
        if (!$erro) {
            $volta = $_SESSION['voltar_para'] ?? '';
            unset($_SESSION['voltar_para']);
            $volta = (is_string($volta) && str_starts_with($volta, base_path() . '/painel')) ? $volta : url('painel');
            header('Location: ' . $volta);
            exit;
        }
    }
    view('painel/entrar', ['erro' => $erro]);
}

/* ================= Início ================= */

function painel_inicio(): never
{
    $u = usuario_atual();
    $contagem = [];
    foreach (array_keys(STATUS_NOTICIA) as $s) $contagem[$s] = (int)qv('SELECT COUNT(*) FROM noticias WHERE status = ?', [$s]);
    $revisao = pode('noticias.revisar')
        ? q("SELECT n.id, n.titulo, n.atualizado_em, u.nome AS autor FROM noticias n LEFT JOIN usuarios u ON u.id = n.autor_id WHERE n.status = 'revisao' ORDER BY n.atualizado_em")->fetchAll()
        : [];
    $meus = q("SELECT id, titulo, status, nota_revisao, atualizado_em FROM noticias WHERE autor_id = ? ORDER BY atualizado_em DESC LIMIT 6", [$u['id']])->fetchAll();
    $agendadas = q("SELECT id, titulo, publicar_em FROM noticias WHERE status = 'agendada' ORDER BY publicar_em LIMIT 5")->fetchAll();
    painel('inicio', ['titulo' => 'Início', 'contagem' => $contagem, 'revisao' => $revisao, 'meus' => $meus, 'agendadas' => $agendadas,
        'totalMidia' => (int)qv('SELECT COUNT(*) FROM midias'),
        'lojaPendentes' => pode('loja.verificar') ? loja_pendentes() : null,
        'lojaUltima' => pode('loja.verificar') ? q1("SELECT * FROM loja_verificacoes WHERE status = 'concluida' ORDER BY id DESC LIMIT 1") : null]);
}

/* ================= Notícias ================= */

function painel_noticias(): never
{
    $u = exigir_login();
    $status = entrada('status'); $cat = (int)entrada('categoria'); $busca = entrada('busca'); $autor = entrada('autor');
    $where = ['1=1']; $par = [];
    if (isset(STATUS_NOTICIA[$status])) { $where[] = 'n.status = ?'; $par[] = $status; }
    if ($cat) { $where[] = 'n.categoria_id = ?'; $par[] = $cat; }
    if ($busca !== '') { $where[] = 'n.titulo LIKE ?'; $par[] = "%$busca%"; }
    if ($autor === 'eu' || !pode('noticias.editar_todas') && !pode('noticias.revisar')) { $where[] = 'n.autor_id = ?'; $par[] = $u['id']; }
    $w = implode(' AND ', $where);
    $total = (int)qv("SELECT COUNT(*) FROM noticias n WHERE $w", $par);
    $pp = 25; $pag = pagina_atual();
    $itens = q("SELECT n.id, n.titulo, n.slug, n.status, n.publicar_em, n.atualizado_em, n.destaque, n.capa_id, n.nota_revisao, c.nome AS categoria, u.nome AS autor
                FROM noticias n LEFT JOIN categorias c ON c.id = n.categoria_id LEFT JOIN usuarios u ON u.id = n.autor_id
                WHERE $w ORDER BY CASE WHEN n.status = 'revisao' THEN 0 ELSE 1 END, COALESCE(n.publicar_em, n.atualizado_em) DESC
                LIMIT $pp OFFSET " . (($pag - 1) * $pp), $par)->fetchAll();
    painel('noticias', ['titulo' => 'Notícias', 'itens' => $itens, 'total' => $total, 'paginas' => (int)ceil($total / $pp), 'pagina' => $pag,
        'filtro' => compact('status', 'cat', 'busca', 'autor')]);
}

function painel_noticia_form(?int $id): never
{
    $u = $id ? exigir_login() : exigir('noticias.criar');
    $n = $id ? q1('SELECT * FROM noticias WHERE id = ?', [$id]) : null;
    if ($id && !$n) painel('nao-encontrado', ['titulo' => 'Notícia não encontrada']);
    $podeRevisar = $n && $n['status'] === 'revisao' && pode('noticias.revisar');
    if ($n && !pode_editar_noticia($n) && !$podeRevisar) {
        flash('erro', $n['status'] === 'revisao' ? 'Esta notícia está aguardando revisão e não pode ser alterada agora.' : 'Você não tem permissão para editar esta notícia.');
        redirecionar('painel/noticias');
    }

    $erros = [];
    if (eh_post()) {
        $acao = entrada('acao', 'salvar');
        $dados = [
            'titulo' => mb_substr(entrada('titulo'), 0, 255),
            'resumo' => mb_substr(entrada('resumo'), 0, 400),
            'conteudo' => sanitizar_html((string)($_POST['conteudo'] ?? '')),
            'categoria_id' => (int)entrada('categoria_id') ?: null,
            'capa_id' => (int)entrada('capa_id') ?: null,
            'seo_titulo' => mb_substr(entrada('seo_titulo'), 0, 255) ?: null,
            'seo_descricao' => mb_substr(entrada('seo_descricao'), 0, 300) ?: null,
            'produtos' => implode(',', array_filter(array_map(fn($s) => preg_replace('~[^\w-]~', '', (string)$s), (array)($_POST['produtos'] ?? [])))) ?: null,
            'atualizado_em' => agora(),
        ];
        $slugDigitado = entrada('slug');
        $dataDigitada = entrada('publicar_em');
        $dataPub = $dataDigitada ? date('Y-m-d H:i:s', strtotime($dataDigitada)) : null;

        if ($dados['titulo'] === '') $erros[] = 'Informe o título.';
        if ($n && entrada('versao') !== $n['atualizado_em']) $erros[] = 'Esta notícia foi alterada por outra pessoa enquanto você editava. Copie seu texto, recarregue a página e aplique de novo.';

        // Transições de status conforme a permissão
        $statusAtual = $n['status'] ?? 'rascunho';
        $novoStatus = $statusAtual;
        switch ($acao) {
            case 'salvar': if (!$n) $novoStatus = 'rascunho'; break;
            case 'revisao': $novoStatus = 'revisao'; break;
            case 'publicar':
            case 'aprovar':
                if (!pode('noticias.publicar') && !($acao === 'aprovar' && $podeRevisar)) { $erros[] = 'Você não tem permissão para publicar.'; break; }
                $novoStatus = ($dataPub && $dataPub > agora()) ? 'agendada' : 'publicada';
                break;
            case 'despublicar': if (!pode('noticias.publicar')) $erros[] = 'Sem permissão.'; else $novoStatus = 'rascunho'; break;
            case 'arquivar': if (!pode('noticias.publicar')) $erros[] = 'Sem permissão.'; else $novoStatus = 'arquivada'; break;
            case 'devolver':
                if (!$podeRevisar) { $erros[] = 'Sem permissão.'; break; }
                if (entrada('nota_revisao') === '') { $erros[] = 'Escreva para o autor o que precisa ser ajustado.'; break; }
                $novoStatus = 'rascunho';
                break;
        }
        // Alegações de saúde exigem confirmação de quem publica
        if (in_array($novoStatus, ['publicada', 'agendada'], true) && $statusAtual !== $novoStatus) {
            $termos = termos_sensiveis_em($dados['titulo'] . ' ' . $dados['resumo'] . ' ' . $dados['conteudo']);
            if ($termos && empty($_POST['confirmo_saude'])) {
                $erros[] = 'O texto menciona temas de saúde (' . implode(', ', $termos) . '). Revise se não há promessas de proteção contra doenças ou vírus e marque a confirmação antes de publicar.';
            }
        }

        if (!$erros) {
            $dados['status'] = $novoStatus;
            if (in_array($novoStatus, ['publicada', 'agendada'], true)) {
                $dados['publicar_em'] = $dataPub ?: ($n['publicar_em'] ?? null) ?: agora();
                if ($novoStatus === 'publicada' && $statusAtual !== 'publicada' && !$dataPub && empty($n['publicar_em'])) $dados['publicar_em'] = agora();
                $dados['revisor_id'] = $acao === 'aprovar' ? $u['id'] : ($n['revisor_id'] ?? null);
            } elseif ($dataPub) {
                $dados['publicar_em'] = $dataPub;
            }
            if (pode('noticias.publicar')) $dados['destaque'] = empty($_POST['destaque']) ? 0 : 1;
            if ($acao === 'devolver') { $dados['nota_revisao'] = mb_substr(entrada('nota_revisao'), 0, 2000); $dados['revisor_id'] = $u['id']; }
            elseif (in_array($acao, ['revisao', 'aprovar', 'publicar'], true)) $dados['nota_revisao'] = null;

            if ($n) {
                $dados['slug'] = slug_unico($slugDigitado ?: $n['slug'], (int)$n['id']);
                atualizar('noticias', (int)$n['id'], $dados);
                $nid = (int)$n['id'];
            } else {
                $dados['slug'] = slug_unico($slugDigitado ?: $dados['titulo']);
                $dados['autor_id'] = $u['id'];
                $dados['criado_em'] = agora();
                $nid = inserir('noticias', $dados);
            }
            // Galeria (ordem dos ids enviados)
            q('DELETE FROM noticia_galeria WHERE noticia_id = ?', [$nid]);
            foreach (array_values(array_filter(array_map('intval', explode(',', entrada('galeria'))))) as $ordem => $mid) {
                if (midia_por_id($mid)) inserir('noticia_galeria', ['noticia_id' => $nid, 'midia_id' => $mid, 'ordem' => $ordem]);
            }
            $msgs = ['salvar' => 'Alterações salvas.', 'revisao' => 'Enviada para revisão. Um editor será avisado no painel.',
                'publicar' => $novoStatus === 'agendada' ? 'Notícia agendada para ' . data_br($dados['publicar_em'], true) . '.' : 'Notícia publicada!',
                'aprovar' => 'Notícia aprovada e ' . ($novoStatus === 'agendada' ? 'agendada.' : 'publicada.'),
                'despublicar' => 'Notícia retirada do site (voltou a rascunho).', 'arquivar' => 'Notícia arquivada.',
                'devolver' => 'Notícia devolvida ao autor com suas observações.'];
            registrar_atividade('noticia.' . $acao, '#' . $nid . ' ' . $dados['titulo']);
            flash('ok', $msgs[$acao] ?? 'Salvo.');
            $depois = q1('SELECT * FROM noticias WHERE id = ?', [$nid]);
            redirecionar(pode_editar_noticia($depois) || pode('noticias.revisar') ? 'painel/noticias/' . $nid : 'painel/noticias');
        }
        // Em caso de erro, reapresenta o formulário com o que foi digitado
        $n = array_merge($n ?? ['id' => null, 'status' => 'rascunho', 'autor_id' => $u['id'], 'slug' => '', 'destaque' => 0, 'nota_revisao' => null, 'atualizado_em' => ''],
            $dados, ['slug' => $slugDigitado, 'publicar_em' => $dataPub, 'galeria_ids' => entrada('galeria'),
                     'atualizado_em' => $n['atualizado_em'] ?? '']);
    }

    $galeria = $n && !empty($n['id']) && !isset($n['galeria_ids'])
        ? array_column(q('SELECT midia_id FROM noticia_galeria WHERE noticia_id = ? ORDER BY ordem', [$n['id']])->fetchAll(), 'midia_id')
        : array_filter(explode(',', (string)($n['galeria_ids'] ?? '')));
    $galeriaMidias = array_values(array_filter(array_map(fn($i) => midia_por_id((int)$i), $galeria)));
    $autor = $n && !empty($n['autor_id']) ? q1('SELECT nome FROM usuarios WHERE id = ?', [$n['autor_id']]) : null;

    painel('noticia-form', ['titulo' => $n && !empty($n['id']) ? 'Editar notícia' : 'Nova notícia', 'n' => $n, 'erros' => $erros,
        'galeriaMidias' => $galeriaMidias, 'podeRevisar' => $podeRevisar, 'autorNome' => $autor['nome'] ?? null, 'editor' => true]);
}

function painel_noticia_excluir(int $id): never
{
    exigir('noticias.excluir');
    if (!eh_post()) redirecionar('painel/noticias');
    $n = q1('SELECT titulo FROM noticias WHERE id = ?', [$id]);
    if ($n) {
        q('DELETE FROM noticia_galeria WHERE noticia_id = ?', [$id]);
        q('DELETE FROM noticias WHERE id = ?', [$id]);
        registrar_atividade('noticia.excluir', '#' . $id . ' ' . $n['titulo']);
        flash('ok', 'Notícia excluída.');
    }
    redirecionar('painel/noticias');
}

function painel_noticia_previa(int $id): never
{
    exigir_login();
    $n = q1('SELECT n.*, c.nome AS categoria_nome, c.slug AS categoria_slug, u.nome AS autor_nome FROM noticias n
             LEFT JOIN categorias c ON c.id = n.categoria_id LEFT JOIN usuarios u ON u.id = n.autor_id WHERE n.id = ?', [$id]);
    if (!$n || (!pode_editar_noticia($n) && !pode('noticias.revisar') && !pode('noticias.publicar'))) painel('nao-encontrado', ['titulo' => 'Notícia não encontrada']);
    require_once RAIZ . '/app/views/_partes.php';
    view('views/layout', ['titulo' => 'Prévia: ' . $n['titulo'], 'conteudoView' => 'views/noticia', 'n' => $n, 'previa' => true]);
    exit;
}

/* ================= Mídia ================= */

function painel_midia(): never
{
    exigir_login();
    painel('midia', ['titulo' => 'Biblioteca de mídia', 'editor' => true]);
}

function painel_midia_lista(): never
{
    exigir_login();
    $tipo = entrada('tipo'); $busca = entrada('busca');
    $where = ['1=1']; $par = [];
    if (in_array($tipo, ['imagem', 'video'], true)) { $where[] = 'tipo = ?'; $par[] = $tipo; }
    if ($busca !== '') { $where[] = '(nome_original LIKE ? OR alt LIKE ? OR legenda LIKE ?)'; array_push($par, "%$busca%", "%$busca%", "%$busca%"); }
    $w = implode(' AND ', $where);
    $pp = 48; $pag = pagina_atual();
    $total = (int)qv("SELECT COUNT(*) FROM midias WHERE $w", $par);
    $itens = q("SELECT * FROM midias WHERE $w ORDER BY id DESC LIMIT $pp OFFSET " . (($pag - 1) * $pp), $par)->fetchAll();
    json_resposta(['total' => $total, 'paginas' => (int)ceil($total / $pp), 'itens' => array_map('midia_json', $itens)]);
}

function midia_json(array $m): array
{
    return [
        'id' => (int)$m['id'], 'tipo' => $m['tipo'], 'nome' => $m['nome_original'], 'alt' => $m['alt'] ?? '', 'legenda' => $m['legenda'] ?? '',
        'miniatura' => $m['tipo'] === 'video' ? ($m['capa'] ? url('uploads/' . $m['capa']) : '') : midia_url($m, 400),
        'url' => midia_url($m, 1600), 'tamanho' => tamanho_legivel($m['tamanho'] ? (int)$m['tamanho'] : null),
        'dimensoes' => $m['largura'] ? $m['largura'] . '×' . $m['altura'] : '', 'externa' => (bool)$m['url_externa'],
        'duracao' => $m['duracao'] ? gmdate($m['duracao'] >= 3600 ? 'H:i:s' : 'i:s', (int)$m['duracao']) : '',
        'data' => data_br($m['criado_em']),
    ];
}

function painel_midia_enviar(): never
{
    $u = exigir('midia.enviar');
    if (!eh_post()) json_resposta(['erro' => 'Método inválido'], 405);
    try {
        if (isset($_POST['upload_id'])) {
            $m = receber_parte_upload($_FILES['parte'] ?? [], entrada('upload_id'), (int)entrada('indice'), (int)entrada('total'), entrada('nome'), (int)$u['id']);
            if (!$m) json_resposta(['parcial' => true]);
        } else {
            $f = $_FILES['arquivo'] ?? null;
            if (!$f || $f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException(erro_upload($f['error'] ?? UPLOAD_ERR_NO_FILE));
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            if (isset(TIPOS_IMAGEM[$mime])) {
                $m = processar_imagem($f['tmp_name'], $f['name'], (int)$u['id'], entrada('alt'));
            } elseif (isset(TIPOS_VIDEO[$mime])) {
                $tmp = RAIZ . '/armazenamento/tmp/' . nome_aleatorio();
                move_uploaded_file($f['tmp_name'], $tmp);
                try { $m = processar_video($tmp, $f['name'], (int)$u['id']); } finally { if (is_file($tmp)) @unlink($tmp); }
            } else {
                throw new RuntimeException('Formato não aceito. Envie imagens (JPG, PNG, WebP, GIF) ou vídeos (MP4, WebM, MOV).');
            }
        }
        registrar_atividade('midia.enviar', '#' . $m['id'] . ' ' . $m['nome_original']);
        json_resposta(['ok' => true, 'midia' => midia_json($m)]);
    } catch (RuntimeException $e) {
        json_resposta(['erro' => $e->getMessage()], 422);
    }
}

function painel_midia_salvar(int $id): never
{
    exigir('midia.enviar');
    if (!eh_post() || !midia_por_id($id)) json_resposta(['erro' => 'Mídia não encontrada'], 404);
    atualizar('midias', $id, ['alt' => mb_substr(entrada('alt'), 0, 255), 'legenda' => mb_substr(entrada('legenda'), 0, 255)]);
    json_resposta(['ok' => true]);
}

function painel_midia_excluir(int $id): never
{
    exigir('midia.excluir');
    if (!eh_post()) json_resposta(['erro' => 'Método inválido'], 405);
    $m = midia_por_id($id);
    if (!$m) json_resposta(['erro' => 'Mídia não encontrada'], 404);
    $uso = midia_em_uso($id);
    if ($uso && empty($_POST['confirmar'])) json_resposta(['emUso' => $uso]);
    excluir_midia($id);
    registrar_atividade('midia.excluir', '#' . $id . ' ' . $m['nome_original']);
    json_resposta(['ok' => true]);
}

/* ================= Categorias ================= */

function painel_categorias(): never
{
    exigir('categorias.gerenciar');
    if (eh_post()) {
        $acao = entrada('acao');
        $id = (int)entrada('id');
        if ($acao === 'salvar') {
            $nome = mb_substr(entrada('nome'), 0, 100);
            if ($nome === '') { flash('erro', 'Informe o nome da categoria.'); redirecionar('painel/categorias'); }
            $slug = slugify(entrada('slug') ?: $nome);
            $existe = q1('SELECT id FROM categorias WHERE slug = ? AND id <> ?', [$slug, $id]);
            if ($existe) { flash('erro', 'Já existe uma categoria com esse endereço.'); redirecionar('painel/categorias'); }
            $d = ['nome' => $nome, 'slug' => $slug, 'descricao' => mb_substr(entrada('descricao'), 0, 255), 'ordem' => (int)entrada('ordem')];
            $id ? atualizar('categorias', $id, $d) : inserir('categorias', $d);
            registrar_atividade('categoria.salvar', $nome);
            flash('ok', 'Categoria salva.');
        } elseif ($acao === 'excluir' && $id) {
            $cat = q1('SELECT * FROM categorias WHERE id = ?', [$id]);
            if ($cat && $cat['slug'] === 'cases') flash('erro', 'A categoria Cases alimenta a página Cases do site e não pode ser excluída.');
            elseif ($cat) {
                q('UPDATE noticias SET categoria_id = NULL WHERE categoria_id = ?', [$id]);
                q('DELETE FROM categorias WHERE id = ?', [$id]);
                registrar_atividade('categoria.excluir', $cat['nome']);
                flash('ok', 'Categoria excluída. As notícias dela ficaram sem categoria.');
            }
        }
        redirecionar('painel/categorias');
    }
    painel('categorias', ['titulo' => 'Categorias', 'cats' => categorias()]);
}

/* ================= Usuários ================= */

function total_admins_ativos(): int
{
    $n = 0;
    foreach (q('SELECT u.id, p.permissoes FROM usuarios u JOIN perfis p ON p.id = u.perfil_id WHERE u.ativo = 1')->fetchAll() as $r) {
        if (in_array('usuarios.gerenciar', json_decode($r['permissoes'], true) ?: [], true)) $n++;
    }
    return $n;
}

function painel_usuarios(): never
{
    exigir('usuarios.gerenciar');
    $lista = q('SELECT u.*, p.nome AS perfil, (SELECT COUNT(*) FROM noticias n WHERE n.autor_id = u.id) AS noticias
                FROM usuarios u JOIN perfis p ON p.id = u.perfil_id ORDER BY u.ativo DESC, u.nome')->fetchAll();
    painel('usuarios', ['titulo' => 'Usuários', 'lista' => $lista]);
}

function painel_usuario_form(?int $id): never
{
    $eu = exigir('usuarios.gerenciar');
    $alvo = $id ? q1('SELECT * FROM usuarios WHERE id = ?', [$id]) : null;
    if ($id && !$alvo) painel('nao-encontrado', ['titulo' => 'Usuário não encontrado']);
    $perfis = q('SELECT * FROM perfis ORDER BY sistema DESC, nome')->fetchAll();
    $erros = [];
    if (eh_post()) {
        $nome = mb_substr(entrada('nome'), 0, 120);
        $email = mb_strtolower(entrada('email'));
        $perfil = (int)entrada('perfil_id');
        $ativo = empty($_POST['ativo']) ? 0 : 1;
        $senha = (string)($_POST['senha'] ?? '');
        if ($nome === '') $erros[] = 'Informe o nome.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erros[] = 'E-mail inválido.';
        elseif (q1('SELECT id FROM usuarios WHERE email = ? AND id <> ?', [$email, $id ?? 0])) $erros[] = 'Já existe um usuário com este e-mail.';
        if (!q1('SELECT id FROM perfis WHERE id = ?', [$perfil])) $erros[] = 'Escolha um perfil.';
        if (!$alvo || $senha !== '') {
            if ($e = validar_senha($senha)) $erros[] = $e;
        }
        if ($alvo && (int)$alvo['id'] === (int)$eu['id']) {
            if (!$ativo) $erros[] = 'Você não pode desativar o seu próprio usuário.';
            if ($perfil !== (int)$alvo['perfil_id']) $erros[] = 'Você não pode alterar o seu próprio perfil. Peça a outro administrador.';
        }
        // Não deixa o sistema sem administrador
        if ($alvo && !$erros) {
            $permsNovo = json_decode((string)qv('SELECT permissoes FROM perfis WHERE id = ?', [$perfil]), true) ?: [];
            $eraAdmin = in_array('usuarios.gerenciar', json_decode((string)qv('SELECT permissoes FROM perfis WHERE id = ?', [$alvo['perfil_id']]), true) ?: [], true) && $alvo['ativo'];
            if ($eraAdmin && (!$ativo || !in_array('usuarios.gerenciar', $permsNovo, true)) && total_admins_ativos() <= 1) {
                $erros[] = 'Este é o último usuário capaz de gerenciar usuários. Crie outro administrador antes.';
            }
        }
        if (!$erros) {
            $d = ['nome' => $nome, 'email' => $email, 'perfil_id' => $perfil, 'ativo' => $ativo];
            if ($senha !== '') $d['senha_hash'] = password_hash($senha, PASSWORD_DEFAULT);
            if ($alvo) { atualizar('usuarios', (int)$alvo['id'], $d); $uid = (int)$alvo['id']; }
            else { $d['criado_em'] = agora(); $uid = inserir('usuarios', $d); }
            registrar_atividade($alvo ? 'usuario.editar' : 'usuario.criar', $email);
            flash('ok', $alvo ? 'Usuário atualizado.' : 'Usuário criado. Envie a senha para a pessoa por um canal seguro e peça que ela a troque em “Minha conta”.');
            redirecionar('painel/usuarios');
        }
        $alvo = array_merge($alvo ?? [], ['nome' => $nome, 'email' => $email, 'perfil_id' => $perfil, 'ativo' => $ativo]);
    }
    painel('usuario-form', ['titulo' => $id ? 'Editar usuário' : 'Novo usuário', 'alvo' => $alvo, 'perfis' => $perfis, 'erros' => $erros, 'novo' => !$id]);
}

/* ================= Perfis e permissões ================= */

function painel_perfis(): never
{
    exigir('perfis.gerenciar');
    $perfis = q('SELECT p.*, (SELECT COUNT(*) FROM usuarios u WHERE u.perfil_id = p.id) AS usuarios FROM perfis p ORDER BY p.sistema DESC, p.nome')->fetchAll();
    painel('perfis', ['titulo' => 'Perfis e permissões', 'perfis' => $perfis]);
}

function painel_perfil_form(?int $id): never
{
    exigir('perfis.gerenciar');
    $perfil = $id ? q1('SELECT * FROM perfis WHERE id = ?', [$id]) : null;
    if ($id && !$perfil) painel('nao-encontrado', ['titulo' => 'Perfil não encontrado']);
    $erros = [];
    if (eh_post()) {
        $nome = mb_substr(entrada('nome'), 0, 80);
        $perms = array_values(array_intersect(array_keys(PERMISSOES), (array)($_POST['permissoes'] ?? [])));
        if ($perfil && (int)$perfil['sistema']) $perms = array_keys(PERMISSOES); // Administrador sempre tem tudo
        if ($nome === '') $erros[] = 'Informe o nome do perfil.';
        if ($perfil && in_array('usuarios.gerenciar', json_decode($perfil['permissoes'], true) ?: [], true) && !in_array('usuarios.gerenciar', $perms, true)) {
            if (total_admins_ativos() - (int)qv('SELECT COUNT(*) FROM usuarios WHERE ativo = 1 AND perfil_id = ?', [$perfil['id']]) < 1) {
                $erros[] = 'Remover “gerenciar usuários” deste perfil deixaria o sistema sem administrador.';
            }
        }
        if (!$erros) {
            $d = ['nome' => $nome, 'descricao' => mb_substr(entrada('descricao'), 0, 255), 'permissoes' => json_encode($perms)];
            $perfil ? atualizar('perfis', (int)$perfil['id'], $d) : inserir('perfis', $d + ['sistema' => 0]);
            registrar_atividade('perfil.salvar', $nome . ' (' . implode(', ', $perms) . ')');
            flash('ok', 'Perfil salvo.');
            redirecionar('painel/perfis');
        }
        $perfil = array_merge($perfil ?? ['sistema' => 0], ['nome' => $nome, 'descricao' => entrada('descricao'), 'permissoes' => json_encode($perms)]);
    }
    painel('perfil-form', ['titulo' => $id ? 'Editar perfil' : 'Novo perfil', 'perfil' => $perfil, 'erros' => $erros]);
}

function painel_perfil_excluir(int $id): never
{
    exigir('perfis.gerenciar');
    $p = q1('SELECT * FROM perfis WHERE id = ?', [$id]);
    if (!eh_post() || !$p) redirecionar('painel/perfis');
    if ((int)$p['sistema']) flash('erro', 'O perfil Administrador não pode ser excluído.');
    elseif ((int)qv('SELECT COUNT(*) FROM usuarios WHERE perfil_id = ?', [$id])) flash('erro', 'Há usuários neste perfil. Mude o perfil deles antes de excluir.');
    else { q('DELETE FROM perfis WHERE id = ?', [$id]); registrar_atividade('perfil.excluir', $p['nome']); flash('ok', 'Perfil excluído.'); }
    redirecionar('painel/perfis');
}

/* ================= Minha conta e atividades ================= */

function painel_conta(): never
{
    $u = exigir_login();
    $erros = [];
    if (eh_post()) {
        $nome = mb_substr(entrada('nome'), 0, 120);
        $atual = (string)($_POST['senha_atual'] ?? '');
        $nova = (string)($_POST['senha_nova'] ?? '');
        if ($nome === '') $erros[] = 'Informe seu nome.';
        if ($nova !== '') {
            if (!password_verify($atual, $u['senha_hash'])) $erros[] = 'A senha atual está incorreta.';
            elseif ($e = validar_senha($nova)) $erros[] = $e;
            elseif ($nova !== ($_POST['senha_nova2'] ?? '')) $erros[] = 'A confirmação da nova senha não confere.';
        }
        if (!$erros) {
            $d = ['nome' => $nome];
            if ($nova !== '') { $d['senha_hash'] = password_hash($nova, PASSWORD_DEFAULT); session_regenerate_id(true); }
            atualizar('usuarios', (int)$u['id'], $d);
            registrar_atividade('conta.editar', $nova !== '' ? 'senha alterada' : 'nome alterado');
            flash('ok', $nova !== '' ? 'Senha alterada com sucesso.' : 'Dados atualizados.');
            redirecionar('painel/minha-conta');
        }
    }
    painel('conta', ['titulo' => 'Minha conta', 'erros' => $erros]);
}

function painel_atividades(): never
{
    exigir('sistema.atividades');
    $usuario = (int)entrada('usuario');
    $par = []; $w = '1=1';
    if ($usuario) { $w = 'a.usuario_id = ?'; $par[] = $usuario; }
    $lista = q("SELECT a.*, u.nome FROM atividades a LEFT JOIN usuarios u ON u.id = a.usuario_id WHERE $w ORDER BY a.id DESC LIMIT 300", $par)->fetchAll();
    $usuarios = q('SELECT id, nome FROM usuarios ORDER BY nome')->fetchAll();
    painel('atividades', ['titulo' => 'Registro de atividades', 'lista' => $lista, 'usuarios' => $usuarios, 'usuarioSel' => $usuario]);
}

/* ================= Importação do WordPress ================= */

function painel_importar(): never
{
    exigir('sistema.importar');
    require RAIZ . '/app/painel/importador.php';
    $importadas = (int)qv('SELECT COUNT(*) FROM noticias WHERE wp_id IS NOT NULL');
    painel('importar', ['titulo' => 'Importar do site antigo', 'importadas' => $importadas, 'originais' => situacao_originais()]);
}

function painel_importar_lote(): never
{
    $u = exigir('sistema.importar');
    if (!eh_post()) json_resposta(['erro' => 'Método inválido'], 405);
    require RAIZ . '/app/painel/importador.php';
    @set_time_limit(300);
    try {
        $r = importar_lote_wordpress(max(1, (int)entrada('pagina', '1')), !empty($_POST['baixar_imagens']), (int)$u['id']);
        json_resposta($r);
    } catch (Throwable $e) {
        json_resposta(['erro' => $e->getMessage()], 500);
    }
}

function painel_copiar_originais(): never
{
    $u = exigir('sistema.importar');
    if (!eh_post()) json_resposta(['erro' => 'Método inválido'], 405);
    require RAIZ . '/app/painel/importador.php';
    try {
        json_resposta(copiar_originais_lote((int)$u['id'], !empty($_POST['reiniciar'])));
    } catch (Throwable $e) {
        json_resposta(['erro' => $e->getMessage()], 500);
    }
}

/* ================= Sincronização com a loja virtual ================= */

function painel_loja(): never
{
    exigir('loja.verificar');
    $pendentes = q("SELECT * FROM loja_mudancas WHERE status = 'pendente' ORDER BY CASE tipo WHEN 'novo_produto' THEN 0 WHEN 'removido' THEN 1 ELSE 2 END, grupo, titulo, id")->fetchAll();
    $historico = q("SELECT m.*, u.nome AS quem FROM loja_mudancas m LEFT JOIN usuarios u ON u.id = m.decidido_por
                    WHERE m.status IN ('aplicada', 'ignorada') ORDER BY m.decidido_em DESC, m.id DESC LIMIT 60")->fetchAll();
    $verificacoes = q("SELECT v.*, u.nome AS quem FROM loja_verificacoes v LEFT JOIN usuarios u ON u.id = v.usuario_id ORDER BY v.id DESC LIMIT 10")->fetchAll();
    $cat = catalogo_bruto();
    painel('loja', [
        'titulo' => 'Loja virtual',
        'pendentes' => $pendentes,
        'historico' => $historico,
        'verificacoes' => $verificacoes,
        'andamento' => loja_verificacao_em_andamento(),
        'temReferencia' => (int)qv('SELECT COUNT(*) FROM loja_snapshot') > 0,
        'produtosSite' => ['Climatizadores (calculadora)' => array_column($cat['modelos'], 'nome', 'slug'), 'Outros produtos' => array_column($cat['outros'], 'nome', 'slug')],
        'categoriasSite' => array_column($cat['categorias'], 'nome', 'id'),
        'dataPrecos' => $cat['dataPrecos'] ?? '',
    ]);
}

function painel_loja_verificar(): never
{
    $u = exigir('loja.verificar');
    if (!eh_post()) json_resposta(['erro' => 'Método inválido'], 405);
    @set_time_limit(120);
    try {
        if (entrada('iniciar')) {
            $v = loja_iniciar_verificacao('manual', (int)$u['id']);
            json_resposta(loja_situacao($v));
        }
        json_resposta(loja_passo((int)entrada('id')));
    } catch (Throwable $e) {
        json_resposta(['erro' => $e->getMessage()], 500);
    }
}

function painel_loja_cancelar(): never
{
    exigir('loja.verificar');
    if (eh_post() && ($v = loja_verificacao_em_andamento())) {
        atualizar('loja_verificacoes', (int)$v['id'], ['status' => 'cancelada', 'concluido_em' => agora()]);
        q('DELETE FROM loja_leituras WHERE verificacao_id = ?', [(int)$v['id']]);
        flash('aviso', 'Verificação cancelada. Nada foi alterado.');
    }
    redirecionar('painel/loja');
}

function painel_loja_decidir(): never
{
    $u = exigir('loja.aplicar');
    if (!eh_post()) redirecionar('painel/loja');
    $ids = array_values(array_filter(array_map('intval', (array)($_POST['ids'] ?? []))));
    $acao = entrada('acao');
    if (!$ids) { flash('aviso', 'Marque ao menos uma mudança.'); redirecionar('painel/loja'); }
    try {
        if ($acao === 'aplicar') {
            $r = loja_aplicar($ids, (int)$u['id']);
            if ($r['aplicadas']) flash('ok', $r['aplicadas'] . ' mudança(s) aprovada(s). O site já está atualizado.');
            foreach ($r['conflitos'] as $c) flash('erro', $c);
            foreach ($r['puladas'] as $c) flash('aviso', $c);
            if ($r['conteudos'] && pode('sistema.importar')) flash('aviso', 'As fotos aprovadas ainda são carregadas da loja. Para guardar uma cópia neste servidor, use Importar › Copiar imagens.');
        } elseif ($acao === 'ignorar' || $acao === 'ignorar_sempre') {
            $n = loja_ignorar($ids, (int)$u['id'], $acao === 'ignorar_sempre');
            flash('ok', $n . ' mudança(s) ignorada(s). O site não foi alterado.');
        }
    } catch (Throwable $e) {
        flash('erro', 'Não foi possível concluir: ' . $e->getMessage());
    }
    redirecionar('painel/loja');
}

function painel_loja_adicionar(): never
{
    $u = exigir('loja.aplicar');
    if (!eh_post()) redirecionar('painel/loja');
    try {
        $msg = loja_adicionar_produto((int)entrada('mid'), [
            'acao' => entrada('modo'), 'categoria' => entrada('categoria'), 'nome' => entrada('nome'), 'descricao' => entrada('descricao'),
            'produto' => entrada('produto'), 'nome_versao' => entrada('nome_versao'), 'agua' => entrada('agua'), 'litros' => entrada('litros'),
        ], (int)$u['id']);
        flash('ok', $msg . '.');
    } catch (Throwable $e) {
        flash('erro', $e->getMessage());
    }
    redirecionar('painel/loja');
}
