/* Site Joape — interações das páginas públicas */
(function () {
  "use strict";
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  // Menu no celular
  var botao = $(".menu-botao"), menu = $("#menu-principal");
  if (botao && menu) botao.addEventListener("click", function () {
    var aberto = menu.classList.toggle("aberto");
    botao.setAttribute("aria-expanded", aberto);
  });

  // Carrossel de banners
  var car = $(".carrossel");
  if (car) {
    var itens = $$(".carrossel-item", car), pontos = $(".carrossel-pontos", car), atual = 0, timer;
    itens.forEach(function (_, i) {
      var b = document.createElement("button");
      b.type = "button"; b.setAttribute("role", "tab"); b.setAttribute("aria-label", "Banner " + (i + 1));
      b.addEventListener("click", function () { ir(i, true); });
      pontos.appendChild(b);
    });
    function ir(i, manual) {
      itens[atual].classList.remove("ativo"); itens[atual].setAttribute("aria-hidden", "true"); itens[atual].tabIndex = -1;
      atual = (i + itens.length) % itens.length;
      itens[atual].classList.add("ativo"); itens[atual].setAttribute("aria-hidden", "false"); itens[atual].removeAttribute("tabindex");
      $$("button", pontos).forEach(function (b, j) { b.setAttribute("aria-selected", j === atual); });
      if (manual) reiniciar();
    }
    function reiniciar() { clearInterval(timer); if (!matchMedia("(prefers-reduced-motion: reduce)").matches) timer = setInterval(function () { ir(atual + 1); }, 6000); }
    $(".anterior", car).addEventListener("click", function () { ir(atual - 1, true); });
    $(".proxima", car).addEventListener("click", function () { ir(atual + 1, true); });
    car.addEventListener("mouseenter", function () { clearInterval(timer); });
    car.addEventListener("mouseleave", reiniciar);
    ir(0); reiniciar();
  }

  // Busca no FAQ
  var fb = $(".faq-busca");
  if (fb) fb.addEventListener("input", function () {
    var t = fb.value.trim().toLowerCase();
    $$(".faq details").forEach(function (d) {
      var ok = !t || d.textContent.toLowerCase().indexOf(t) >= 0;
      d.hidden = !ok; if (t && ok) d.open = true;
    });
  });

  // Representantes por estado
  var rep = $("#rep-uf");
  if (rep) rep.addEventListener("change", function () {
    var out = $("#rep-resultado");
    if (!rep.value) { out.textContent = ""; return; }
    out.innerHTML = '<a href="tel:+55' + rep.value.replace(/\D/g, "") + '">' + rep.value + "</a>";
  });

  // Filtros do catálogo
  var grade = $("#grade-produtos");
  if (grade) {
    function filtrar(f) {
      $$(".filtros button").forEach(function (b) { b.classList.toggle("ativo", b.dataset.filtro === f); });
      $$(".card-produto", grade).forEach(function (c) {
        var p = f.split(":");
        c.hidden = f !== "todos" && !(p[0] === "linha" ? c.dataset.linha === p[1] : c.dataset.categoria === p[1]);
      });
    }
    $$(".filtros button").forEach(function (b) { b.addEventListener("click", function () { filtrar(b.dataset.filtro); }); });
    var ativo = $(".filtros button.ativo");
    if (ativo) filtrar(ativo.dataset.filtro);
  }

  // Página de produto: versão, cor, quantidade → preço e link do carrinho da Tray
  var compra = $(".produto-compra");
  if (compra) {
    var vars = JSON.parse(compra.dataset.variantes), loja = compra.dataset.loja, codigo = compra.dataset.codigo, desc = parseFloat(compra.dataset.desconto);
    var selV = $("#pv-versao"), selC = $("#pv-cor"), qtd = $("#pv-qtd");
    var brl = function (v) { return v.toLocaleString("pt-BR", { style: "currency", currency: "BRL" }); };
    // começa pela primeira versão disponível
    for (var i = 0; i < vars.length; i++) if (vars[i].disponivel) { selV.value = i; break; }
    function atualizar(trocouVersao) {
      var v = vars[+selV.value], q = Math.max(1, Math.min(99, parseInt(qtd.value, 10) || 1));
      if (trocouVersao) {
        var anterior = selC.value;
        selC.innerHTML = v.cores.map(function (c) { return '<option value="' + c.cor + '">' + c.cor + (c.preco > v.preco ? " (+" + brl(c.preco - v.preco) + ")" : "") + "</option>"; }).join("");
        if (v.cores.some(function (c) { return c.cor === anterior; })) selC.value = anterior;
        $("#pv-cor-box").hidden = !v.cores.length;

      }
      var cor = v.cores.filter(function (c) { return c.cor === selC.value; })[0];
      // Fotos da versão e da cor escolhidas (na loja, cada cor tem a sua galeria)
      var gerais = v.fotos && v.fotos.length ? v.fotos : [v.imagem];
      var daCor = (cor && v.fotosCor && v.fotosCor[cor.cor]) || [];
      // cor com galeria completa (3+ fotos): só ela; com 1 ou 2 fotos: elas primeiro e depois as gerais
      var fotos = daCor.length >= 3 ? daCor : daCor.concat(gerais.filter(function (f) { return daCor.indexOf(f) < 0; }));
      mostrarGaleria(fotos);
      var pu = cor ? cor.preco : v.preco;
      var agua = $("#pv-agua");
      if (agua) agua.textContent = v.agua === "rede" ? "Rede hidráulica" : (v.litros ? "Reservatório de " + v.litros + " L" : "Reservatório");
      var bc = $("#pv-carrinho");
      var esgotada = v.temCores && !cor;
      if (!v.disponivel || esgotada || !pu) {
        $("#pv-preco").innerHTML = (v.disponivel && !esgotada) ? "Sob consulta" : "Indisponível na loja no momento<small>Clique em “Ver na loja” para ser avisado quando voltar.</small>";
        bc.hidden = true;
      } else {
        $("#pv-preco").innerHTML = brl(pu * q) + "<small>" + q + " × " + brl(pu) + " · ou " + brl(pu * q * (1 - desc)) + " à vista no boleto/Pix · até 10× sem juros</small>";
        bc.hidden = false;
        bc.href = loja + "loja/cartService.php?loja=" + codigo + "&acao=incluir&IdProd=" + v.idProd + "&quant=" + q + (cor ? "&variacao=" + cor.sku : "");
        bc.textContent = "🛒 Colocar " + q + " no carrinho";
      }
      $("#pv-loja").href = v.url;
    }
    selV.addEventListener("change", function () { atualizar(true); });
    selC.addEventListener("change", function () { atualizar(false); });
    qtd.addEventListener("input", function () { atualizar(false); });
    atualizar(true);
  }

  // Galeria de fotos das notícias
  $$(".galeria-item").forEach(function (a) {
    a.addEventListener("click", function (ev) {
      ev.preventDefault();
      var v = document.createElement("div");
      v.className = "visualizador"; v.setAttribute("role", "dialog"); v.setAttribute("aria-label", "Foto ampliada");
      v.innerHTML = '<button type="button" aria-label="Fechar">✕</button><img alt=""><p></p>';
      $("img", v).src = a.href; $("img", v).alt = a.dataset.legenda || ""; $("p", v).textContent = a.dataset.legenda || "";
      function fechar() { v.remove(); document.removeEventListener("keydown", esc); a.focus(); }
      function esc(e) { if (e.key === "Escape") fechar(); }
      v.addEventListener("click", function (e) { if (e.target === v || e.target.tagName === "BUTTON") fechar(); });
      document.addEventListener("keydown", esc);
      document.body.appendChild(v); $("button", v).focus();
    });
  });

  // Copiar link da notícia
  $$(".copiar-link").forEach(function (b) {
    b.addEventListener("click", function () {
      navigator.clipboard && navigator.clipboard.writeText(b.dataset.url).then(function () { b.textContent = "Link copiado!"; });
    });
  });

  /* Galeria do produto: miniaturas trocam a foto principal; a cor escolhida troca a galeria */
  function marcarMiniatura(src) {
    document.querySelectorAll(".produto-miniaturas button").forEach(function (b) {
      if (b.dataset.foto === src) b.setAttribute("aria-current", "true"); else b.removeAttribute("aria-current");
    });
  }
  var galeriaAtual = "";
  function mostrarGaleria(fotos) {
    var box = document.querySelector(".produto-miniaturas"), foto = document.getElementById("produto-foto");
    if (!box || !foto || !fotos.length) return;
    var chave = fotos.join("|");
    if (chave === galeriaAtual) return;
    galeriaAtual = chave;
    foto.src = fotos[0];
    box.innerHTML = fotos.map(function (f, i) {
      return '<button type="button" data-foto="' + f.replace(/"/g, "&quot;") + '" aria-label="Foto ' + (i + 1) + '"' + (i ? "" : ' aria-current="true"') + '><img src="' + f.replace(/"/g, "&quot;") + '" alt="" loading="lazy"></button>';
    }).join("");
    box.hidden = fotos.length < 2;
  }
  document.addEventListener("click", function (ev) {
    var b = ev.target.closest && ev.target.closest(".produto-miniaturas button");
    if (!b) return;
    var f = document.getElementById("produto-foto"); if (f) f.src = b.dataset.foto; marcarMiniatura(b.dataset.foto);
  });
})();
