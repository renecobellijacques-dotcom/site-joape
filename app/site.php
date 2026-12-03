<?php
declare(strict_types=1);

/*
 * DADOS INSTITUCIONAIS DO SITE
 * Textos, números, endereços e contatos ficam aqui, num só lugar.
 * Itens marcados "A CONFIRMAR" divergem entre o site antigo e a loja
 * e precisam ser validados pela Joape.
 */

const UPL = 'https://www.joape.com.br/wp-content/uploads/'; // endereço das imagens no site antigo

/**
 * Imagem/arquivo original do site antigo. Se já foi copiada para /uploads/originais
 * (Painel › Importar › Copiar imagens), usa a cópia local; senão, o endereço antigo.
 */
function upl(string $nome): string
{
    static $cache = [];
    if (!isset($cache[$nome])) {
        $cache[$nome] = is_file(RAIZ . '/uploads/originais/' . basename($nome)) ? url('uploads/originais/' . basename($nome)) : UPL . $nome;
    }
    return $cache[$nome];
}

/** Troca endereços antigos (https://www.joape.com.br/wp-content/uploads/x.jpg) pela cópia local, se houver. */
function upl_url(string $url): string
{
    if (str_starts_with($url, UPL)) return upl(substr($url, strlen(UPL)));
    // fotos da loja (Tray): usa a cópia local feita em Painel › Importar › Copiar imagens, se houver
    if (str_starts_with($url, LOJA_IMG)) {
        $nome = basename(substr($url, strlen(LOJA_IMG)));
        if (is_file(RAIZ . '/uploads/originais/loja/' . $nome)) return url('uploads/originais/loja/' . $nome);
    }
    return $url;
}

function empresa(): array
{
    return [
        'nome'        => 'Joape',
        'slogan'      => 'Clima e Saúde no Ar',
        'razao'       => 'Joape - Climatização Industrial Ltda.',
        'cnpj'        => '00.078.300/0001-93',
        'fundacao'    => 1994,                 // Quem Somos
        'unidades'    => 'mais de 1,5 milhão', // A CONFIRMAR (fichas da loja dizem 500.000)
        'paises'      => 'mais de 30',         // A CONFIRMAR (FAQ antigo: 60; fichas: 20 e 30)
        'economia'    => 'até 80%',            // frente ao ar-condicionado — A CONFIRMAR (FAQ antigo: 30%)
        'economia_ac' => 'cerca de 50%',       // quando usado junto com o ar-condicionado
        'reducao'     => 'até 10 °C',

        'telefone'    => '(51) 3205-2555',
        'telefone2'   => '(51) 3085-2222',
        'whatsapp'    => '5551992214082',
        'whatsapp_fmt'=> '(51) 99221-4082',
        'ceo'         => ['nome' => 'João Henrique Schmidt dos Santos', 'fone' => '(51) 99121-4400'],
        'email'       => 'atendimento@joape.com.br',
        'email_comercial' => 'comercial@joape.com.br',

        'enderecos' => [
            [
                'titulo'  => 'Sede e Fábrica',
                'linhas'  => ['Rod. Cristóvão Pereira de Abreu (ERS-030)', 'Santo Antônio da Patrulha / RS', 'CEP 95500-000'],
                'mapa'    => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode('Joape Rod. Cristóvão Pereira de Abreu ERS-030 Santo Antônio da Patrulha RS'),
                'embed'   => 'https://www.google.com/maps?q=' . rawurlencode('Rod. Cristóvão Pereira de Abreu ERS-030, Santo Antônio da Patrulha - RS, 95500-000') . '&output=embed',
            ],
            [
                'titulo'  => 'Sede Administrativa',
                'linhas'  => ['Rua 25 de Fevereiro, 47 – Navegantes', 'Porto Alegre / RS', 'CEP 90240-660'],
                'mapa'    => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode('Rua 25 de Fevereiro, 47, Navegantes, Porto Alegre - RS, 90240-660'),
                'embed'   => 'https://www.google.com/maps?q=' . rawurlencode('R. Vinte e Cinco de Fevereiro, 47 - Navegantes, Porto Alegre - RS, 90240-660') . '&output=embed',
            ],
        ],
        'redes' => [
            'Instagram' => 'https://www.instagram.com/joapeoficial_loja',
            'Facebook'  => 'https://www.facebook.com/JoapeClimatizacao',
            'YouTube'   => 'https://www.youtube.com/climatizadorjoape',
        ],
        'loja' => 'https://www.lojajoape.com.br/',
        'logo' => upl('joape-novo-site-retina.png'),
        'logo_negativo' => upl('Joape-negativo-2.png'),
        'selo' => upl('selo-associado2020.png'),
    ];
}

