<?php
declare(strict_types=1);

define('RAIZ', dirname(__DIR__));
define('VERSAO', '1.0.0');

$arquivoConfig = is_file(RAIZ . '/config.php') ? RAIZ . '/config.php' : RAIZ . '/config.exemplo.php';
$GLOBALS['CONFIG'] = require $arquivoConfig;

date_default_timezone_set($GLOBALS['CONFIG']['fuso_horario'] ?? 'America/Sao_Paulo');
mb_internal_encoding('UTF-8');

require RAIZ . '/app/helpers.php';
require RAIZ . '/app/http.php';
require RAIZ . '/app/db.php';
require RAIZ . '/app/auth.php';
require RAIZ . '/app/sanitizar.php';
require RAIZ . '/app/midia.php';
require RAIZ . '/app/noticias.php';
require RAIZ . '/app/site.php';
require RAIZ . '/app/loja.php';

if (PHP_SAPI !== 'cli') {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('joape_sessao');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => base_path() . '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
