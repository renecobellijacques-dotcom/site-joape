(function(){
"use strict";

/* =====================================================================
   CONFIGURAÇÃO — edite aqui modelos, preços e contato
   Fichas técnicas e preços: lojajoape.com.br, consultados em 02/12/2026.
   preco: preço da versão nas cores base (Cinza e Preto).
   cores: "Cor:código" — código da variação (SKU) na Tray, sempre na tensão 220V.
   acrescimo: valor a mais nas demais cores (Amarelo, Azul, Branco...).
   idProd: código do produto na Tray (usado no link "adicionar ao carrinho").
   À vista (boleto/Pix) a loja dá descontoVista.
   disponivel:false = página da loja mostra "NÃO DISPONÍVEL".
   potenciaEstimada:true = a ficha não informa watts; valor calculado
   pela corrente (220 V × A × 0,85).
   ===================================================================== */
var CONFIG = {
  whatsapp: "5551992214082",
  loja: "https://www.lojajoape.com.br/",
  lojaCodigo: "mzp8ujvr", /* parâmetro ?loja= da Tray */
  coresBase: ["Cinza","Preto"],
  descontoVista: 0.05,
  parcelas: 10,
  dataPrecos: "02/12/2026",
  modelos: [
    { id:"bob", nome:"Joape BOB", linha:"Residencial", vazao:600, area:20, alcance:4, ruido:60, potencia:132, potenciaEstimada:false,
      variantes:[
        {nome:"BOB — reservatório 7 L (portátil)", agua:"reservatorio", litros:7, preco:1499, disponivel:false, idProd:5, url:"climatizador-joape-bob"},
        {nome:"BOB RH — rede hidráulica", agua:"rede", preco:1699, disponivel:false, idProd:7, url:"climatizador-joape-bob-hr"}]},
    { id:"bobsuper", nome:"Joape BOB Super", linha:"Residencial", vazao:1700, area:30, alcance:6, ruido:65, potencia:148, potenciaEstimada:false,
      variantes:[
        {nome:"BOB Super — reservatório 7 L (portátil)", agua:"reservatorio", litros:7, preco:1899, disponivel:false, idProd:3, url:"climatizador-joape-bob-super"},
        {nome:"BOB Super RH — rede hidráulica", agua:"rede", preco:1999, disponivel:false, idProd:1, url:"climatizador-joape-bob-super-hr"}]},
    { id:"cassino", nome:"Joape Cassino", linha:"Comercial", vazao:2760, area:50, alcance:10, ruido:66, potencia:160, potenciaEstimada:false,
      variantes:[
        {nome:"Cassino — rede hidráulica", agua:"rede", preco:2799, idProd:9, acrescimo:100, url:"climatizador-joape-cassino",
         cores:"Cinza:63 Preto:67 Amarelo:57 Azul:59 Branco:61 Laranja:65 Verde:69 Vermelho:71"},
        {nome:"Cassino com pedestal 70 L", agua:"reservatorio", litros:70, preco:3799, idProd:151, url:"linha-comercial/climatizador-joape-cassino-pedestal-70-litros"},
        {nome:"Cassino com pedestal 80 L", agua:"reservatorio", litros:80, preco:4299, idProd:11, acrescimo:200, url:"climatizador-joape-cassino-pedestal-80",
         cores:"Cinza:95 Preto:99 Amarelo:89 Azul:91 Branco:93 Verde:101 Vermelho:103"},
        {nome:"Cassino com pedestal 100 L", agua:"reservatorio", litros:100, preco:4299, idProd:13, acrescimo:200, url:"climatizador-joape-cassino-pedestal-100",
         cores:"Cinza:129 Preto:131 Amarelo:123 Azul:125 Branco:127 Laranja:105 Verde:133 Vermelho:135"}]},
    { id:"jurere", nome:"Joape Jurerê", linha:"Industrial", vazao:5780, area:100, alcance:15, ruido:71, potencia:410, potenciaEstimada:false,
      variantes:[
        {nome:"Jurerê — rede hidráulica", agua:"rede", preco:2999, idProd:33, acrescimo:100, url:"climatizador-joape-jurere",
         cores:"Cinza:395 Preto:399 Amarelo:389 Azul:391 Branco:393 Laranja:397 Verde:401 Vermelho:403"},
        {nome:"Jurerê com pedestal 80 L", agua:"reservatorio", litros:80, preco:4799, idProd:35, acrescimo:200, url:"climatizador-joape-jurere-pedestal-80",
         cores:"Cinza:427 Preto:429 Amarelo:421 Azul:423 Branco:425 Verde:431 Vermelho:433"},
        {nome:"Jurerê com pedestal 100 L", agua:"reservatorio", litros:100, preco:4799, idProd:37, acrescimo:200, url:"climatizador-joape-jurere-pedestal-100",
         cores:"Cinza:457 Preto:459 Amarelo:451 Azul:453 Branco:455 Laranja:465 Verde:461 Vermelho:463"}]},
    { id:"copacabana", nome:"Joape Copacabana", linha:"Comercial", vazao:10000, area:100, alcance:18, ruido:65, potencia:200, potenciaEstimada:false,
      variantes:[
        {nome:"Copacabana — rede hidráulica", agua:"rede", preco:4199, idProd:15, acrescimo:100, url:"climatizador-joape-copacabana",
         cores:"Cinza:159 Preto:161 Amarelo:153 Azul:155 Branco:157 Verde:163 Vermelho:165"},
        {nome:"Copacabana com pedestal 70 L (cinza)", agua:"reservatorio", litros:70, preco:5299, idProd:149, url:"linha-comercial/climatizador-joape-copacabana-pedestal-70-litros-cinza"},
        {nome:"Copacabana com pedestal 80 L", agua:"reservatorio", litros:80, preco:5799, idProd:17, acrescimo:200, url:"climatizador-joape-copacabana-pedestal-80",
         cores:"Cinza:189 Preto:193 Amarelo:183 Azul:185 Branco:187 Laranja:191 Verde:195 Vermelho:197"},
        {nome:"Copacabana com pedestal 100 L", agua:"reservatorio", litros:100, preco:5799, idProd:19, acrescimo:200, url:"climatizador-joape-copacabana-pedestal-100",
         cores:"Cinza:221 Preto:225 Amarelo:215 Azul:217 Branco:219 Laranja:223 Verde:227 Vermelho:229"}]},
    { id:"guaruja", nome:"Joape Guarujá", linha:"Industrial", vazao:12000, area:150, alcance:20, ruido:67, potencia:393, potenciaEstimada:true,
      variantes:[
        {nome:"Guarujá — rede hidráulica", agua:"rede", preco:4199, idProd:21, acrescimo:100, url:"climatizador-joape-guaruja",
         cores:"Cinza:253 Preto:257 Amarelo:247 Azul:249 Branco:251 Laranja:255 Verde:259 Vermelho:261"},
        {nome:"Guarujá inclinado — rede hidráulica", agua:"rede", preco:5299, idProd:145, url:"climatizador-evaporativo/linha-industrial/climatizador-joape-guaruja-inclinado"},
        {nome:"Guarujá com pedestal 80 L", agua:"reservatorio", litros:80, preco:5799, idProd:23, acrescimo:200, url:"climatizador-joape-guaruja-pedestal-80",
         cores:"Cinza:285 Preto:289 Amarelo:279 Azul:281 Branco:283 Laranja:287 Verde:291 Vermelho:293"},
        {nome:"Guarujá com pedestal 100 L", agua:"reservatorio", litros:100, preco:5799, idProd:25, acrescimo:200, url:"climatizador-joape-guaruja-pedestal-100",
         cores:"Cinza:317 Preto:321 Amarelo:311 Azul:313 Branco:315 Laranja:319 Verde:323 Vermelho:325"}]},
    { id:"fortaleza", nome:"Joape Fortaleza", linha:"Industrial", vazao:18000, area:200, alcance:25, ruido:77, potencia:711, potenciaEstimada:true,
      variantes:[
        {nome:"Fortaleza — rede hidráulica", agua:"rede", preco:4699, idProd:27, acrescimo:100, url:"climatizador-joape-fortaleza",
         cores:"Cinza:333 Preto:335 Amarelo:327 Azul:329 Branco:331 Laranja:601 Verde:337 Vermelho:339"},
        {nome:"Fortaleza inclinado — rede hidráulica", agua:"rede", preco:5699, idProd:143, url:"climatizador-evaporativo/linha-industrial/climatizador-joape-fortaleza-inclinado"},
        {nome:"Fortaleza com pedestal 80 L", agua:"reservatorio", litros:80, preco:6399, idProd:29, acrescimo:200, url:"climatizador-joape-fortaleza-pedestal-80",
         cores:"Cinza:349 Preto:351 Amarelo:343 Azul:345 Branco:347 Laranja:341 Verde:353 Vermelho:355"},
        {nome:"Fortaleza com pedestal 100 L", agua:"reservatorio", litros:100, preco:6399, idProd:31, acrescimo:200, url:"climatizador-joape-fortaleza-pedestal-100",
         cores:"Cinza:365 Preto:367 Amarelo:359 Azul:361 Branco:363 Laranja:357 Verde:369 Vermelho:371"}]},
    { id:"ciclone", nome:"Joape Ciclone", linha:"Industrial", vazao:22000, area:300, alcance:40, ruido:86, potencia:991, potenciaEstimada:true,
      variantes:[
        {nome:"Ciclone — rede hidráulica", agua:"rede", preco:8999, idProd:147, acrescimo:0, url:"linha-comercial/climatizador-joape-ciclone",
         cores:"Cinza:597 Preto:599"}]}
  ],
  /* fator: multiplica a área necessária; ruidoMax: limite de ruído (dB) aceitável */
  ambientes: [
    {id:"residencial", nome:"Residência (quarto, sala, varanda fechada)", fator:1.0, ruidoMax:66},
    {id:"escritorio",  nome:"Escritório, consultório ou sala de aula",   fator:1.0, ruidoMax:67},
    {id:"loja",        nome:"Loja, mercado ou showroom",                 fator:1.1, ruidoMax:72},
    {id:"restaurante", nome:"Restaurante, bar ou salão de festas",       fator:1.2, ruidoMax:72},
    {id:"academia",    nome:"Academia, quadra ou igreja",                fator:1.25, ruidoMax:77},
    {id:"cozinha",     nome:"Cozinha industrial, padaria ou lavanderia", fator:1.5, ruidoMax:86},
    {id:"galpao",      nome:"Galpão, depósito ou oficina",               fator:1.1, ruidoMax:999},
    {id:"industria",   nome:"Indústria com fornos ou máquinas quentes",  fator:1.5, ruidoMax:999},
    {id:"agro",        nome:"Aviário, granja, estábulo ou estufa",       fator:1.3, ruidoMax:999},
    {id:"externo",     nome:"Área aberta ou semiaberta (eventos, pátio)", fator:1.4, ruidoMax:999}
  ],
  clima: {
    seco:     {nome:"seco",     fator:1.0,  reducao:"8 a 10 °C"},
    moderado: {nome:"moderado", fator:1.1,  reducao:"5 a 7 °C"},
    umido:    {nome:"úmido",    fator:1.25, reducao:"2 a 4 °C"}
  },
  limites: { maxUnidades:40, superdimensionado:3.5, economiaMax:0.80 },
  /* pé-direito de referência (m) usado na abrangência de cada linha */
  peDireitoRef: { Residencial:2.8, Comercial:3.5, Industrial:6 },
  /* ambientes onde não faz sentido comparar com ar-condicionado */
  semComparacaoAC: ["galpao","industria","agro","externo"],
  /* Residência e escritório perguntam se o uso é interno ou externo; no uso indicado só entram estes modelos */
  usoBob: { ambientes:["residencial","escritorio"], uso:"interno", modelos:["bob","bobsuper"] }
};

/* No site, os produtos e preços vêm de dados/produtos.json (mesmo cadastro do catálogo) */
if (typeof window !== "undefined" && window.JOAPE_CALC) {
  for (var k in window.JOAPE_CALC) if (Object.prototype.hasOwnProperty.call(window.JOAPE_CALC, k)) CONFIG[k] = window.JOAPE_CALC[k];
}

var MOTIVOS = {
  ruido:"mais ruidoso que o recomendado para este tipo de ambiente",
  grande:"superdimensionado para este ambiente",
  muitos:"exigiria mais de "+CONFIG.limites.maxUnidades+" aparelhos",
  agua:"não tem versão com o abastecimento de água escolhido",
  indisponivel:"indisponível na loja no momento"
};

/* =====================================================================
   CÁLCULO (funções puras, sem acesso à página)
   e.direcao: "maior" (ar sopra ao longo da maior dimensão) ou "menor"
   ===================================================================== */
function calcularModelo(m, e, base, cfg){
  var fAltura = Math.max(1, e.altura / cfg.peDireitoRef[m.linha]);
  var areaModelo = base.areaEquivalente * fAltura;
  var nArea = Math.ceil(areaModelo / m.area - 1e-9);
  var fileiras = Math.ceil(base.comprimentoJato / m.alcance - 1e-9);
  var larguraJato = 2 * m.area / m.alcance;
  var porFileira = Math.ceil(base.larguraJato / larguraJato - 1e-9);
  var nGeo = fileiras * porFileira;
  var n = Math.max(nArea, nGeo, 1);
  var folga = (n * m.area) / areaModelo;
  var variantesAgua = m.variantes.filter(function(v){ return e.agua==="indiferente" || v.agua===e.agua; });
  var variantes = variantesAgua.filter(function(v){ return v.disponivel!==false; });
  var amb = base.ambiente;
  var excluido = null;
  if(!variantesAgua.length) excluido = "agua";
  else if(!variantes.length) excluido = "indisponivel";
  else if(m.ruido > amb.ruidoMax) excluido = "ruido";
  else if(n > cfg.limites.maxUnidades) excluido = "muitos";
  else if(n === 1 && folga > cfg.limites.superdimensionado) excluido = "grande";
  var precos = variantes.map(function(v){return v.preco;}).filter(function(p){return p!=null;});
  var menorPreco = precos.length ? Math.min.apply(null, precos) : null;
  return {
    modelo:m, n:n, nArea:nArea, nGeo:nGeo, fileiras:fileiras, porFileira:porFileira,
    fAltura:fAltura, areaModelo:areaModelo, folga:folga,
    motivoQtd: nGeo > nArea ? "alcance" : "area",
    variantes: variantes.length ? variantes : variantesAgua.length ? variantesAgua : m.variantes,
    excluido:excluido, menorPreco:menorPreco, total: menorPreco!=null ? menorPreco*n : null,
    pontuacao: n + 1.5 * (folga - 1)
  };
}

function calcular(e, cfg){
  var amb = cfg.ambientes.filter(function(a){return a.id===e.tipo;})[0];
  var cli = cfg.clima[e.clima];
  var area = e.area;
  var l1 = e.largura, l2 = e.comprimento;
  if(!l1 || !l2){ l1 = l2 = Math.sqrt(area); }
  var maior = Math.max(l1, l2), menor = Math.min(l1, l2);
  var direcao = e.direcao === "menor" ? "menor" : "maior";
  var fTelhado = e.telhado ? 1.15 : 1;
  var fOcup = e.ocupacao ? 1.1 : 1;
  var fator = amb.fator * cli.fator * fTelhado * fOcup;
  var base = {
    ambiente:amb, clima:cli, area:area, volume:area*e.altura, maior:maior, menor:menor, direcao:direcao,
    comprimentoJato: direcao==="maior" ? maior : menor,
    larguraJato:     direcao==="maior" ? menor : maior,
    fator:fator, areaEquivalente: area*fator
  };
  var ub = cfg.usoBob || {ambientes:[], uso:"", modelos:[]};
  base.uso = ub.ambientes.indexOf(e.tipo) >= 0 ? e.uso : null;
  base.soBob = base.uso !== null && base.uso === ub.uso;
  var modelos = base.soBob ? cfg.modelos.filter(function(m){ return ub.modelos.indexOf(m.id) >= 0; }) : cfg.modelos;
  var todos = modelos.map(function(m){ return calcularModelo(m, e, base, cfg); });
  // Ordem: menor custo total (penalizando excesso de capacidade); empate (até 8%) → menos aparelhos
  var custoAjustado = function(c){ return c.total==null ? Infinity : c.total * (1 + 0.1*Math.max(0, c.folga-1.5)); };
  var ordena = function(a,b){
    var ca = custoAjustado(a), cb = custoAjustado(b);
    if(isFinite(ca) && isFinite(cb) && Math.abs(ca-cb) <= 0.08*Math.min(ca,cb)) return a.n-b.n || ca-cb;
    if(ca!==cb) return ca-cb;
    return a.pontuacao-b.pontuacao;
  };
  var validos = todos.filter(function(c){return !c.excluido;}).sort(ordena);
  // Sem opção ideal: aceita modelos maiores que o necessário (ex.: ambientes muito pequenos)
  var folgaAceita = false;
  if(!validos.length){
    validos = todos.filter(function(c){return c.excluido==="grande";}).sort(function(a,b){return a.folga-b.folga;});
    folgaAceita = validos.length > 0;
  }
  base.todos = todos;
  base.recomendacoes = validos.slice(0,3);
  base.folgaAceita = folgaAceita;
  base.projetoEspecial = !validos.length && todos.some(function(c){return c.excluido==="muitos";});
  // Uso interno sem modelo BOB à venda: mostra os BOB assim mesmo (marcados como indisponíveis)
  if(base.soBob && !validos.length) base.recomendacoes = todos.slice().sort(function(a,b){return a.pontuacao-b.pontuacao;}).slice(0,3);
  return base;
}

function custos(m, qtd, e, area, cfg){
  var fAltura = Math.max(1, e.altura / 3);
  var kwhMes = qtd * m.potencia / 1000 * e.horas * e.dias;
  var custoMes = kwhMes * e.tarifa;
  // Ar-condicionado equivalente (comparação teórica): 700 BTU/h por m², COP 3,2
  var btu = area * 700 * fAltura;
  var custoAC = btu * 0.000293 / 3.2 * e.horas * e.dias * e.tarifa;
  var aguaUn = Math.max(0.7, 0.6 * m.vazao / 1000);
  return {kwhMes:kwhMes, custoMes:custoMes, btu:btu, custoAC:custoAC,
          comparaAC: cfg.semComparacaoAC.indexOf(e.tipo) < 0 && e.uso!=="externo",
          economia: custoAC>0 ? Math.min(cfg.limites.economiaMax, 1 - custoMes/custoAC) : 0,
          aguaHora:aguaUn*qtd, aguaDia:aguaUn*qtd*e.horas, aguaPorUnidade:aguaUn};
}

/* expõe para testes automatizados */
if(typeof window!=="undefined"){ window.JoapeCalc = {calcular:calcular, custos:custos, CONFIG:CONFIG}; }
if(typeof document==="undefined") return;

/* =====================================================================
   INTERFACE
   ===================================================================== */
var $ = function(id){return document.getElementById(id);};
var brl = function(v){return v.toLocaleString("pt-BR",{style:"currency",currency:"BRL"});};
var num = function(v,d){return v.toLocaleString("pt-BR",{maximumFractionDigits:d==null?0:d});};
var esc = function(s){return String(s).replace(/[&<>"']/g,function(c){return {"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c];});};

CONFIG.ambientes.forEach(function(a){
  var o = document.createElement("option"); o.value=a.id; o.textContent=a.nome; $("jc-tipo").appendChild(o);
});
/* Uso interno ou externo: só para os tipos de ambiente configurados (residência, escritório) */
function pedeUso(){ return ((CONFIG.usoBob||{}).ambientes||[]).indexOf($("jc-tipo").value) >= 0; }
function atualizarUso(){ $("jc-bloco-uso").hidden = !pedeUso(); }
$("jc-tipo").addEventListener("change", atualizarUso);
atualizarUso();

var modo = "medidas";
function setModo(m){
  modo = m;
  $("jc-modo-medidas").setAttribute("aria-pressed", m==="medidas");
  $("jc-modo-area").setAttribute("aria-pressed", m==="area");
  $("jc-bloco-medidas").hidden = m!=="medidas";
  $("jc-bloco-area").hidden = m!=="area";
}
$("jc-modo-medidas").onclick = function(){ $("jc-altura").value=$("jc-altura2").value; setModo("medidas"); };
$("jc-modo-area").onclick = function(){ $("jc-altura2").value=$("jc-altura").value; setModo("area"); };
$("jc-form").addEventListener("keydown", function(ev){
  if(ev.key==="Enter" && ev.target.tagName==="INPUT"){ ev.preventDefault(); executar(); }
});
$("jc-calcular").addEventListener("click", executar);

function lerNum(id){ var v = parseFloat(String($(id).value).replace(",", ".")); return isFinite(v) ? v : NaN; }

/* Estado da tela de resultado */
var S = { e:null, r:null, modeloId:null, varIdx:{}, qtd:{}, cor:{}, disposicao:"uma" };

function executar(){
  $("jc-erro").textContent = "";
  var e = {
    tipo:$("jc-tipo").value, clima:$("jc-clima").value, agua:$("jc-agua").value,
    uso: pedeUso() ? $("jc-uso").value : "interno",
    telhado:$("jc-telhado").checked, ocupacao:$("jc-ocupacao").checked,
    horas:lerNum("jc-horas")||8, dias:lerNum("jc-dias")||22, tarifa:lerNum("jc-tarifa")||0.85,
    direcao:"maior"
  };
  if(modo==="medidas"){
    e.largura = lerNum("jc-largura"); e.comprimento = lerNum("jc-comprimento"); e.altura = lerNum("jc-altura");
    if(!(e.largura>0) || !(e.comprimento>0)){ $("jc-erro").textContent="Informe a largura e o comprimento do ambiente."; return; }
    e.area = e.largura * e.comprimento;
  } else {
    e.area = lerNum("jc-area"); e.altura = lerNum("jc-altura2");
    if(!(e.area>0)){ $("jc-erro").textContent="Informe a área do ambiente em m²."; return; }
  }
  if(!(e.altura>=2 && e.altura<=20)){ $("jc-erro").textContent="O pé-direito deve estar entre 2 e 20 metros."; return; }
  if(e.area > 50000){ $("jc-erro").textContent="Para áreas acima de 50.000 m², fale com nossa equipe comercial."; return; }

  S = { e:e, r:calcular(e, CONFIG), modeloId:null, varIdx:{}, qtd:{}, cor:{}, disposicao:"uma" };
  S.modeloId = S.r.recomendacoes.length ? S.r.recomendacoes[0].modelo.id : null;
  renderizar();
  if(window.innerWidth < 820) $("jc-resultado").scrollIntoView({behavior:"smooth"});
}

function cand(id){ return S.r.todos.filter(function(c){return c.modelo.id===id;})[0]; }
function qtdDe(c){ return S.qtd[c.modelo.id] || c.n; }
function varDe(c){
  var i = S.varIdx[c.modelo.id];
  if(i==null){ // versão mais barata disponível
    i = 0; c.variantes.forEach(function(v,j){ var b=c.variantes[i]; if(v.preco!=null && (b.preco==null || v.preco<b.preco)) i=j; });
    S.varIdx[c.modelo.id] = i;
  }
  return c.variantes[i];
}
function urlLoja(v){ return CONFIG.loja + v.url; }
/* Lista de cores da versão: [{cor, sku, preco}] */
function coresDe(v){
  if(!v.cores) return [];
  var extra = v.coresExtra || {}, lista = [];
  v.cores.split(" ").forEach(function(par){
    var x = par.split(":"); if(x.length<2) return;
    var info = extra[x[0]] || {};
    if(info.disponivel===false) return;           // cor esgotada na loja
    var preco = v.preco==null ? null : v.preco + (CONFIG.coresBase.indexOf(x[0])>=0 ? 0 : (v.acrescimo||0));
    if(info.preco!=null) preco = info.preco;       // preço próprio da cor (veio da loja)
    lista.push({cor:x[0], sku:+x[1], preco:preco});
  });
  return lista;
}

function corDe(c){
  var lista = coresDe(varDe(c)); if(!lista.length) return null;
  var nome = S.cor[c.modelo.id];
  return lista.filter(function(x){return x.cor===nome;})[0] || lista[0];
}
function precoUnit(c){ var v = varDe(c), cor = corDe(c); return cor ? cor.preco : v.preco; }
/* Link da Tray que já inclui o produto no carrinho, na quantidade e cor escolhidas */
function urlCarrinho(c){
  var v = varDe(c), cor = corDe(c);
  if(v.disponivel===false || !v.idProd) return null;
  if(v.cores && !cor) return null;            // todas as cores esgotadas
  return CONFIG.loja+"loja/cartService.php?loja="+CONFIG.lojaCodigo+"&acao=incluir&IdProd="+v.idProd+
    "&quant="+qtdDe(c)+(cor ? "&variacao="+cor.sku : "");
}

function textoMotivo(c){
  var m = c.modelo, r = S.r, partes = [];
  if(c.n===1){
    partes.push("Um único "+m.nome+" atende a área (cobre até "+m.area+" m², alcance de "+m.alcance+" m).");
  } else if(c.motivoQtd==="alcance"){
    partes.push("A quantidade foi definida pelo formato do ambiente: com "+num(r.comprimentoJato,1)+" m na direção do jato e "+m.alcance+" m de alcance, são necessárias "+c.fileiras+" fileira(s) de "+c.porFileira+" aparelho(s).");
  } else {
    partes.push("A quantidade foi definida pela carga térmica: o ambiente equivale a "+num(c.areaModelo)+" m² de climatização"+(c.fAltura>1?" (considerando o pé-direito de "+num(S.e.altura,1)+" m)":"")+", e cada "+m.nome+" cobre até "+m.area+" m².");
  }
  partes.push("Cerca de "+num(c.n*m.vazao/r.volume)+" renovações de ar por hora.");
  return partes.join(" ");
}

function cardModelo(c, rotulo){
  var m = c.modelo, id = m.id, sel = S.modeloId===id;
  var opts = c.variantes.map(function(v,j){
    var p = v.disponivel===false ? " — indisponível" : (v.preco!=null ? " — "+brl(v.preco) : " — sob consulta");
    return '<option value="'+j+'"'+(j===S.varIdx[id]?' selected':'')+'>'+esc(v.nome)+p+'</option>';
  }).join("");
  var selos = '<span class="jc-selo'+(rotulo==="MAIS INDICADO"?'':' jc-alt')+'">'+rotulo+'</span>';
  if(c.excluido && !(S.r.folgaAceita && c.excluido==="grande")) selos += '<span class="jc-selo jc-ind">'+(c.excluido==="indisponivel"?"INDISPONÍVEL":"FORA DO IDEAL")+'</span>';
  var q = qtdDe(c);
  return '<div class="jc-modelo'+(sel?' jc-sel':'')+'" data-id="'+id+'">'+
    '<div class="jc-selos">'+selos+'</div>'+
    '<div class="jc-mod-cab"><h4>'+esc(m.nome)+' <small style="font-weight:400;color:var(--jc-suave)">· linha '+m.linha+'</small></h4>'+
    '<span class="jc-qtd">'+c.n+'×</span></div>'+
    '<div class="jc-specs"><span>Cobre até '+m.area+' m²</span><span>Alcance '+m.alcance+' m</span><span>'+num(m.vazao)+' m³/h</span><span>'+m.ruido+' dB</span></div>'+
    '<div class="jc-variante">'+
      '<div><label class="jc-mini" for="jc-var-'+id+'">Versão</label><select id="jc-var-'+id+'" data-acao="variante" data-id="'+id+'">'+opts+'</select></div>'+
      '<div id="jc-corbox-'+id+'"><label class="jc-mini" for="jc-cor-'+id+'">Cor</label><select id="jc-cor-'+id+'" data-acao="cor" data-id="'+id+'"></select></div>'+
      '<div><label class="jc-mini" for="jc-q-'+id+'">Quantidade</label><input type="number" min="1" max="99" id="jc-q-'+id+'" data-acao="qtd" data-id="'+id+'" value="'+q+'"></div>'+
      '<div class="jc-preco" id="jc-preco-'+id+'"></div>'+
    '</div>'+
    '<div id="jc-qaviso-'+id+'"></div>'+
    (c.excluido && !(S.r.folgaAceita && c.excluido==="grande") ? '<div class="jc-aviso">Este modelo está '+MOTIVOS[c.excluido]+'.</div>' : '')+
    '<p class="jc-motivo">'+textoMotivo(c)+'</p>'+
    '<div class="jc-acoes-mod">'+
      '<button type="button" class="jc-btn jc-btn-escolher" data-acao="escolher" data-id="'+id+'" aria-pressed="'+sel+'">'+(sel?'✓ Modelo escolhido':'Escolher este modelo')+'</button>'+
      '<a class="jc-btn jc-btn-carrinho" id="jc-cart-'+id+'" target="_blank" rel="noopener"></a>'+
      '<a class="jc-btn jc-btn-sec" id="jc-link-'+id+'" target="_blank" rel="noopener">Ver na loja</a>'+
    '</div>'+
  '</div>';
}

function renderizar(){
  var e = S.e, r = S.r, out = [];
  out.push('<h3>Resultado para o seu ambiente</h3>');
  out.push('<div class="jc-resumo">'+
    kpi(num(r.area)+" m²","área")+kpi(num(r.volume)+" m³","volume de ar")+
    kpi(num(r.areaEquivalente)+" m²","área equivalente*")+kpi(r.clima.reducao,"redução de temp. esperada")+'</div>');

  if(!r.recomendacoes.length && !r.soBob){
    out.push('<div class="jc-aviso">'+(r.projetoEspecial
      ? '<b>Seu ambiente pede um projeto sob medida.</b> Pelo tamanho, seriam necessários mais de '+CONFIG.limites.maxUnidades+' aparelhos. Nossa engenharia dimensiona a melhor solução, incluindo exaustão e distribuição do ar.'
      : 'Não encontramos um modelo disponível que se encaixe nesses critérios. Tente mudar a opção de abastecimento de água, escolha um modelo abaixo ou fale com um consultor.')+'</div>');
  }
  if(r.soBob){
    var algumBob = r.todos.some(function(c){return c.excluido!=="indisponivel";});
    out.push('<div class="jc-info"><b>Uso interno:</b> para ambientes internos indicamos apenas a linha BOB.'+
      (algumBob ? '' : ' No momento os modelos BOB estão indisponíveis na loja — fale com um consultor para saber da reposição.')+'</div>');
  }
  if(r.folgaAceita && !r.soBob) out.push('<div class="jc-info">Os modelos BOB, indicados para ambientes pequenos, estão indisponíveis na loja no momento. Mostramos o menor modelo disponível, que atende o ambiente com folga.</div>');

  // Cartões: recomendações + escolha manual (se não estiver entre elas)
  var ids = r.recomendacoes.map(function(c){return c.modelo.id;});
  r.recomendacoes.forEach(function(c,i){ out.push(cardModelo(c, i===0?"MAIS INDICADO":"ALTERNATIVA")); });
  if(S.modeloId && ids.indexOf(S.modeloId) < 0) out.push(cardModelo(cand(S.modeloId), "SUA ESCOLHA"));

  // Escolher qualquer outro modelo
  out.push('<div class="jc-outro"><label for="jc-outro-modelo" class="jc-mini">Prefere outro modelo? Escolha na lista:</label><select id="jc-outro-modelo" data-acao="outro">'+
    '<option value="">Ver todos os modelos…</option>'+
    r.todos.map(function(c){
      var nota = c.excluido && !(r.folgaAceita && c.excluido==="grande") ? " ("+MOTIVOS[c.excluido]+")" : "";
      return '<option value="'+c.modelo.id+'"'+(c.modelo.id===S.modeloId?' selected':'')+'>'+esc(c.modelo.nome)+" — "+c.n+" un."+nota+'</option>';
    }).join("")+'</select></div>');

  out.push('<div id="jc-detalhe"></div>');
  out.push('<p class="jc-rodape">* Área equivalente: área ajustada por tipo de uso, clima, telhado e ocupação. Resultado estimado com base nas fichas técnicas dos produtos Joape. Preços da lojajoape.com.br em '+CONFIG.dataPrecos+', sujeitos a alteração. Para o projeto final, confirme com a equipe técnica Joape.</p>');

  $("jc-resultado").innerHTML = out.join("");
  $("jc-data-impressao").textContent = new Date().toLocaleDateString("pt-BR");

  r.todos.forEach(function(c){ if($("jc-var-"+c.modelo.id)){ varDe(c); $("jc-var-"+c.modelo.id).value = S.varIdx[c.modelo.id]; atualizarCard(c); } });
  renderizarDetalhe();
}

function atualizarCard(c){
  var id = c.modelo.id, v = varDe(c), q = qtdDe(c);
  var el = $("jc-preco-"+id); if(!el) return;
  // cores da versão escolhida
  var lista = coresDe(v), selCor = $("jc-cor-"+id), cor = corDe(c);
  $("jc-corbox-"+id).hidden = !lista.length;
  selCor.innerHTML = lista.map(function(x){
    return '<option value="'+esc(x.cor)+'"'+(cor && x.cor===cor.cor?' selected':'')+'>'+esc(x.cor)+(x.preco>v.preco?' (+'+brl(x.preco-v.preco)+')':'')+'</option>';
  }).join("");
  var pu = precoUnit(c);
  if(v.disponivel===false) el.innerHTML = 'Indisponível<small>avise-me na loja</small>';
  else if(pu==null) el.innerHTML = 'Sob consulta<small>'+q+' unidade(s)</small>';
  else {
    var tot = pu*q;
    el.innerHTML = brl(tot)+'<small>'+q+' × '+brl(pu)+'</small><small>ou '+brl(tot*(1-CONFIG.descontoVista))+' à vista (boleto/Pix)</small>';
  }
  var uc = urlCarrinho(c), bc = $("jc-cart-"+id);
  bc.hidden = !uc;
  if(uc){ bc.href = uc; bc.textContent = "🛒 Colocar "+q+" no carrinho"; }
  $("jc-link-"+id).href = urlLoja(v);
  $("jc-link-"+id).textContent = v.disponivel===false ? "Avise-me na loja" : "Ver na loja";
  $("jc-qaviso-"+id).innerHTML = q < c.n ? '<div class="jc-aviso">Com '+q+' aparelho(s), o ambiente ficará abaixo do recomendado ('+c.n+').</div>' : "";
}

/* Planta, custos e botões finais do modelo escolhido */
function renderizarDetalhe(){
  var e = S.e, r = S.r, out = [];
  if(!S.modeloId){
    out.push('<div class="jc-final"><a class="jc-btn jc-btn-zap" target="_blank" rel="noopener" href="'+linkZap(null)+'">Falar com um consultor no WhatsApp</a></div>');
    $("jc-detalhe").innerHTML = out.join(""); return;
  }
  var c = cand(S.modeloId), m = c.modelo, q = qtdDe(c), v = varDe(c);
  var k = custos(m, q, e, r.area, CONFIG);

  out.push('<div class="jc-secao jc-planta"><h3>Sugestão de posicionamento — '+q+'× '+esc(m.nome)+'</h3>'+
    '<div class="jc-controles">'+
      '<div><span class="jc-mini" style="display:block;margin-bottom:4px">Direção do ar</span><div class="jc-seg" role="group">'+
        seg("direcao","maior","Ao longo do comprimento", r.direcao==="maior")+seg("direcao","menor","Ao longo da largura", r.direcao==="menor")+'</div></div>'+
      '<div><span class="jc-mini" style="display:block;margin-bottom:4px">Instalação</span><div class="jc-seg" role="group">'+
        seg("disposicao","uma","Em uma parede", S.disposicao==="uma")+seg("disposicao","opostas","Paredes opostas", S.disposicao==="opostas")+'</div></div>'+
    '</div>'+
    planta(r, c, q)+
    '<p class="jc-legenda">'+textoPlanta(r, c, q)+'</p></div>');

  out.push('<div class="jc-secao"><h3>Custo de operação estimado</h3>'+
    '<table class="jc-tabela"><tbody>'+
    '<tr><td>Consumo de energia</td><td>'+num(k.kwhMes)+' kWh/mês'+(m.potenciaEstimada?' *':'')+'</td></tr>'+
    '<tr><td>Custo de energia</td><td><b>'+brl(k.custoMes)+'/mês</b></td></tr>'+
    (k.comparaAC ?
      '<tr><td>Ar-condicionado equivalente (≈ '+num(Math.round(k.btu/1000)*1000)+' BTU/h)</td><td>'+brl(k.custoAC)+'/mês</td></tr>'+
      '<tr><td>Economia estimada de energia</td><td><b style="color:var(--jc-ok)">até '+num(k.economia*100)+'%</b></td></tr>' : '')+
    '<tr><td>Consumo de água</td><td>≈ '+num(k.aguaHora,1)+' L/h ('+num(k.aguaDia)+' L/dia)</td></tr>'+
    (v.agua==="reservatorio" && v.litros ? '<tr><td>Autonomia do reservatório ('+v.litros+' L)</td><td>≈ '+num(v.litros/k.aguaPorUnidade,1)+' h por abastecimento</td></tr>' : '')+
    '</tbody></table>'+
    '<p class="jc-legenda">Base: '+e.horas+' h/dia, '+e.dias+' dias/mês, '+brl(e.tarifa)+'/kWh.'+
    (k.comparaAC?' Comparação com ar-condicionado é teórica (ambiente fechado, 700 BTU/h por m²); a economia exibida é limitada a 80%, conforme informado pela Joape.':'')+
    (m.potenciaEstimada?' * Consumo estimado a partir da corrente elétrica informada na ficha técnica.':'')+'</p></div>');

  if(q >= 10) out.push('<div class="jc-aviso"><b>Projeto de grande porte.</b> Para '+q+' aparelhos ou mais, recomendamos uma visita técnica da Joape para definir posicionamento, exaustão e ligações de água e energia.</div>');
  if(e.clima==="umido") out.push('<div class="jc-info">Em clima úmido, o climatizador funciona melhor com o ambiente bem ventilado (portas e janelas abertas). Por isso aumentamos a capacidade recomendada.</div>');
  if(e.tipo==="externo") out.push('<div class="jc-info">Em áreas abertas, o efeito é de conforto localizado. Direcione os aparelhos para onde as pessoas ficam.</div>');
  if(e.altura > 6) out.push('<div class="jc-info">Com pé-direito alto, prefira instalar os aparelhos a 3–4 m de altura, inclinados para a área ocupada. As versões "inclinado" do Guarujá e do Fortaleza são indicadas para isso.</div>');

  var uc = urlCarrinho(c), corSel = corDe(c);
  out.push('<div class="jc-final">'+
    (uc ? '<a class="jc-btn jc-btn-carrinho" target="_blank" rel="noopener" href="'+uc+'">🛒 Colocar '+q+'× '+esc(m.nome)+(corSel?' ('+esc(corSel.cor)+')':'')+' no carrinho</a>' : '')+
    '<a class="jc-btn jc-btn-zap" target="_blank" rel="noopener" href="'+linkZap(c)+'">Enviar resultado para um consultor</a>'+
    '<button type="button" class="jc-btn jc-btn-sec" data-acao="imprimir">Salvar em PDF / imprimir</button></div>');
  $("jc-detalhe").innerHTML = out.join("");
}

function seg(acao, valor, texto, ativo){
  return '<button type="button" data-acao="'+acao+'" data-valor="'+valor+'" aria-pressed="'+ativo+'">'+texto+'</button>';
}
function kpi(v,l){ return '<div class="jc-kpi"><b>'+v+'</b><span>'+l+'</span></div>'; }

/* Interações do resultado (delegação de eventos) */
$("jc-resultado").addEventListener("click", function(ev){
  var b = ev.target.closest("[data-acao]"); if(!b || b.tagName==="SELECT" || b.tagName==="INPUT") return;
  var a = b.getAttribute("data-acao");
  if(a==="escolher"){ S.modeloId = b.getAttribute("data-id"); renderizar(); }
  else if(a==="disposicao"){ S.disposicao = b.getAttribute("data-valor"); renderizarDetalhe(); }
  else if(a==="direcao"){
    S.e.direcao = b.getAttribute("data-valor");
    S.r = calcular(S.e, CONFIG); S.qtd = {}; // nova direção muda a quantidade recomendada
    renderizar();
  }
  else if(a==="imprimir"){ window.print(); }
});
$("jc-resultado").addEventListener("change", function(ev){
  var t = ev.target, a = t.getAttribute("data-acao"); if(!a) return;
  if(a==="outro" && t.value){ S.modeloId = t.value; renderizar(); }
  else if(a==="variante"){ var c = cand(t.getAttribute("data-id")); S.varIdx[c.modelo.id] = +t.value; atualizarCard(c); if(c.modelo.id===S.modeloId) renderizarDetalhe(); }
  else if(a==="cor"){ var c3 = cand(t.getAttribute("data-id")); S.cor[c3.modelo.id] = t.value; atualizarCard(c3); if(c3.modelo.id===S.modeloId) renderizarDetalhe(); }
  else if(a==="qtd"){ mudarQtd(t, true); }
});
/* Quantidade: atualiza enquanto digita, para não redesenhar a tela no meio de um clique */
$("jc-resultado").addEventListener("input", function(ev){
  if(ev.target.getAttribute("data-acao")==="qtd") mudarQtd(ev.target, false);
});
function mudarQtd(t, normalizar){
  var c = cand(t.getAttribute("data-id")), bruto = Math.round(+t.value);
  if(!(bruto >= 1)){ if(normalizar) t.value = qtdDe(c); return; }
  var v = Math.min(99, bruto);
  if(normalizar && String(v)!==t.value) t.value = v;
  if(v === qtdDe(c)) return;
  S.qtd[c.modelo.id] = v; atualizarCard(c);
  if(c.modelo.id===S.modeloId) renderizarDetalhe();
}

function linkZap(c){
  var e = S.e, r = S.r;
  var nome = $("jc-nome").value.trim(), cidade = $("jc-cidade").value.trim();
  var t = "Olá! Usei a calculadora de climatização do site Joape.\n";
  if(nome) t += "Nome: "+nome+"\n";
  if(cidade) t += "Cidade: "+cidade+"\n";
  t += "Ambiente: "+r.ambiente.nome+(r.uso?" — uso "+r.uso:"")+"\n";
  t += "Tamanho: "+(e.largura? num(e.largura,1)+" × "+num(e.comprimento,1)+" m ("+num(r.area)+" m²)" : num(r.area)+" m²")+", pé-direito "+num(e.altura,1)+" m\n";
  t += "Clima: "+r.clima.nome+(e.telhado?", telhado sem forro":"")+(e.ocupacao?", alta ocupação/calor":"")+"\n";
  if(c){
    var v = varDe(c), q = qtdDe(c), cor = corDe(c), pu = precoUnit(c);
    t += "Modelo escolhido: "+q+"× "+v.nome+(cor?", cor "+cor.cor:"")+(pu!=null && v.disponivel!==false?" (total "+brl(pu*q)+")":"")+"\n";
    t += "Instalação: ar "+(r.direcao==="maior"?"ao longo do comprimento":"ao longo da largura")+", "+(S.disposicao==="uma"?"em uma parede":"em paredes opostas")+"\n";
  }
  t += "Gostaria de um orçamento.";
  return "https://wa.me/"+CONFIG.whatsapp+"?text="+encodeURIComponent(t);
}

/* ---------- Planta baixa ilustrativa (SVG) ---------- */
function posicoes(r, c, q){
  // Coordenadas em metros. Eixo X = maior dimensão, Y = menor.
  var L = r.maior, W = r.menor, alongX = r.direcao==="maior";
  var D = alongX ? L : W, P = alongX ? W : L;
  var R = Math.max(1, Math.min(c.fileiras, q));
  var porF = Math.ceil(q / R), lista = [], cont = 0, seg_ = D / R;
  var opostas = S.disposicao==="opostas";
  for(var f=0; f<R; f++){
    var nesta = Math.min(porF, q - cont);
    for(var k=0; k<nesta; k++){
      var p = (k+0.5) * P / nesta;
      var sentido = 1, d = f*seg_;
      if(opostas){
        if(R===1){ if(k%2===1){ sentido=-1; d=D; } }
        else if(f >= Math.ceil(R/2)){ sentido=-1; d=(f+1)*seg_; }
      }
      lista.push(alongX ? {x:d, y:p, dx:sentido, dy:0} : {x:p, y:d, dx:0, dy:sentido});
      cont++;
    }
  }
  return lista;
}

function planta(r, c, q){
  var m = c.modelo, L = r.maior, W = r.menor;
  var Wpx = 600, Hmax = 320, pad = 34;
  var s_ = Math.min((Wpx-2*pad)/L, (Hmax-2*pad)/W);
  var w = L*s_, h = W*s_, H = h + 2*pad + 12, x0 = (Wpx-w)/2, y0 = pad;
  var alc = m.alcance*s_, meia = Math.max(6, Math.min((m.area/m.alcance)*s_, (r.direcao==="maior"?h:w)/2));
  var pos = posicoes(r, c, q);
  var o = ['<svg viewBox="0 0 '+Wpx+' '+H+'" role="img" aria-label="Planta ilustrativa com '+q+' aparelhos '+esc(m.nome)+'">'];
  o.push('<defs><clipPath id="jc-clip"><rect x="'+x0+'" y="'+y0+'" width="'+w+'" height="'+h+'"/></clipPath></defs>');
  o.push('<rect x="'+x0+'" y="'+y0+'" width="'+w+'" height="'+h+'" fill="#f3f8f6" stroke="#6b7677" stroke-width="2"/>');
  o.push('<g clip-path="url(#jc-clip)">');
  pos.forEach(function(p){
    var px = x0+p.x*s_, py = y0+p.y*s_, ex = px+p.dx*alc, ey = py+p.dy*alc;
    var pts = p.dx ? [px,py, ex,py-meia, ex,py+meia] : [px,py, px-meia,ey, px+meia,ey];
    o.push('<polygon points="'+pts.join(" ")+'" fill="#6cc3ad" fill-opacity=".25" stroke="#399989" stroke-opacity=".5"/>');
  });
  o.push('</g>');
  pos.forEach(function(p, i){
    var px = x0+p.x*s_, py = y0+p.y*s_;
    var cx = Math.min(Math.max(px, x0+9), x0+w-9), cy = Math.min(Math.max(py, y0+9), y0+h-9);
    o.push('<rect x="'+(cx-8)+'" y="'+(cy-8)+'" width="16" height="16" rx="3" fill="#2b7a6d"/>');
    o.push('<text x="'+cx+'" y="'+(cy+4)+'" text-anchor="middle" font-size="10" font-weight="700" fill="#fff">'+(i+1)+'</text>');
  });
  o.push('<text x="'+(x0+w/2)+'" y="'+(y0-12)+'" text-anchor="middle" font-size="13" fill="#3d4445">'+num(L,1)+' m</text>');
  o.push('<text x="'+(x0-12)+'" y="'+(y0+h/2)+'" text-anchor="middle" font-size="13" fill="#3d4445" transform="rotate(-90 '+(x0-12)+' '+(y0+h/2)+')">'+num(W,1)+' m</text>');
  o.push('<rect x="'+x0+'" y="'+(y0+h+14)+'" width="12" height="12" rx="2" fill="#2b7a6d"/><text x="'+(x0+18)+'" y="'+(y0+h+24)+'" font-size="12" fill="#6b7677">climatizador</text>');
  o.push('<rect x="'+(x0+110)+'" y="'+(y0+h+14)+'" width="12" height="12" fill="#6cc3ad" fill-opacity=".35" stroke="#399989"/><text x="'+(x0+128)+'" y="'+(y0+h+24)+'" font-size="12" fill="#6b7677">alcance do ar ('+m.alcance+' m)</text>');
  o.push('</svg>');
  return o.join("");
}

function textoPlanta(r, c, q){
  var m = c.modelo, D = r.comprimentoJato, R = Math.max(1, Math.min(c.fileiras, q));
  var t = "Desenho ilustrativo. ";
  if(S.disposicao==="opostas") t += "Aparelhos em paredes opostas, soprando um em direção ao outro. ";
  else t += "Aparelhos em uma parede, soprando ao longo de "+num(D,1)+" m. ";
  if(m.alcance < D && S.disposicao==="uma" && R>1) t += "Como o alcance ("+m.alcance+" m) é menor que a distância, há "+R+" fileiras: as internas ficam em colunas ou suportes no meio do ambiente. ";
  if(m.alcance < D && S.disposicao==="opostas" && R<=2) t += "Paredes opostas evitam instalar aparelhos no meio do ambiente. ";
  t += "Deixe portas ou janelas abertas do lado oposto ao fluxo para o ar circular.";
  return t;
}

})();
