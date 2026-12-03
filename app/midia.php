<?php
declare(strict_types=1);

const TIPOS_IMAGEM = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
const TIPOS_VIDEO  = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'];

function midia_por_id(int $id): ?array
{
    static $cache = [];
    if (!array_key_exists($id, $cache)) $cache[$id] = q1('SELECT * FROM midias WHERE id = ?', [$id]);
    return $cache[$id];
}

/** URL pública da mídia; para imagens, escolhe a variante mais próxima da largura pedida. */
function midia_url(?array $m, int $largura = 800): string
{
    if (!$m) return '';
    if ($m['url_externa']) return $m['url_externa'];
    if ($m['tipo'] === 'imagem' && $m['variantes']) {
        $v = json_decode($m['variantes'], true) ?: [];
        ksort($v);
        $escolha = null;
        foreach ($v as $w => $arq) { $escolha = $arq; if ((int)$w >= $largura) break; }
        if ($escolha) return url('uploads/' . $escolha);
    }
    return url('uploads/' . $m['arquivo']);
}

function midia_srcset(array $m): string
{
    if ($m['url_externa'] || !$m['variantes']) return '';
    $v = json_decode($m['variantes'], true) ?: [];
    ksort($v);
    return implode(', ', array_map(fn($w, $a) => url('uploads/' . $a) . " {$w}w", array_keys($v), $v));
}

function pasta_mes(): string
{
    $rel = date('Y/m');
    $abs = RAIZ . '/uploads/' . $rel;
    if (!is_dir($abs)) mkdir($abs, 0775, true);
    return $rel;
}

function nome_aleatorio(): string
{
    return bin2hex(random_bytes(8));
}

/**
 * Processa uma imagem: valida, corrige rotação, remove metadados (EXIF/GPS)
 * e gera versões WebP em vários tamanhos.
 */
function processar_imagem(string $caminho, string $nomeOriginal, ?int $usuarioId, string $alt = ''): array
{
    $maxMb = (float)config('upload.imagem_max_mb', 15);
    if (filesize($caminho) > $maxMb * 1048576) throw new RuntimeException("A imagem passa de {$maxMb} MB.");
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($caminho);
    if (!isset(TIPOS_IMAGEM[$mime])) throw new RuntimeException('Formato de imagem não aceito. Use JPG, PNG, WebP ou GIF.');
    $info = @getimagesize($caminho);
    if (!$info) throw new RuntimeException('Arquivo de imagem inválido ou corrompido.');
    [$w, $h] = $info;
    if ($w * $h > 50_000_000) throw new RuntimeException('Imagem grande demais (máx. 50 megapixels).');

    $img = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($caminho),
        'image/png'  => @imagecreatefrompng($caminho),
        'image/webp' => @imagecreatefromwebp($caminho),
        'image/gif'  => @imagecreatefromgif($caminho),
    };
    if (!$img) throw new RuntimeException('Não foi possível ler a imagem.');

    // Corrige a rotação de fotos de celular
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($caminho);
        $o = (int)($exif['Orientation'] ?? 1);
        $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($rot) { $img = imagerotate($img, $rot, 0); $w = imagesx($img); $h = imagesy($img); }
    }
    imagepalettetotruecolor($img);
    imagealphablending($img, true);
    imagesavealpha($img, true);

    $pasta = pasta_mes();
    $base = nome_aleatorio();
    $q = (int)config('upload.qualidade_webp', 82);
    $variantes = [];
    foreach (config('upload.larguras', [400, 800, 1600]) as $larg) {
        $larg = (int)$larg;
        if ($larg >= $w && $variantes) continue; // não amplia
        $nw = min($larg, $w);
        $nh = (int)round($h * $nw / $w);
        $nova = imagecreatetruecolor($nw, $nh);
        imagealphablending($nova, false);
        imagesavealpha($nova, true);
        imagecopyresampled($nova, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $arq = "$pasta/$base-$nw.webp";
        imagewebp($nova, RAIZ . '/uploads/' . $arq, $q);
        imagedestroy($nova);
        $variantes[$nw] = $arq;
    }
    imagedestroy($img);
    ksort($variantes);
    $maior = end($variantes);

    $id = inserir('midias', [
        'tipo' => 'imagem', 'arquivo' => $maior, 'nome_original' => mb_substr(basename($nomeOriginal), 0, 255),
        'mime' => 'image/webp', 'tamanho' => filesize(RAIZ . '/uploads/' . $maior),
        'largura' => $w, 'altura' => $h, 'variantes' => json_encode($variantes),
        'alt' => mb_substr($alt, 0, 255), 'usuario_id' => $usuarioId, 'criado_em' => agora(),
    ]);
    return midia_por_id_fresca($id);
}