function link_whatsapp(string $texto = 'Olá! Vim pelo site da Joape e gostaria de mais informações.'): string
{
    return 'https://wa.me/' . empresa()['whatsapp'] . '?text=' . rawurlencode($texto);
}

function banners(): array
{
    $e = empresa();
    return [
        ['img' => upl('banner-4-em-1.jpeg'),       'alt' => 'O único 4 em 1 do mercado: climatização, pulverização, purificação e umidificação', 'link' => link_whatsapp()],
        ['img' => upl('banner-Guajuja-RH.jpg'),    'alt' => 'Climatizador Guarujá – pronta entrega, envio rápido e gratuito', 'link' => $e['loja'] . 'climatizador-joape-guaruja'],
        ['img' => upl('2-PS.jpg'),                 'alt' => 'Climatizadores Joape', 'link' => $e['loja']],
        ['img' => upl('3-PS.jpg'),                 'alt' => 'Climatizadores Joape', 'link' => $e['loja']],
        ['img' => upl('4-PS.jpg'),                 'alt' => 'Climatizadores Joape', 'link' => $e['loja']],
        ['img' => upl('5-2023.jpg'),               'alt' => 'Climatizador Guarujá', 'link' => $e['loja'] . 'loja/busca.php?loja=861569&palavra_busca=guaruja'],
        ['img' => upl('6-2023.jpg'),               'alt' => 'Fale com a Joape', 'link' => link_whatsapp()],
    ];
}

function beneficios_principais(): array
{
    return [
        ['icone' => 'temp', 'titulo' => 'Reduz a Temperatura', 'texto' => 'As microgotículas d’água geradas pelos Climatizadores Joape reduzem a temperatura do seu ambiente em até 10 °C.'],
        ['icone' => 'ar',   'titulo' => 'Limpa o Ar', 'texto' => 'A névoa produzida pelo Sistema Joape de Climatização une-se às partículas de poeira em suspensão, despoluindo o ar do seu local.'],
        ['icone' => 'gota', 'titulo' => 'Hidrata o Ar', 'texto' => 'Mantendo o equilíbrio da umidade com a climatização evaporativa, o Climatizador Joape deixa o ar mais agradável de respirar.'],
    ];
}

function beneficios_extras(): array
{
    return ['Baixo custo de aquisição e instalação', 'Economia de energia elétrica', 'Pode ser utilizado como pulverizador',
        'Auxilia no rendimento de aparelhos de ar-condicionado', 'Reduz gases e odores',
        'Não entope: o sistema não usa bicos aspersores', 'Dilui a concentração de solventes orgânicos e amônia', 'Reduz a eletricidade estática'];
}

function materiais(): array
{
    $m = [['Ambientes abertos', 'Ambientes-abertos.pdf'], ['Câmara fria', 'Camara-fria-2023.pdf'], ['Canaril', 'Canaril-2023.pdf'],
        ['Confecções', 'Confeccoes-2023.pdf'], ['Eventos', 'Eventos-2023.pdf'], ['Igrejas', 'Igrejas-2023.pdf'], ['Indústrias', 'Industria-2023.pdf'],
        ['Madeireiras', 'Madeireira-2023.pdf'], ['Mecânicas', 'Mecanicas-2023.pdf'], ['Mercados', 'Mercados-2023.pdf'], ['Restaurantes', 'Restaurantes-2023.pdf']];
    return array_map(fn($x) => ['nome' => $x[0], 'url' => upl($x[1])], $m);
}

function videos_institucionais(): array
{
    return [
        ['id' => 'N1-PbeKGpfk', 'titulo' => 'Demonstração: redução de temperatura com o Joape BOB'],
        ['id' => '4A4vXbcN-aA', 'titulo' => 'Conheça o climatizador Cassino'],
        ['id' => 'uYPAil330kU', 'titulo' => 'Sistema Joape de climatização'],
        ['id' => '19aZNiblDd8', 'titulo' => 'Climatizadores Joape em funcionamento'],
    ];
}

