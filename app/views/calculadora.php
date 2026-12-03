<?php
$cat = catalogo();
cabecalho_pagina('Calculadora de Climatização', 'Informe o ambiente e descubra qual climatizador Joape é o ideal e quantos aparelhos você precisa.');
$calc = $cat['calculadora'] + [
    'modelos' => array_map(function ($m) {
        $m = array_diff_key($m, array_flip(['slug', 'imagem', 'descricao', 'garantia']));
        $m['variantes'] = array_map(fn($v) => array_diff_key($v, ['imagem' => 1]), $m['variantes']);
        return $m;
    }, $cat['modelos']),
    'loja' => $cat['loja'], 'lojaCodigo' => $cat['lojaCodigo'], 'coresBase' => $cat['coresBase'],
    'descontoVista' => $cat['descontoVista'], 'dataPrecos' => $cat['dataPrecos'], 'whatsapp' => $cat['whatsapp'],
];
?>
<section class="secao secao-calc">
  <?php require RAIZ . '/app/views/_calculadora.php'; ?>
</section>
<script>window.JOAPE_CALC = <?= json_encode($calc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