function midia_por_id_fresca(int $id): array
{
    return q1('SELECT * FROM midias WHERE id = ?', [$id]);
}

function caminho_ffmpeg(): ?string
{
    $c = config('ffmpeg');
    if ($c && is_executable($c)) return $c;
    foreach (['/usr/bin/ffmpeg', '/usr/local/bin/ffmpeg', '/opt/homebrew/bin/ffmpeg'] as $p) if (@is_executable($p)) return $p;
    return null;
}

/** Guarda um vídeo enviado e, se houver ffmpeg, gera a imagem de capa. */
function processar_video(string $caminho, string $nomeOriginal, ?int $usuarioId, string $legenda = ''): array
{
    $maxMb = (float)config('upload.video_max_mb', 200);
    if (filesize($caminho) > $maxMb * 1048576) throw new RuntimeException("O vídeo passa de {$maxMb} MB. Para vídeos longos, publique no YouTube e cole o link.");
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($caminho);
    if (!isset(TIPOS_VIDEO[$mime])) throw new RuntimeException('Formato de vídeo não aceito. Use MP4 (recomendado), WebM ou MOV.');

    $pasta = pasta_mes();
    $base = nome_aleatorio();
    $ext = TIPOS_VIDEO[$mime];
    $arq = "$pasta/$base.$ext";
    $destino = RAIZ . '/uploads/' . $arq;
    if (!@rename($caminho, $destino) && !@copy($caminho, $destino)) throw new RuntimeException('Não foi possível salvar o vídeo.');
    @chmod($destino, 0644);

    $capa = null; $duracao = null; $largura = null; $altura = null;
    if ($ff = caminho_ffmpeg()) {
        $capaArq = "$pasta/$base-capa.jpg";
        $cmd = escapeshellarg($ff) . ' -y -loglevel error -ss 1 -i ' . escapeshellarg($destino)
            . ' -frames:v 1 -vf "scale=1280:-2" ' . escapeshellarg(RAIZ . '/uploads/' . $capaArq) . ' 2>&1';
        @exec($cmd);
        if (is_file(RAIZ . '/uploads/' . $capaArq)) {
            $capa = $capaArq;
            [$largura, $altura] = @getimagesize(RAIZ . '/uploads/' . $capaArq) ?: [null, null];
        }
        $saida = [];
        @exec(escapeshellarg($ff) . ' -i ' . escapeshellarg($destino) . ' 2>&1', $saida);
        if (preg_match('~Duration: (\d+):(\d+):(\d+)~', implode("\n", $saida), $m)) $duracao = $m[1] * 3600 + $m[2] * 60 + $m[3];
    }

    $id = inserir('midias', [
        'tipo' => 'video', 'arquivo' => $arq, 'nome_original' => mb_substr(basename($nomeOriginal), 0, 255),
        'mime' => $mime === 'video/quicktime' ? 'video/mp4' : $mime, 'tamanho' => filesize($destino),
        'largura' => $largura, 'altura' => $altura, 'capa' => $capa, 'duracao' => $duracao,
        'legenda' => mb_substr($legenda, 0, 255), 'usuario_id' => $usuarioId, 'criado_em' => agora(),
    ]);
    return midia_por_id_fresca($id);
}

/**
 * Recebe uma parte de um envio grande (vídeos). Quando a última parte chega,
 * junta tudo e processa. Assim o envio funciona mesmo com limites baixos do PHP.
 */
