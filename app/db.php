<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = config('db');
    if (str_starts_with($c['dsn'], 'sqlite:')) {
        $arq = substr($c['dsn'], 7);
        if (!is_dir(dirname($arq))) mkdir(dirname($arq), 0775, true);
    }
    $pdo = new PDO($c['dsn'], $c['usuario'] ?? null, $c['senha'] ?? null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    if (db_sqlite()) {
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA journal_mode = WAL');
    }
    return $pdo;
}

function db_sqlite(): bool
{
    return str_starts_with(config('db.dsn'), 'sqlite:');
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function q1(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function qv(string $sql, array $params = [])
{
    $r = q($sql, $params)->fetchColumn();
    return $r === false ? null : $r;
}

function inserir(string $tabela, array $dados): int
{
    $cols = array_keys($dados);
    $sql = 'INSERT INTO ' . $tabela . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
    q($sql, array_values($dados));
    return (int)db()->lastInsertId();
}

function atualizar(string $tabela, int $id, array $dados): void
{
    $sets = implode(',', array_map(fn($c) => "$c = ?", array_keys($dados)));
    q("UPDATE $tabela SET $sets WHERE id = ?", [...array_values($dados), $id]);
}

/** Cria as tabelas (seguro rodar várias vezes). */
function db_migrar(): void
{
    $sqlite = db_sqlite();
    $ID = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $TXT = $sqlite ? 'TEXT' : 'MEDIUMTEXT';
    $FIM = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $INT = $sqlite ? 'INTEGER' : 'INT';

    $tabelas = [
        "CREATE TABLE IF NOT EXISTS perfis (
            id $ID,
            nome VARCHAR(80) NOT NULL,
            descricao VARCHAR(255) NULL,
            permissoes $TXT NOT NULL,
            sistema $INT NOT NULL DEFAULT 0
        )$FIM",
        "CREATE TABLE IF NOT EXISTS usuarios (
            id $ID,
            nome VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            senha_hash VARCHAR(255) NOT NULL,
            perfil_id $INT NOT NULL,
            ativo $INT NOT NULL DEFAULT 1,
            ultimo_acesso VARCHAR(19) NULL,
            criado_em VARCHAR(19) NOT NULL
        )$FIM",
        "CREATE TABLE IF NOT EXISTS tentativas_login (
            id $ID,
            email VARCHAR(190) NOT NULL,
            ip VARCHAR(45) NOT NULL,
            criado_em VARCHAR(19) NOT NULL
        )$FIM",
        "CREATE TABLE IF NOT EXISTS categorias (
            id $ID,
            nome VARCHAR(100) NOT NULL,
            slug VARCHAR(120) NOT NULL UNIQUE,
            descricao VARCHAR(255) NULL,
            ordem $INT NOT NULL DEFAULT 0
        )$FIM",
        "CREATE TABLE IF NOT EXISTS midias (
            id $ID,
            tipo VARCHAR(10) NOT NULL,
            arquivo VARCHAR(255) NULL,
            url_externa VARCHAR(500) NULL,
            origem VARCHAR(500) NULL,
            nome_original VARCHAR(255) NULL,
            mime VARCHAR(80) NULL,
            tamanho $INT NULL,
            largura $INT NULL,
            altura $INT NULL,
            variantes $TXT NULL,
            capa VARCHAR(255) NULL,
            duracao $INT NULL,
            alt VARCHAR(255) NULL,
            legenda VARCHAR(255) NULL,
            usuario_id $INT NULL,
            criado_em VARCHAR(19) NOT NULL
        )$FIM",
        "CREATE TABLE IF NOT EXISTS noticias (
            id $ID,
            titulo VARCHAR(255) NOT NULL,
            slug VARCHAR(190) NOT NULL UNIQUE,
            resumo $TXT NULL,
            conteudo $TXT NULL,
            capa_id $INT NULL,
            categoria_id $INT NULL,
            status VARCHAR(12) NOT NULL DEFAULT 'rascunho',
            publicar_em VARCHAR(19) NULL,
            destaque $INT NOT NULL DEFAULT 0,
            autor_id $INT NULL,
            revisor_id $INT NULL,
            nota_revisao $TXT NULL,
            seo_titulo VARCHAR(255) NULL,
            seo_descricao VARCHAR(300) NULL,
            produtos VARCHAR(255) NULL,
            wp_id $INT NULL,
            wp_slug VARCHAR(190) NULL,
            criado_em VARCHAR(19) NOT NULL,
            atualizado_em VARCHAR(19) NOT NULL
        )$FIM",
        "CREATE TABLE IF NOT EXISTS noticia_galeria (
            id $ID,
            noticia_id $INT NOT NULL,
            midia_id $INT NOT NULL,
            ordem $INT NOT NULL DEFAULT 0
        )$FIM",
        "CREATE TABLE IF NOT EXISTS atividades (
            id $ID,
            usuario_id $INT NULL,
            acao VARCHAR(60) NOT NULL,
            detalhes VARCHAR(500) NULL,
            ip VARCHAR(45) NULL,
            criado_em VARCHAR(19) NOT NULL
        )$FIM",
        // Sincronização com a loja virtual: nada é aplicado sem aprovação no painel
        "CREATE TABLE IF NOT EXISTS loja_verificacoes (
            id $ID,
            origem VARCHAR(20) NOT NULL,
            usuario_id $INT NULL,
            status VARCHAR(20) NOT NULL,
            fila $TXT NOT NULL,
            posicao $INT NOT NULL DEFAULT 0,
            paginas $INT NOT NULL DEFAULT 0,
            mudancas $INT NOT NULL DEFAULT 0,
            erros $TXT NULL,
            iniciado_em VARCHAR(19) NOT NULL,
            atualizado_em VARCHAR(19) NOT NULL,
            concluido_em VARCHAR(19) NULL
        )$FIM",
        "CREATE TABLE IF NOT EXISTS loja_leituras (
            id $ID,
            verificacao_id $INT NOT NULL,
            url VARCHAR(255) NOT NULL,
            tipo VARCHAR(20) NOT NULL,
            id_produto $INT NULL,
            http $INT NULL,
            dados $TXT NULL,
            hash VARCHAR(64) NULL,
            erro VARCHAR(255) NULL
        )$FIM",
        "CREATE TABLE IF NOT EXISTS loja_snapshot (
            url VARCHAR(255) NOT NULL PRIMARY KEY,
            tipo VARCHAR(20) NOT NULL,
            id_produto $INT NULL,
            dados $TXT NULL,
            hash VARCHAR(64) NULL,
            lido_em VARCHAR(19) NOT NULL
        )$FIM",
        "CREATE TABLE IF NOT EXISTS loja_mudancas (
            id $ID,
            verificacao_id $INT NOT NULL,
            chave VARCHAR(190) NOT NULL,
            tipo VARCHAR(30) NOT NULL,
            grupo VARCHAR(190) NOT NULL,
            url VARCHAR(255) NULL,
            id_produto $INT NULL,
            titulo VARCHAR(255) NOT NULL,
            antes $TXT NULL,
            depois $TXT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'pendente',
            nota VARCHAR(255) NULL,
            decidido_por $INT NULL,
            decidido_em VARCHAR(19) NULL,
            criado_em VARCHAR(19) NOT NULL
        )$FIM",
    ];
    foreach ($tabelas as $sql) db()->exec($sql);

    $indices = [
        'CREATE INDEX idx_noticias_status ON noticias (status, publicar_em)',
        'CREATE INDEX idx_noticias_wp ON noticias (wp_id)',
        'CREATE INDEX idx_noticias_wpslug ON noticias (wp_slug)',
        'CREATE INDEX idx_galeria ON noticia_galeria (noticia_id)',
        'CREATE INDEX idx_tentativas ON tentativas_login (email, criado_em)',
        'CREATE INDEX idx_loja_leituras ON loja_leituras (verificacao_id)',
        'CREATE INDEX idx_loja_mudancas ON loja_mudancas (status, chave)',
    ];
    foreach ($indices as $sql) {
        try { db()->exec($sql); } catch (PDOException $e) { /* já existe */ }
    }

    // Perfis padrão
    if ((int)qv('SELECT COUNT(*) FROM perfis') === 0) {
        inserir('perfis', ['nome' => 'Administrador', 'descricao' => 'Acesso total, inclusive usuários e perfis.',
            'permissoes' => json_encode(array_keys(PERMISSOES)), 'sistema' => 1]);
        inserir('perfis', ['nome' => 'Editor', 'descricao' => 'Escreve, revisa e publica qualquer notícia.',
            'permissoes' => json_encode(['noticias.criar','noticias.editar_todas','noticias.publicar','noticias.revisar',
                'noticias.excluir','midia.enviar','midia.excluir','categorias.gerenciar']), 'sistema' => 0]);
        inserir('perfis', ['nome' => 'Autor', 'descricao' => 'Escreve notícias; a publicação depende de aprovação.',
            'permissoes' => json_encode(['noticias.criar','midia.enviar']), 'sistema' => 0]);
    }

    // Categorias padrão
    if ((int)qv('SELECT COUNT(*) FROM categorias') === 0) {
        $cats = [
            ['Notícias', 'noticias', 'Novidades da Joape'],
            ['Eventos e Feiras', 'eventos-e-feiras', 'Feiras, exposições e eventos com a Joape'],
            ['Cases', 'cases', 'Histórias de clientes que usam Joape'],
            ['Artigos', 'artigos', 'Conteúdo técnico sobre climatização e ventilação'],
            ['Lançamentos', 'lancamentos', 'Novos produtos Joape'],
        ];
        foreach ($cats as $i => [$n, $s, $d]) inserir('categorias', ['nome' => $n, 'slug' => $s, 'descricao' => $d, 'ordem' => $i]);
    }
}

function db_instalado(): bool
{
    try {
        return (int)qv('SELECT COUNT(*) FROM usuarios') > 0;
    } catch (PDOException $e) {
        return false;
    }
}