/** Perguntas frequentes — revisadas para eliminar as contradições do site antigo. */
function faq(): array
{
    $e = empresa();
    $contato = 'Fale com a gente pelo telefone ' . $e['telefone'] . ', WhatsApp ' . $e['whatsapp_fmt'] . ' ou e-mail ' . $e['email_comercial'] . '.';
    return [
        ['Como é feita a instalação dos modelos de rede hidráulica?',
         '<p>É rápida e simples:</p><ol><li>Fixe na parede o suporte que acompanha o equipamento;</li><li>Pendure o climatizador no suporte;</li><li>Conecte-o à rede hidráulica com o kit mangueira enviado junto;</li><li>Ligue-o na tomada.</li></ol>'],
        ['Quantos graus o climatizador reduz?',
         '<p>O Sistema Joape reduz a temperatura do ambiente em <strong>até 10 °C</strong>. Em alguns casos a redução pode ser maior, dependendo da temperatura e da umidade do ar — quanto mais seco o clima, maior o efeito.</p>'],
        ['Qual modelo devo escolher e quantos preciso?',
         '<p>Use a <a href="' . e(url('calculadora')) . '">Calculadora de Climatização</a>: informe o ambiente e ela indica o modelo e a quantidade. Os modelos se dividem nas linhas residencial, comercial e industrial, que variam em alcance, cobertura e nível de ruído. Entradas e saídas de ar, pessoas e máquinas também influenciam.</p><p>' . e($contato) . '</p>'],
        ['É possível regular a névoa?', '<p>Sim. Todos os modelos possuem regulador de névoa.</p>'],
        ['O climatizador faz muito barulho?',
         '<p>Não. As hélices foram desenvolvidas para baixo ruído. O nível de cada modelo (de 60 a 86 dB) está na página do produto.</p>'],
        ['Qual é o alcance do vento?',
         '<p>Varia de <strong>4 m</strong> na linha residencial (BOB) até <strong>40 m</strong> na linha industrial (Ciclone). Um fluxo de ar constante é essencial para o bom funcionamento do sistema.</p>'],
        ['Quanto de água o climatizador consome?',
         '<p>O consumo é regulável de 0 a 15 litros por hora; em uso normal fica em torno de 6 litros por hora. Fechando totalmente o registro, o aparelho funciona apenas como ventilador.</p>'],
        ['Quanto de energia o climatizador consome?',
         '<p>Pouco: o BOB consome cerca de 132 W e o Copacabana cerca de 200 W — algo próximo de R$ 1,00 por dia de uso. Comparado ao ar-condicionado, a economia chega a ' . e($e['economia']) . '.</p>'],
        ['Os climatizadores Joape molham?', '<p>Não. A névoa é tão fina que é absorvida rapidamente pelo ar.</p>'],
        ['Posso usar sem água?', '<p>Sim, mas ele funciona como um ventilador comum, apenas movimentando o ar.</p>'],
        ['Por que escolher um climatizador Joape?',
         '<ul><li>A Joape desenvolve a tecnologia de climatização por disco desde ' . $e['fundacao'] . ', com ' . e($e['unidades']) . ' de unidades vendidas;</li><li>Matéria-prima e processos de alta qualidade e durabilidade;</li><li>Não molha o ambiente nem as pessoas;</li><li>Baixo consumo de energia;</li><li>Silenciosos e potentes;</li><li>100% nacional, com fácil transporte e instalação.</li></ul>'],
        ['Onde os climatizadores Joape podem ser usados?',
         '<ul><li>Indústrias, oficinas e galpões — conforto e produtividade das equipes;</li><li>Comércio, restaurantes, academias, igrejas e eventos;</li><li>Hortifrúti (FLV) — reduz a desidratação de frutas, legumes e verduras;</li><li>Agropecuária — aviários, granjas, gado leiteiro e cultivo;</li><li>Ambientes com ar seco ou eletricidade estática;</li><li>Marketing olfativo, com essências à base de água.</li></ul>'],
    ];
}