function receber_parte_upload(array $arquivo, string $uploadId, int $indice, int $total, string $nome, ?int $usuarioId): ?array
{
    if (!preg_match('~^[a-f0-9]{16,40}$~', $uploadId)) throw new RuntimeException('Identificador de envio inválido.');
    $maxPartes = (int)ceil(config('upload.video_max_mb', 200) * 1048576 / tamanho_parte_bytes()) + 2;
    if ($total < 1 || $total > $maxPartes || $indice < 0 || $indice >= $total) throw new RuntimeException('Arquivo grande demais.');
    if (($arquivo['error'] ?? 1) !== UPLOAD_ERR_OK) throw new RuntimeException(erro_upload($arquivo['error'] ?? 1));

    $dir = RAIZ . '/armazenamento/tmp/' . $uploadId;
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    move_uploaded_file($arquivo['tmp_name'], "$dir/" . sprintf('%05d', $indice));

    $recebidas = glob("$dir/[0-9][0-9][0-9][0-9][0-9]");
    if (count($recebidas) < $total) return null;

    sort($recebidas);
    $final = "$dir/completo";
    $out = fopen($final, 'wb');
    foreach ($recebidas as $p) { $in = fopen($p, 'rb'); stream_copy_to_stream($in, $out); fclose($in); unlink($p); }
    fclose($out);

    try {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($final);
        if (isset(TIPOS_IMAGEM[$mime])) $m = processar_imagem($final, $nome, $usuarioId);
        elseif (isset(TIPOS_VIDEO[$mime])) $m = processar_video($final, $nome, $usuarioId);
        else throw new RuntimeException('Formato não aceito. Envie imagens (JPG, PNG, WebP, GIF) ou vídeos (MP4, WebM, MOV).');
    } finally {
        @unlink($final);
        @rmdir($dir);
    }
    return $m;
}

/** Tamanho seguro de cada parte do envio, respeitando os limites do PHP da hospedagem. */
function tamanho_parte_bytes(): int
{
    $ini = function (string $k): int {
        $v = trim((string)ini_get($k));
        if ($v === '' || $v === '0' || $v === '-1') return PHP_INT_MAX;
        $n = (float)$v;
        return (int)match (strtolower(substr($v, -1))) { 'g' => $n * 1073741824, 'm' => $n * 1048576, 'k' => $n * 1024, default => $n };
    };
    $limite = min($ini('upload_max_filesize'), $ini('post_max_size') - 65536, (int)(config('upload.parte_mb', 4) * 1048576));
    return max(262144, (int)($limite * 0.9));
}

function erro_upload(int $codigo): string
{
    return match ($codigo) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'O arquivo passa do limite permitido pelo servidor.',
        UPLOAD_ERR_PARTIAL => 'O envio foi interrompido. Tente de novo.',
        UPLOAD_ERR_NO_FILE => 'Nenhum arquivo foi enviado.',
        default => 'Falha no envio do arquivo (código ' . $codigo . ').',
    };
}

/** Registra uma imagem hospedada em outro endereço (ex.: imagens do site antigo). */
function registrar_midia_externa(string $url, string $alt = '', string $tipo = 'imagem'): int
{
    $ja = q1('SELECT id FROM midias WHERE url_externa = ?', [$url]);
    if ($ja) return (int)$ja['id'];
    return inserir('midias', ['tipo' => $tipo, 'url_externa' => $url, 'nome_original' => basename(parse_url($url, PHP_URL_PATH) ?: $url),
        'alt' => mb_substr($alt, 0, 255), 'criado_em' => agora()]);
}

function excluir_midia(int $id): void
{
    $m = q1('SELECT * FROM midias WHERE id = ?', [$id]);
    if (!$m) return;
    $arquivos = array_filter([$m['arquivo'], $m['capa'], ...array_values(json_decode($m['variantes'] ?: '[]', true) ?: [])]);
    foreach (array_unique($arquivos) as $a) {
        $p = realpath(RAIZ . '/uploads/' . $a);
        if ($p && str_starts_with($p, realpath(RAIZ . '/uploads') . DIRECTORY_SEPARATOR)) @unlink($p);
    }
    q('DELETE FROM noticia_galeria WHERE midia_id = ?', [$id]);
    q('UPDATE noticias SET capa_id = NULL WHERE capa_id = ?', [$id]);
    q('DELETE FROM midias WHERE id = ?', [$id]);
}

function midia_em_uso(int $id): int
{
    $like = '%data-midia="' . $id . '"%';
    return (int)qv('SELECT COUNT(*) FROM noticias WHERE capa_id = ? OR conteudo LIKE ?', [$id, $like])
        + (int)qv('SELECT COUNT(*) FROM noticia_galeria WHERE midia_id = ?', [$id]);
}

function tamanho_legivel(?int $bytes): string
{
    if (!$bytes) return '—';
    $u = ['B', 'KB', 'MB', 'GB']; $i = 0; $b = (float)$bytes;
    while ($b >= 1024 && $i < 3) { $b /= 1024; $i++; }
    return number_format($b, $i ? 1 : 0, ',', '.') . ' ' . $u[$i];
}
