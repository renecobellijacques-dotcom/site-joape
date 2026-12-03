/* Painel Joape — editor de notícias, seletor/envio de mídia, galeria e importação */
(function () {
  "use strict";
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var B = document.body, BASE = B.dataset.base || "", CSRF = B.dataset.csrf;
  var PARTE = parseInt(B.dataset.parteBytes, 10) || 1887436;
  var url = function (c) { return BASE + "/" + c.replace(/^\//, ""); };
  var esc = function (s) { return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; }); };

  function api(caminho, dados) {
    var op = { method: dados ? "POST" : "GET", headers: { "X-Requested-With": "fetch", "X-CSRF": CSRF, "Accept": "application/json" }, credentials: "same-origin" };
    if (dados) { var fd = dados instanceof FormData ? dados : new FormData(); if (!(dados instanceof FormData)) Object.keys(dados).forEach(function (k) { fd.append(k, dados[k]); }); fd.append("_csrf", CSRF); op.body = fd; }
    return fetch(url(caminho), op).then(function (r) { return r.json().catch(function () { return { erro: "Resposta inválida do servidor (" + r.status + ")." }; }); });
  }

  /* ---------- Gerais ---------- */
  var bm = $(".barra-menu"), lat = $("#lateral");
  if (bm && lat) bm.addEventListener("click", function () { bm.setAttribute("aria-expanded", lat.classList.toggle("aberta")); });

  document.addEventListener("click", function (e) {
    var b = e.target.closest("[data-confirmar]");
    if (b && !confirm(b.dataset.confirmar)) { e.preventDefault(); e.stopPropagation(); }
  }, true);

  $$("[data-contador]").forEach(function (c) {
    var ideal = parseInt(c.dataset.contador, 10) || 0, s = document.createElement("small");
    c.insertAdjacentElement("afterend", s);
    var at = function () { var n = c.value.length; s.textContent = n + (ideal ? " / ideal até " + ideal : "") + " caracteres"; s.style.color = ideal && n > ideal ? "#a95f00" : ""; };
    c.addEventListener("input", at); at();
  });

  var gs = $("#gerar-senha");
  if (gs) gs.addEventListener("click", function () {
    var c = "abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789", a = new Uint32Array(14), s = "";
    crypto.getRandomValues(a); a.forEach(function (n) { s += c[n % c.length]; });
    s = s.slice(0, 12) + "7" + "k";
    $('input[name="senha"]').value = s; $("#senha-gerada").textContent = s;
  });

  $$("[data-editar-cat]").forEach(function (b) {
    b.addEventListener("click", function () {
      var c = JSON.parse(b.dataset.editarCat), f = $("#cat-form");
      ["id", "nome", "slug", "descricao", "ordem"].forEach(function (k) { f.elements[k].value = c[k] == null ? "" : c[k]; });
      $("#cat-form-titulo").textContent = "Editar categoria"; f.elements.nome.focus();
    });
  });
  var cc = $("#cat-cancelar");
  if (cc) cc.addEventListener("click", function () { $("#cat-form").elements.id.value = ""; $("#cat-form-titulo").textContent = "Nova categoria"; });

  /* ---------- Identificação de links de vídeo ---------- */
  function idVideo(u) {
    var m;
    if ((m = u.match(/(?:youtube(?:-nocookie)?\.com\/(?:embed\/|watch\?v=|shorts\/|live\/)|youtu\.be\/)([\w-]{11})/))) return ["youtube", m[1]];
    if ((m = u.match(/vimeo\.com\/(?:video\/)?(\d{5,12})/))) return ["vimeo", m[1]];
    if ((m = u.match(/instagram\.com\/(?:p|reel|tv)\/([\w-]{5,40})/))) return ["instagram", m[1]];
    return null;
  }

  /* =====================================================
     SELETOR DE MÍDIA (biblioteca + envio + link de vídeo)
     ===================================================== */
  var dlg = $("#seletor-midia");
  var Seletor = dlg ? (function () {
    var estado = { modo: "imagem", multiplo: false, cb: null, pagina: 1, itens: {}, sel: [], tipoFixo: "" };
    var grade = $("[data-grade]", dlg), mais = $("[data-mais]", dlg), busca = $("[data-busca]", dlg), tipo = $("[data-tipo]", dlg);
    var ok = $("[data-confirmar-selecao]", dlg), det = $("[data-detalhe]", dlg), abaLink = $('[data-aba="link"]', dlg);
    var timerBusca;

    function aba(nome) {
      $$("[data-aba]", dlg).forEach(function (b) { b.setAttribute("aria-selected", b.dataset.aba === nome); });
      $$("[data-painel]", dlg).forEach(function (p) { p.hidden = p.dataset.painel !== nome; });
      estado.aba = nome; atualizarRodape();
      if (nome === "link") $("[data-link]", dlg).focus();
    }
    $$("[data-aba]", dlg).forEach(function (b) { b.addEventListener("click", function () { aba(b.dataset.aba); }); });
    $$("[data-fechar]", dlg).forEach(function (b) { b.addEventListener("click", function () { dlg.close(); }); });

    function carregar(reset) {
      if (reset) { estado.pagina = 1; grade.innerHTML = ""; }
      var t = estado.tipoFixo || tipo.value;
      api("painel/midia/lista?pagina=" + estado.pagina + "&tipo=" + encodeURIComponent(t) + "&busca=" + encodeURIComponent(busca.value)).then(function (r) {
        if (r.erro) { grade.innerHTML = '<p class="erro-campo">' + esc(r.erro) + "</p>"; return; }
        r.itens.forEach(function (m) { adicionarItem(m, false); });
        if (!r.itens.length && estado.pagina === 1) grade.innerHTML = '<p class="vazio">Nenhum arquivo encontrado. Use a aba “Enviar do computador”.</p>';
        mais.hidden = estado.pagina >= r.paginas;
      });
    }
    function adicionarItem(m, noInicio) {
      estado.itens[m.id] = m;
      var vazio = $(".vazio", grade); if (vazio) vazio.remove();
      var b = document.createElement("button");
      b.type = "button"; b.className = "item-midia"; b.dataset.id = m.id; b.setAttribute("aria-pressed", "false");
      b.title = m.nome + (m.alt ? " — " + m.alt : "");
      b.innerHTML = (m.miniatura ? '<img src="' + esc(m.miniatura) + '" alt="" loading="lazy">' : '<span class="rotulo-video">🎬 ' + esc(m.nome) + "</span>") +
        (m.tipo === "video" ? '<span class="tipo-video">▶ ' + esc(m.duracao || "vídeo") + "</span>" : "") +
        (m.tipo === "imagem" && !m.alt ? '<span class="sem-alt" title="Sem descrição">sem descrição</span>' : "");
      b.addEventListener("click", function () { alternar(m.id); });
      noInicio ? grade.insertBefore(b, grade.firstChild) : grade.appendChild(b);
      return b;
    }
    function alternar(id, forcar) {
      id = +id;
      var i = estado.sel.indexOf(id);
      if (!estado.multiplo) estado.sel = (i >= 0 && !forcar) ? [] : [id];
      else if (i >= 0 && !forcar) estado.sel.splice(i, 1); else if (i < 0) estado.sel.push(id);
      $$(".item-midia", grade).forEach(function (b) { b.setAttribute("aria-pressed", estado.sel.indexOf(+b.dataset.id) >= 0); });
      mostrarDetalhe(); atualizarRodape();
    }
    function mostrarDetalhe() {
      var m = estado.sel.length === 1 ? estado.itens[estado.sel[0]] : null;
      det.hidden = !m;
      if (!m) return;
      $("[data-det-img]", det).src = m.miniatura || "";
      $("[data-det-info]", det).innerHTML = esc(m.nome) + " · " + esc(m.tamanho) + (m.dimensoes ? " · " + esc(m.dimensoes) + " px" : "") + (m.duracao ? " · " + esc(m.duracao) : "") + " · " + esc(m.data) + (m.externa ? " · <em>hospedada no site antigo</em>" : "");
      var alt = $("[data-det-alt]", det), leg = $("[data-det-legenda]", det);
      alt.value = m.alt || ""; leg.value = m.legenda || "";
      alt.closest("label").hidden = m.tipo !== "imagem";
      var acoes = $(".det-acoes", det);
      if (!acoes) { acoes = document.createElement("div"); acoes.className = "det-acoes"; det.lastElementChild.appendChild(acoes); }
      acoes.innerHTML = '<button type="button" class="botao botao-texto" data-salvar-det>Salvar descrição</button>' +
        '<a class="botao botao-texto" href="' + esc(m.url) + '" target="_blank">Abrir arquivo</a>' +
        (estado.modo === "gerenciar" && B.dataset.podeExcluir !== "0" ? '<button type="button" class="botao botao-texto perigo" data-excluir-det>Excluir</button>' : "");
      $("[data-salvar-det]", acoes).addEventListener("click", function () { salvarDetalhe(m).then(function () { this.textContent = "Salvo ✓"; }.bind(this)); });
      var ex = $("[data-excluir-det]", acoes);
      if (ex) ex.addEventListener("click", function () { excluir(m); });
    }
    function salvarDetalhe(m) {
      var alt = $("[data-det-alt]", det).value.trim(), leg = $("[data-det-legenda]", det).value.trim();
      if (alt === (m.alt || "") && leg === (m.legenda || "")) return Promise.resolve();
      m.alt = alt; m.legenda = leg;
      var b = $('.item-midia[data-id="' + m.id + '"] .sem-alt', grade); if (b && alt) b.remove();
      return api("painel/midia/" + m.id + "/salvar", { alt: alt, legenda: leg });
    }
    function excluir(m, confirmado) {
      if (!confirmado && !confirm("Excluir “" + m.nome + "” da biblioteca?")) return;
      api("painel/midia/" + m.id + "/excluir", confirmado ? { confirmar: 1 } : {}).then(function (r) {
        if (r.emUso) { if (confirm("Este arquivo é usado em " + r.emUso + " lugar(es) (capa, texto ou galeria). Excluir mesmo assim? Ele sumirá dessas notícias.")) excluir(m, true); return; }
        if (r.erro) { alert(r.erro); return; }
        var el = $('.item-midia[data-id="' + m.id + '"]', grade); if (el) el.remove();
        estado.sel = []; mostrarDetalhe(); atualizarRodape();
      });
    }
    function atualizarRodape() {
      var n = estado.sel.length;
      $("[data-contagem]", dlg).textContent = estado.modo === "gerenciar" ? "" : (n ? n + " selecionado(s)" : (estado.multiplo ? "Selecione um ou mais arquivos" : "Selecione um arquivo"));
      ok.hidden = estado.modo === "gerenciar";
      ok.disabled = estado.aba === "link" ? !$("[data-link]", dlg).value.trim() : !n;
    }
    busca.addEventListener("input", function () { clearTimeout(timerBusca); timerBusca = setTimeout(function () { carregar(true); }, 350); });
    tipo.addEventListener("change", function () { carregar(true); });
    mais.addEventListener("click", function () { estado.pagina++; carregar(false); });
    $("[data-link]", dlg).addEventListener("input", function () { $("[data-link-erro]", dlg).textContent = ""; atualizarRodape(); });

    ok.addEventListener("click", function () {
      if (estado.aba === "link") {
        var v = idVideo($("[data-link]", dlg).value.trim());
        if (!v) { $("[data-link-erro]", dlg).textContent = "Link não reconhecido. Use um endereço do YouTube, Vimeo ou Instagram."; return; }
        estado.cb && estado.cb([{ embed: true, provedor: v[0], id: v[1], legenda: $("[data-legenda-link]", dlg).value.trim() }]);
        dlg.close(); return;
      }
      var esc1 = estado.sel.length === 1 ? estado.itens[estado.sel[0]] : null;
      (esc1 ? salvarDetalhe(esc1) : Promise.resolve()).then(function () {
        if (esc1 && esc1.tipo === "imagem" && !esc1.alt && estado.modo !== "galeria" && !confirm("A imagem está sem descrição (importante para acessibilidade e Google). Inserir assim mesmo?")) return;
        estado.cb && estado.cb(estado.sel.map(function (id) { return estado.itens[id]; }));
        dlg.close();
      });
    });

    /* ---- Envio de arquivos (com envio em partes para vídeos grandes) ---- */
    var soltar = $("[data-soltar]", dlg), entradaArq = $("[data-arquivos]", dlg), listaEnv = $("[data-envios]", dlg);
    if (soltar) {
      ["dragenter", "dragover"].forEach(function (ev) { soltar.addEventListener(ev, function (e) { e.preventDefault(); soltar.classList.add("sobre"); }); });
      ["dragleave", "drop"].forEach(function (ev) { soltar.addEventListener(ev, function (e) { e.preventDefault(); soltar.classList.remove("sobre"); }); });
      soltar.addEventListener("drop", function (e) { enviarVarios(e.dataTransfer.files); });
      entradaArq.addEventListener("change", function () { enviarVarios(entradaArq.files); entradaArq.value = ""; });
    }
    function enviarVarios(lista) {
      var fila = Array.prototype.slice.call(lista);
      (function prox() { var f = fila.shift(); if (f) enviarUm(f).then(prox, prox); })();
    }
    function enviarUm(arq) {
      var li = document.createElement("li");
      li.innerHTML = "<span>" + esc(arq.name) + " <small>(" + (arq.size / 1048576).toFixed(1) + " MB)</small></span><progress max='100' value='0'></progress><span class='st'>Enviando…</span>";
      listaEnv.insertBefore(li, listaEnv.firstChild);
      var prog = $("progress", li), st = $(".st", li);
      var maxV = (parseFloat(B.dataset.videoMax) || 200) * 1048576, maxI = (parseFloat(B.dataset.imagemMax) || 15) * 1048576;
      var ehVideo = /^video\//.test(arq.type);
      if (!ehVideo && !/^image\//.test(arq.type)) return Promise.reject(falha("Formato não aceito"));
      if (arq.size > (ehVideo ? maxV : maxI)) return Promise.reject(falha("Arquivo grande demais (máx. " + (ehVideo ? B.dataset.videoMax : B.dataset.imagemMax) + " MB)"));
      function falha(msg) { st.textContent = msg; st.className = "st erro"; prog.remove(); return msg; }
      function concluir(r) {
        if (r.erro) throw falha(r.erro);
        st.textContent = "Pronto ✓"; st.className = "st ok"; prog.value = 100;
        var m = r.midia, el = adicionarItem(m, true);
        if (estado.modo !== "gerenciar") { if (!estado.multiplo) estado.sel = []; alternar(m.id, true); }
        if (estado.tipoFixo && m.tipo !== estado.tipoFixo) el.remove();
        return m;
      }
      if (arq.size <= PARTE) {
        return new Promise(function (ok2, erro) {
          var fd = new FormData(); fd.append("arquivo", arq); fd.append("_csrf", CSRF);
          var x = new XMLHttpRequest();
          x.open("POST", url("painel/midia/enviar")); x.setRequestHeader("X-Requested-With", "fetch"); x.setRequestHeader("Accept", "application/json");
          x.upload.onprogress = function (e) { if (e.lengthComputable) prog.value = e.loaded / e.total * 95; };
          x.onload = function () { var r; try { r = JSON.parse(x.responseText); } catch (e) { r = { erro: "Falha no servidor (" + x.status + ")" }; } try { ok2(concluir(r)); } catch (e) { erro(e); } };
          x.onerror = function () { erro(falha("Falha de conexão")); };
          x.send(fd);
        });
      }
      // Arquivo grande: envia em partes
      var total = Math.ceil(arq.size / PARTE), idEnvio = Array.from(crypto.getRandomValues(new Uint8Array(12))).map(function (b) { return b.toString(16).padStart(2, "0"); }).join("");
      var i = 0;
      return (function proxParte() {
        var fd = new FormData();
        fd.append("parte", arq.slice(i * PARTE, (i + 1) * PARTE), "parte"); fd.append("upload_id", idEnvio);
        fd.append("indice", i); fd.append("total", total); fd.append("nome", arq.name);
        return api("painel/midia/enviar", fd).then(function (r) {
          if (r.erro) throw falha(r.erro);
          i++; prog.value = Math.round(i / total * 95);
          st.textContent = i < total ? "Enviando parte " + (i + 1) + " de " + total : "Processando…";
          return r.parcial ? proxParte() : concluir(r);
        });
      })();
    }

    return {
      abrir: function (op) {
        estado.modo = op.modo; estado.multiplo = !!op.multiplo; estado.cb = op.aoEscolher || null; estado.sel = [];
        estado.tipoFixo = op.modo === "imagem" ? "imagem" : (op.modo === "video" ? "video" : "");
        tipo.hidden = !!estado.tipoFixo; tipo.value = "";
        abaLink.hidden = op.modo !== "video";
        $("#seletor-titulo").textContent = { imagem: "Escolher imagem", video: "Inserir vídeo", galeria: "Adicionar à galeria", gerenciar: "Biblioteca de mídia" }[op.modo] || "Mídia";
        ok.textContent = op.modo === "galeria" ? "Adicionar à galeria" : "Inserir";
        $$("[data-envios] li", dlg).forEach(function (l) { l.remove(); });
        det.hidden = true; aba("biblioteca"); carregar(true);
        dlg.showModal();
      }
    };
  })() : null;

  /* =====================================================
     EDITOR DE NOTÍCIA
     ===================================================== */
  var area = $("#editor-area"), form = $("#form-noticia");
  if (area && form) {
    var htmlBox = $("#editor-html"), modoHtml = false, intervalo = null, alterado = false;
    var leitura = $("#editor").dataset.somenteLeitura === "1";
    document.execCommand("defaultParagraphSeparator", false, "p");

    function prepararFiguras() {
      $$("figure", area).forEach(function (f) {
        f.contentEditable = "false";
        if (!$(".previa-editor", f)) {
          var p = document.createElement("div"); p.className = "previa-editor";
          if (f.classList.contains("midia-embed")) {
            var prov = f.dataset.provedor, id = f.dataset.id;
            p.innerHTML = prov === "youtube" ? '<img src="https://i.ytimg.com/vi/' + esc(id) + '/hqdefault.jpg" alt=""><span>▶ Vídeo do YouTube</span>' : "<span>▶ Vídeo do " + esc(prov === "vimeo" ? "Vimeo" : prov === "instagram" ? "Instagram" : "arquivo externo") + "</span><small>" + esc(id) + "</small>";
          } else if (f.classList.contains("midia-video")) {
            p.innerHTML = "<span>🎬 Vídeo enviado (#" + esc(f.dataset.midia) + ")</span>";
          } else { p = null; }
          if (p) f.insertBefore(p, f.firstChild);
        }
        if (!leitura && !$(".fig-acoes", f)) {
          var a = document.createElement("div"); a.className = "fig-acoes previa-editor-acoes";
          a.innerHTML = '<button type="button" data-fig="legenda">Legenda</button><button type="button" data-fig="subir">↑</button><button type="button" data-fig="descer">↓</button><button type="button" data-fig="remover">Remover</button>';
          f.appendChild(a);
        }
      });
    }
    function htmlLimpo() {
      var c = area.cloneNode(true);
      $$(".previa-editor, .fig-acoes", c).forEach(function (e) { e.remove(); });
      $$("figure", c).forEach(function (f) { f.removeAttribute("contenteditable"); f.classList.remove("selecionada"); if (!f.className) f.removeAttribute("class"); });
      // texto solto no nível de cima vira parágrafo
      var blocos = /^(P|H2|H3|H4|UL|OL|BLOCKQUOTE|FIGURE|TABLE|HR)$/, grupo = null;
      Array.prototype.slice.call(c.childNodes).forEach(function (n) {
        if (n.nodeType === 1 && blocos.test(n.tagName)) { grupo = null; return; }
        if (n.nodeType === 3 && !n.textContent.trim() && !grupo) { n.remove(); return; }
        if (n.nodeType === 1 && n.tagName === "DIV") { var p = document.createElement("p"); p.innerHTML = n.innerHTML; c.replaceChild(p, n); grupo = null; return; }
        if (!grupo) { grupo = document.createElement("p"); c.insertBefore(grupo, n); }
        grupo.appendChild(n);
      });
      return c.innerHTML.trim();
    }
    function contar() {
      var t = (area.innerText || "").trim(), n = t ? t.split(/\s+/).length : 0;
      $("#contador-palavras").textContent = n + " palavra" + (n === 1 ? "" : "s") + " · ~" + Math.max(1, Math.round(n / 200)) + " min de leitura";
    }
    prepararFiguras(); contar();

    // Ações das figuras (legenda, mover, remover)
    area.addEventListener("click", function (e) {
      var b = e.target.closest("[data-fig]"), f = e.target.closest("figure");
      $$("figure.selecionada", area).forEach(function (x) { if (x !== f) x.classList.remove("selecionada"); });
      if (f) f.classList.add("selecionada");
      if (!b) return;
      e.preventDefault();
      var acao = b.dataset.fig;
      if (acao === "remover" && confirm("Remover este item do texto?")) f.remove();
      if (acao === "subir" && f.previousElementSibling) f.parentNode.insertBefore(f, f.previousElementSibling);
      if (acao === "descer" && f.nextElementSibling) f.parentNode.insertBefore(f.nextElementSibling, f);
      if (acao === "legenda") {
        var fc = $("figcaption", f), atual = fc ? fc.textContent : "";
        var nova = prompt("Legenda (deixe em branco para remover):", atual);
        if (nova === null) return;
        if (!nova.trim()) { if (fc) fc.remove(); }
        else { if (!fc) { fc = document.createElement("figcaption"); f.insertBefore(fc, $(".fig-acoes", f)); } fc.textContent = nova.trim(); }
      }
      alterado = true;
    });

    // Colar como texto simples (evita lixo do Word/sites)
    area.addEventListener("paste", function (e) {
      var t = (e.clipboardData || window.clipboardData).getData("text/plain");
      if (!t) return;
      e.preventDefault();
      var html = t.replace(/\r/g, "").split(/\n{2,}/).map(function (p) { return "<p>" + esc(p).replace(/\n/g, "<br>") + "</p>"; }).join("");
      document.execCommand("insertHTML", false, html);
    });
    area.addEventListener("input", function () { alterado = true; contar(); });

    // Guarda a posição do cursor para inserir mídia no lugar certo
    var faixa = null;
    function guardarCursor() { var s = window.getSelection(); if (s.rangeCount && area.contains(s.anchorNode)) faixa = s.getRangeAt(0).cloneRange(); }
    area.addEventListener("keyup", guardarCursor); area.addEventListener("mouseup", guardarCursor);
    function inserirBloco(html) {
      area.focus();
      var s = window.getSelection();
      if (faixa) { s.removeAllRanges(); s.addRange(faixa); }
      // insere depois do bloco atual
      var no = s.anchorNode, bloco = no && (no.nodeType === 1 ? no : no.parentNode);
      while (bloco && bloco.parentNode !== area) bloco = bloco.parentNode;
      var tmp = document.createElement("div"); tmp.innerHTML = html + "<p><br></p>";
      var frag = document.createDocumentFragment(), ultimo;
      while (tmp.firstChild) { ultimo = tmp.firstChild; frag.appendChild(ultimo); }
      if (bloco && bloco !== area) bloco.parentNode.insertBefore(frag, bloco.nextSibling); else area.appendChild(frag);
      prepararFiguras(); alterado = true; contar();
      var r = document.createRange(); r.setStart(ultimo, 0); r.collapse(true); s.removeAllRanges(); s.addRange(r);
    }

    $$(".editor-barra button").forEach(function (b) {
      b.addEventListener("mousedown", function (e) { e.preventDefault(); });
      b.addEventListener("click", function () {
        if (leitura) return;
        var cmd = b.dataset.cmd;
        if (cmd === "html") {
          modoHtml = !modoHtml;
          if (modoHtml) { htmlBox.value = htmlLimpo().replace(/></g, ">\n<"); htmlBox.hidden = false; area.hidden = true; }
          else { area.innerHTML = htmlBox.value; htmlBox.hidden = true; area.hidden = false; prepararFiguras(); contar(); }
          b.classList.toggle("ativo", modoHtml); return;
        }
        if (modoHtml) return;
        guardarCursor();
        if (cmd === "link") {
          var u = prompt("Endereço do link (ex.: https://www.lojajoape.com.br/…):", "https://");
          if (u && u !== "https://") document.execCommand("createLink", false, u);
        } else if (cmd === "imagem") {
          Seletor.abrir({ modo: "imagem", aoEscolher: function (l) {
            var m = l[0]; if (!m) return;
            inserirBloco('<figure class="midia-imagem"><img src="' + esc(m.url) + '" alt="' + esc(m.alt) + '" data-midia="' + m.id + '">' + (m.legenda ? "<figcaption>" + esc(m.legenda) + "</figcaption>" : "") + "</figure>");
          } });
        } else if (cmd === "video") {
          Seletor.abrir({ modo: "video", aoEscolher: function (l) {
            var m = l[0]; if (!m) return;
            if (m.embed) inserirBloco('<figure class="midia-embed" data-provedor="' + m.provedor + '" data-id="' + esc(m.id) + '">' + (m.legenda ? "<figcaption>" + esc(m.legenda) + "</figcaption>" : "") + "</figure>");
            else inserirBloco('<figure class="midia-video" data-midia="' + m.id + '">' + (m.legenda ? "<figcaption>" + esc(m.legenda) + "</figcaption>" : "") + "</figure>");
          } });
        } else if (cmd === "formatBlock") {
          document.execCommand("formatBlock", false, "<" + b.dataset.valor + ">");
        } else {
          document.execCommand(cmd, false, null);
        }
        alterado = true;
      });
    });

    // Capa
    var capaCampo = $("#campo-capa"), capaPrev = $("#capa-previa"), capaRem = $("#capa-remover");
    var ce = $("#capa-escolher");
    if (ce) ce.addEventListener("click", function () {
      Seletor.abrir({ modo: "imagem", aoEscolher: function (l) {
        var m = l[0]; if (!m) return;
        capaCampo.value = m.id; capaPrev.innerHTML = '<img src="' + esc(m.miniatura || m.url) + '" alt="">'; capaRem.hidden = false; alterado = true;
      } });
    });
    if (capaRem) capaRem.addEventListener("click", function () { capaCampo.value = ""; capaPrev.innerHTML = "<span>Sem capa</span>"; capaRem.hidden = true; alterado = true; });

    // Galeria
    var gal = $("#galeria-editor"), galCampo = $("#campo-galeria");
    function sincGaleria() { galCampo.value = $$(".gal-item", gal).map(function (i) { return i.dataset.id; }).join(","); alterado = true; }
    gal.addEventListener("click", function (e) {
      var b = e.target.closest("[data-gal]"); if (!b) return;
      var it = b.closest(".gal-item");
      if (b.dataset.gal === "rem") it.remove();
      if (b.dataset.gal === "esq" && it.previousElementSibling) gal.insertBefore(it, it.previousElementSibling);
      if (b.dataset.gal === "dir" && it.nextElementSibling) gal.insertBefore(it.nextElementSibling, it);
      sincGaleria();
    });
    var ga = $("#galeria-adicionar");
    if (ga) ga.addEventListener("click", function () {
      Seletor.abrir({ modo: "galeria", multiplo: true, aoEscolher: function (l) {
        l.forEach(function (m) {
          if ($('.gal-item[data-id="' + m.id + '"]', gal)) return;
          var d = document.createElement("div"); d.className = "gal-item"; d.dataset.id = m.id;
          d.innerHTML = (m.miniatura ? '<img src="' + esc(m.miniatura) + '" alt="">' : "") + (m.tipo === "video" ? '<span class="gal-video">▶</span>' : "") +
            '<div class="gal-acoes"><button type="button" data-gal="esq" title="Mover para a esquerda">←</button><button type="button" data-gal="dir" title="Mover para a direita">→</button><button type="button" data-gal="rem" title="Remover">✕</button></div>';
          gal.appendChild(d);
        });
        sincGaleria();
      } });
    });

    // Envio do formulário
    var enviando = false;
    form.addEventListener("submit", function () {
      if (modoHtml) { area.innerHTML = htmlBox.value; }
      $("#campo-conteudo").value = htmlLimpo();
      enviando = true;
    });
    form.addEventListener("input", function () { alterado = true; });
    window.addEventListener("beforeunload", function (e) { if (alterado && !enviando) { e.preventDefault(); e.returnValue = ""; } });

    // Rascunho automático no navegador (protege contra queda de internet)
    var chave = "joape-rascunho-" + (form.action.match(/(\d+|nova)$/) || ["x"])[0];
    try {
      var salvo = JSON.parse(localStorage.getItem(chave) || "null");
      if (salvo && salvo.html && salvo.html !== htmlLimpo() && salvo.versao === form.elements.versao.value &&
          confirm("Há um texto não salvo desta notícia guardado neste navegador (" + new Date(salvo.quando).toLocaleString("pt-BR") + "). Recuperar?")) {
        area.innerHTML = salvo.html; if (salvo.titulo) form.elements.titulo.value = salvo.titulo; prepararFiguras(); contar(); alterado = true;
      }
    } catch (e) { /* navegador sem armazenamento */ }
    if (!leitura) intervalo = setInterval(function () {
      if (!alterado) return;
      try { localStorage.setItem(chave, JSON.stringify({ html: htmlLimpo(), titulo: form.elements.titulo.value, versao: form.elements.versao.value, quando: Date.now() })); } catch (e) { /* cheio ou bloqueado */ }
    }, 15000);
    if ($(".alerta-ok")) try { localStorage.removeItem(chave); } catch (e) { /* ignora */ }
  }

  /* ---------- Página da biblioteca ---------- */
  var pm = $("#pagina-midia");
  if (pm && Seletor) {
    B.dataset.podeExcluir = pm.dataset.podeExcluir;
    var abrirG = function () { Seletor.abrir({ modo: "gerenciar", multiplo: false }); };
    $("#midia-abrir").addEventListener("click", abrirG);
    abrirG();
  }

  /* ---------- Cópia das imagens originais ---------- */
  var orig = $("#orig-iniciar");
  if (orig) orig.addEventListener("click", function () {
    orig.disabled = true; orig.textContent = "Copiando…";
    var log = $("#orig-log");
    (function lote(primeiro) {
      api("painel/importar/originais", primeiro ? { reiniciar: 1 } : {}).then(function (r) {
        if (r.erro) { log.insertAdjacentHTML("afterbegin", '<li class="erro">' + esc(r.erro) + "</li>"); orig.disabled = false; orig.textContent = "Tentar de novo"; return; }
        (r.log || []).forEach(function (l) { log.insertAdjacentHTML("afterbegin", '<li class="' + l.tipo + '">' + esc(l.msg) + "</li>"); });
        $("#orig-copiados").textContent = r.copiados; $("#orig-externas").textContent = r.externas;
        if (r.fim) {
          if (r.falhas) { orig.disabled = false; orig.textContent = "Tentar de novo os " + r.falhas + " que falharam"; }
          else orig.textContent = "Concluído ✓";
        } else lote(false);
      }).catch(function () { orig.disabled = false; orig.textContent = "Tentar de novo"; });
    })(true);
  });

  /* ---------- Importação do WordPress ---------- */
  var imp = $("#imp-iniciar");
  if (imp) imp.addEventListener("click", function () {
    if (!confirm("Iniciar a importação das notícias do site antigo? Pode levar alguns minutos — mantenha esta página aberta.")) return;
    imp.disabled = true;
    var prog = $("#imp-progresso"), barra = $(".progresso-barra span", prog), txt = $("p", prog), log = $("#imp-log");
    var soma = { novas: 0, atualizadas: 0, mantidas: 0, revisao: 0 };
    prog.hidden = false;
    function linha(tipo, msg) { var li = document.createElement("li"); li.className = tipo; li.textContent = msg; log.insertBefore(li, log.firstChild); }
    (function lote(p) {
      txt.textContent = "Importando página " + p + "…";
      api("painel/importar/lote", { pagina: p, baixar_imagens: $("#imp-baixar").checked ? 1 : "" }).then(function (r) {
        if (r.erro) { linha("erro", "Erro: " + r.erro); txt.textContent = "A importação parou. Você pode tentar de novo — o que já foi importado não será duplicado."; imp.disabled = false; return; }
        (r.log || []).forEach(function (l) { linha(l.tipo, l.msg); });
        Object.keys(soma).forEach(function (k) { soma[k] += (r.contagem || {})[k] || 0; });
        barra.style.width = Math.round(r.pagina / Math.max(1, r.paginas) * 100) + "%";
        $("#imp-total").textContent = r.importadas;
        if (r.fim) {
          txt.textContent = "Concluído! " + soma.novas + " novas, " + soma.atualizadas + " atualizadas, " + soma.mantidas + " mantidas (já editadas aqui), " + soma.revisao + " enviadas para revisão por mencionarem temas de saúde.";
          imp.disabled = false; imp.textContent = "Importar novamente";
        } else lote(p + 1);
      }).catch(function () { linha("erro", "Falha de conexão."); imp.disabled = false; });
    })(1);
  });

  /* ---------- Loja virtual: verificação em etapas e aprovação ---------- */
  var lv = $("#loja-verificar");
  if (lv) lv.addEventListener("click", function () {
    lv.disabled = true;
    var prog = $("#loja-progresso"), barra = $(".progresso-barra span", prog), txt = $("p", prog), log = $("#loja-log");
    prog.hidden = false;
    function linha(tipo, msg) { var li = document.createElement("li"); li.className = tipo; li.textContent = msg; log.insertBefore(li, log.firstChild); }
    function mostrar(r) {
      barra.style.width = Math.round(r.posicao / Math.max(1, r.total) * 100) + "%";
      txt.textContent = "Lendo a loja: " + r.posicao + " de " + r.total + " páginas…";
    }
    function passo(id, tentativas) {
      api("painel/loja/verificar", { id: id }).then(function (r) {
        if (r.erro) {
          if (tentativas < 3) { linha("aviso", "Falha momentânea, tentando de novo… (" + r.erro + ")"); return setTimeout(function () { passo(id, tentativas + 1); }, 3000); }
          linha("erro", "Erro: " + r.erro); txt.textContent = "A verificação parou. Clique de novo para continuar de onde parou."; lv.disabled = false; return;
        }
        mostrar(r);
        if (r.concluida) {
          barra.style.width = "100%";
          txt.textContent = "Concluída: " + r.mudancas + " mudança(s) nova(s) para aprovar" + (r.erros.length ? " · " + r.erros.length + " página(s) com erro" : "") + ". Atualizando a lista…";
          setTimeout(function () { location.reload(); }, 1200);
        } else passo(id, 0);
      }).catch(function () {
        if (tentativas < 3) return setTimeout(function () { passo(id, tentativas + 1); }, 3000);
        linha("erro", "Falha de conexão. Clique de novo para continuar de onde parou."); lv.disabled = false;
      });
    }
    var andamento = lv.dataset.andamento;
    if (andamento) { passo(andamento, 0); return; }
    txt.textContent = "Lendo o mapa do site da loja…";
    api("painel/loja/verificar", { iniciar: 1 }).then(function (r) {
      if (r.erro) { linha("erro", "Erro: " + r.erro); txt.textContent = "Não foi possível começar a verificação."; lv.disabled = false; return; }
      lv.dataset.andamento = r.id;
      mostrar(r); passo(r.id, 0);
    }).catch(function () { linha("erro", "Falha de conexão."); lv.disabled = false; });
  });

  $$("[data-marcar-todos]").forEach(function (c) {
    c.addEventListener("change", function () { $$('#' + c.dataset.marcarTodos + ' input[type=checkbox]').forEach(function (x) { x.checked = c.checked; }); });
  });
  $$("[data-marcar-grupo]").forEach(function (c) {
    c.addEventListener("change", function () { $$("tbody input[type=checkbox]", c.closest("table")).forEach(function (x) { x.checked = c.checked; }); });
  });
  var lf = $("#loja-form");
  if (lf) lf.addEventListener("submit", function (e) {
    if (!$$('input[name="ids[]"]:checked', lf).length) { e.preventDefault(); alert("Marque ao menos uma mudança."); }
  });
  $$(".loja-novo-form").forEach(function (f) {
    function trocar() {
      var modo = $('input[name=modo]:checked', f).value;
      $$(".loja-modo", f).forEach(function (d) { d.hidden = d.dataset.modo !== modo; });
    }
    $$("input[name=modo]", f).forEach(function (r) { r.addEventListener("change", trocar); });
    f.addEventListener("submit", function (e) {
      var b = e.submitter;
      if (b && b.name === "acao") return; // ignorar
      if ($('input[name=modo]:checked', f).value === "variante" && !$("select[name=produto]", f).value) { e.preventDefault(); alert("Escolha o produto do site que vai receber esta versão."); }
    });
  });
})();