function representantes(): array
{
    return [
        'Centro-Oeste' => ['DF – Brasília' => '(61) 3246-9575', 'GO – Goiânia' => '(62) 3412-6965', 'MT – Cuiabá' => '(65) 2018-1007', 'MS – Campo Grande' => '(67) 2071-0011'],
        'Norte' => ['AC – Rio Branco' => '(68) 2018-0222', 'AM – Manaus' => '(92) 3199-9669', 'PA – Belém' => '(91) 3197-0128', 'RO – Porto Velho' => '(69) 2018-0502', 'RR – Boa Vista' => '(95) 2222-0971', 'TO – Palmas' => '(63) 2018-0666'],
        'Sul' => ['PR – Curitiba' => '(41) 2024-0010', 'SC – Florianópolis' => '(48) 2025-0060', 'RS – Porto Alegre' => '(51) 3205-2555'],
        'Nordeste' => ['AL – Maceió' => '(82) 3512-6468', 'BA – Salvador' => '(71) 3512-0309', 'CE – Fortaleza' => '(85) 3771-7892', 'MA – São Luís' => '(98) 3196-1856', 'PB – João Pessoa' => '(83) 3113-9693', 'PE – Recife' => '(81) 3771-8600', 'PI – Teresina' => '(86) 3142-7770', 'RN – Natal' => '(84) 3113-0267', 'SE – Aracaju' => '(79) 3512-0268'],
        'Sudeste' => ['ES – Vitória' => '(27) 3441-5823', 'MG – Belo Horizonte' => '(31) 3517-4742', 'RJ – Rio de Janeiro' => '(21) 3512-1935', 'SP – São Paulo' => '(11) 5333-0051'],
    ];
}

/* ---------------- Produtos (mesmo cadastro usado pela calculadora) ---------------- */

/** Arquivo do cadastro em uso: a cópia editável em armazenamento/ (criada pela sincronização) ou a original em dados/. */
function catalogo_arquivo(): string
{
    $editavel = RAIZ . '/armazenamento/produtos.json';
    return is_file($editavel) ? $editavel : RAIZ . '/dados/produtos.json';
}

/**
 * Cadastro pronto para edição (sem ajustar endereços de imagem).
 *
 * Duas fontes:
 *  - dados/produtos.json — vem com o código (GitHub): configurações da calculadora, categorias, textos;
 *  - armazenamento/produtos.json — só existe no servidor: produtos com preços, cores e disponibilidade
 *    aprovados na Sincronização com a loja.
 * Assim uma atualização do código nunca desfaz o que foi aprovado no painel, e o que foi aprovado
 * nunca bloqueia uma configuração nova que venha do código.
 */
const CATALOGO_DO_SERVIDOR = ['modelos', 'outros', 'lojaIgnorados', 'dataPrecos'];

function catalogo_bruto(): array
{
    $ler = function (string $arq): array {
        $c = json_decode((string)file_get_contents($arq), true);
        if (!is_array($c)) throw new RuntimeException('Cadastro de produtos ilegível: ' . $arq);
        return $c;
    };
    $c = $ler(RAIZ . '/dados/produtos.json');
    $arq = RAIZ . '/armazenamento/produtos.json';
    if (!is_file($arq)) return $c;
    $srv = $ler($arq);
    foreach (CATALOGO_DO_SERVIDOR as $k) {
        if (!array_key_exists($k, $srv)) continue;
        if (in_array($k, ['modelos', 'outros'], true)) {
            $chave = $k === 'modelos' ? 'id' : 'slug';
            $doCodigo = array_column($c[$k] ?? [], null, $chave);
            $lista = [];
            foreach ($srv[$k] as $p) {
                // campos novos que vieram com o código entram; o que foi aprovado no servidor prevalece
                $lista[] = isset($doCodigo[$p[$chave]]) ? $p + $doCodigo[$p[$chave]] : $p;
                unset($doCodigo[$p[$chave]]);
            }
            foreach ($doCodigo as $p) $lista[] = $p; // produto novo cadastrado no código
            $c[$k] = $lista;
        } else {
            $c[$k] = $srv[$k];
        }
    }
    return $c;
}

function catalogo(bool $recarregar = false): array
{
    static $c = null;
    if ($c === null || $recarregar) {
        $c = catalogo_bruto();
        array_walk_recursive($c, function (&$v) { if (is_string($v)) $v = upl_url($v); });
    }
    return $c;
}

/**
 * Grava o cadastro com segurança: guarda uma cópia da versão anterior em
 * armazenamento/produtos-historico/ (as 40 mais recentes) e troca o arquivo de uma vez só.
 */
