<?php
/*
 * Verificação automática da loja virtual (para agendar no servidor, uma vez por dia).
 *
 *   php ferramentas/verificar-loja.php
 *
 * Exemplo de agendamento (cron), todo dia às 6h10:
 *   10 6 * * *  cd /caminho/do/site && php ferramentas/verificar-loja.php >> armazenamento/verificar-loja.log 2>&1
 *
 * Só PREPARA a lista de mudanças: nada é aplicado no site. As mudanças ficam em
 * Painel → Loja virtual, esperando a aprovação de alguém com permissão.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';
db_migrar();

$inicio = microtime(true);
echo '[' . date('Y-m-d H:i:s') . "] Verificação da loja " . loja_base() . PHP_EOL;

if (loja_verificacao_em_andamento()) {
    echo "Já existe uma verificação em andamento (iniciada no painel). Nada a fazer agora." . PHP_EOL;
    exit(0);
}

try {
    $v = loja_iniciar_verificacao('agendada', null);
    $total = count(json_decode($v['fila'], true));
    echo "Páginas a ler: $total" . PHP_EOL;
    do {
        $s = loja_passo((int)$v['id']);
    } while (!$s['concluida']);
} catch (Throwable $e) {
    if (isset($v['id'])) atualizar('loja_verificacoes', (int)$v['id'], ['status' => 'falhou', 'concluido_em' => agora(), 'erros' => json_encode([$e->getMessage()], JSON_UNESCAPED_UNICODE)]);
    fwrite(STDERR, 'ERRO: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

printf("Concluída em %.0f s: %d mudança(s) nova(s); %d pendente(s) no total para aprovar no painel.%s",
    microtime(true) - $inicio, $s['mudancas'], loja_pendentes(), PHP_EOL);
foreach ($s['erros'] as $er) echo "  ! $er" . PHP_EOL;
exit(0);
