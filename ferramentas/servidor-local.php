<?php
// Servidor de testes: php -S localhost:8000 ferramentas/servidor-local.php  (rodar na pasta do site)
$caminho = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$arq = realpath(__DIR__ . '/..' . $caminho);
$raiz = realpath(__DIR__ . '/..');
if ($arq && str_starts_with($arq, $raiz) && is_file($arq) && !preg_match('~^/(app|dados|armazenamento|ferramentas)/|\.php$~', $caminho)) return false;
$_SERVER['SCRIPT_NAME'] = '/index.php';
require $raiz . '/index.php';
