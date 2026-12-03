<?php
declare(strict_types=1);

/** Busca simples por HTTP (cURL, ou streams quando não houver cURL). Retorna [código, corpo, cabeçalhos]. */
function http_baixar(string $url, int $timeout = 30, string $agente = 'JoapeSite/1.0 (+painel)'): array
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $headers = [];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 4,
            CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERAGENT => $agente,
            CURLOPT_HEADERFUNCTION => function ($c, $h) use (&$headers) {
                $p = explode(':', $h, 2);
                if (count($p) === 2) $headers[strtolower(trim($p[0]))] = trim($p[1]);
                return strlen($h);
            },
        ]);
        $corpo = curl_exec($ch);
        $codigo = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $erro = curl_error($ch);
        curl_close($ch);
        if ($corpo === false) throw new RuntimeException('Não foi possível acessar ' . $url . ': ' . $erro);
        return [$codigo, (string)$corpo, $headers];
    }
    $ctx = stream_context_create(['http' => ['timeout' => $timeout, 'user_agent' => $agente, 'ignore_errors' => true]]);
    $corpo = @file_get_contents($url, false, $ctx);
    if ($corpo === false) throw new RuntimeException('Não foi possível acessar ' . $url);
    $headers = [];
    $codigo = 200;
    foreach ($http_response_header ?? [] as $h) {
        if (preg_match('~^HTTP/\S+ (\d+)~', $h, $m)) $codigo = (int)$m[1];
        $p = explode(':', $h, 2);
        if (count($p) === 2) $headers[strtolower(trim($p[0]))] = trim($p[1]);
    }
    return [$codigo, $corpo, $headers];
}