function salvar_catalogo(array $c): void
{
    $dir = RAIZ . '/armazenamento';
    $hist = $dir . '/produtos-historico';
    if (!is_dir($hist) && !mkdir($hist, 0775, true) && !is_dir($hist)) throw new RuntimeException('Não foi possível criar ' . $hist);
    copy(catalogo_arquivo(), $hist . '/produtos-' . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(3)), 0, 6) . '.json');
    $antigos = glob($hist . '/produtos-*.json') ?: [];
    sort($antigos);
    foreach (array_slice($antigos, 0, max(0, count($antigos) - 40)) as $a) @unlink($a);
    $json = json_encode($c, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false) throw new RuntimeException('Falha ao gerar o cadastro.');
    $tmp = $dir . '/produtos.json.tmp';
    if (file_put_contents($tmp, $json, LOCK_EX) === false || !rename($tmp, $dir . '/produtos.json')) throw new RuntimeException('Não foi possível gravar o cadastro de produtos.');
    catalogo(true);
}

/** Todos os produtos em formato único para o catálogo. */
function produtos(): array
{
    $cat = catalogo();
    $lista = [];
    $resumo = function (array $p, array $extra) {
        $precos = [];
        $algumaDisponivel = false;
        foreach ($p['variantes'] ?? [] as $v) {
            if (($v['disponivel'] ?? true) === false) continue;
            $algumaDisponivel = true;
            if (!empty($v['preco'])) $precos[] = (float)$v['preco'];
        }
        return $p + $extra + [
            'variantes' => [],
            'preco_min' => $precos ? min($precos) : null,
            'disponivel' => $algumaDisponivel || empty($p['variantes']),
        ];
    };
    foreach ($cat['modelos'] as $m) $lista[] = $resumo($m, ['categoria' => 'climatizadores', 'calculadora' => true]);
    foreach ($cat['outros'] as $o) $lista[] = $resumo($o, ['calculadora' => false]);
    return $lista;
}

function produto_por_slug(string $slug): ?array
{
    foreach (produtos() as $p) if ($p['slug'] === $slug) return $p;
    return null;
}

/** Link da Tray que já coloca o produto no carrinho (mesma regra da calculadora). */
function link_carrinho(array $variante, int $qtd = 1, ?string $cor = null): ?string
{
    if (($variante['disponivel'] ?? true) === false || empty($variante['idProd'])) return null;
    $cat = catalogo();
    $u = $cat['loja'] . 'loja/cartService.php?loja=' . $cat['lojaCodigo'] . '&acao=incluir&IdProd=' . (int)$variante['idProd'] . '&quant=' . max(1, $qtd);
    $cores = cores_variante($variante);
    if (!empty($variante['cores']) && !$cores) return null; // todas as cores esgotadas
    if ($cores) {
        $escolhida = $cores[0];
        foreach ($cores as $c) if ($c['cor'] === $cor) $escolhida = $c;
        $u .= '&variacao=' . $escolhida['sku'];
    }
    return $u;
}

/**
 * Cores à venda de uma versão: [{cor, sku, preco}].
 * "cores" = "Cor:código ..." (código da variação na Tray). Preço = preço da versão nas cores base,
 * mais o acréscimo nas demais — ou o valor próprio da cor em "coresExtra" (vindo da loja).
 * Cores marcadas como indisponíveis em "coresExtra" ficam de fora.
 */
function cores_variante(array $v): array
{
    if (empty($v['cores'])) return [];
    $base = catalogo()['coresBase'];
    $extra = $v['coresExtra'] ?? [];
    $lista = [];
    foreach (explode(' ', trim($v['cores'])) as $par) {
        if (!str_contains($par, ':')) continue;
        [$cor, $sku] = explode(':', $par, 2);
        $info = $extra[$cor] ?? [];
        if (($info['disponivel'] ?? true) === false) continue;
        $preco = $v['preco'] === null ? null : (float)$v['preco'] + (in_array($cor, $base, true) ? 0 : ($v['acrescimo'] ?? 0));
        if (isset($info['preco'])) $preco = (float)$info['preco'];
        $lista[] = ['cor' => $cor, 'sku' => (int)$sku, 'preco' => $preco];
    }
    return $lista;
}

function linhas_produto(): array
{
    return ['Residencial' => 'Linha Residencial', 'Comercial' => 'Linha Comercial', 'Industrial' => 'Linha Industrial'];
}
