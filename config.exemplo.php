<?php
/*
 * CONFIGURAÇÃO DO SITE JOAPE
 * Copie este arquivo para "config.php" e ajuste os valores para a hospedagem.
 * (Se config.php não existir, o sistema usa este arquivo — útil só para testes.)
 */
return [

    // ---------- Banco de dados ----------
    // Hospedagem (recomendado): MySQL/MariaDB
    // 'db' => [
    //     'dsn'     => 'mysql:host=localhost;dbname=joape_site;charset=utf8mb4',
    //     'usuario' => 'joape_user',
    //     'senha'   => 'troque-esta-senha',
    // ],
    // Testes locais: SQLite (arquivo dentro de /armazenamento)
    'db' => [
        'dsn'     => 'sqlite:' . __DIR__ . '/armazenamento/joape.sqlite',
        'usuario' => null,
        'senha'   => null,
    ],

    // Endereço público do site, sem barra no final. Vazio = detecta sozinho.
    'url_site' => '',

    'fuso_horario' => 'America/Sao_Paulo',

    // ---------- Envio de arquivos ----------
    'upload' => [
        'imagem_max_mb' => 15,   // tamanho máximo de cada imagem enviada
        'video_max_mb'  => 200,  // tamanho máximo de cada vídeo enviado
        'parte_mb'      => 4,    // vídeos grandes são enviados em partes deste tamanho
        'larguras'      => [400, 800, 1600], // tamanhos gerados para cada imagem (WebP)
        'qualidade_webp'=> 82,
    ],

    // Caminho do ffmpeg (gera a capa dos vídeos). null = tenta encontrar sozinho.
    'ffmpeg' => null,

    // ---------- Importação do site antigo ----------
    'wordpress_api' => 'https://www.joape.com.br/wp-json/wp/v2',

    // ---------- Sincronização com a loja virtual (Painel → Loja virtual) ----------
    // O site lê as páginas públicas da loja e mostra as diferenças para aprovação.
    // Nada é alterado no site sem que alguém aprove no painel.
    'loja' => [
        'url'               => 'https://www.lojajoape.com.br/',
        'paginas_por_passo' => 4,    // páginas lidas a cada etapa da verificação
        'pausa_ms'          => 400,  // intervalo entre páginas, para não sobrecarregar a loja
    ],

    // ---------- Segurança ----------
    'login_tentativas_max' => 5,     // tentativas erradas antes do bloqueio
    'login_bloqueio_min'   => 15,    // minutos de bloqueio
    'senha_min_caracteres' => 10,
];
