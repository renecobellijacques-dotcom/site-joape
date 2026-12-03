<div class="jc" id="joape-calculadora">
      <div class="jc-so-impressao"><p><b>Data:</b> <span id="jc-data-impressao"></span></p></div>

  <div class="jc-grid">
    <!-- FORMULÁRIO -->
    <div class="jc-form-col">
      <div class="jc-card jc-form" id="jc-form">
        <h3>1. Seu ambiente</h3>

        <div class="jc-campo">
          <label for="jc-tipo">Tipo de ambiente</label>
          <select id="jc-tipo"></select>
        </div>

        <div class="jc-campo" id="jc-bloco-uso" hidden>
          <label for="jc-uso">Uso</label>
          <select id="jc-uso">
            <option value="interno">Interno (ambiente fechado)</option>
            <option value="externo">Externo (varanda aberta, pátio, área ao ar livre)</option>
          </select>
          <span class="jc-dica">Para uso interno, indicamos apenas os modelos BOB.</span>
        </div>

        <div class="jc-campo">
          <label>Tamanho do ambiente</label>
          <div class="jc-abas" role="group" aria-label="Forma de informar o tamanho">
            <button type="button" id="jc-modo-medidas" aria-pressed="true">Largura × comprimento</button>
            <button type="button" id="jc-modo-area" aria-pressed="false">Área total (m²)</button>
          </div>
          <div id="jc-bloco-medidas" class="jc-linha">
            <div><label for="jc-largura" class="jc-mini">Largura (m)</label><input type="number" id="jc-largura" min="1" step="0.1" inputmode="decimal" placeholder="ex.: 8"></div>
            <div><label for="jc-comprimento" class="jc-mini">Comprimento (m)</label><input type="number" id="jc-comprimento" min="1" step="0.1" inputmode="decimal" placeholder="ex.: 12"></div>
            <div><label for="jc-altura" class="jc-mini">Pé-direito (m)</label><input type="number" id="jc-altura" min="2" max="20" step="0.1" value="3" inputmode="decimal"></div>
          </div>
          <div id="jc-bloco-area" class="jc-linha" hidden>
            <div style="grid-column:span 2"><label for="jc-area" class="jc-mini">Área (m²)</label><input type="number" id="jc-area" min="1" step="1" inputmode="decimal" placeholder="ex.: 100"></div>
            <div><label for="jc-altura2" class="jc-mini">Pé-direito (m)</label><input type="number" id="jc-altura2" min="2" max="20" step="0.1" value="3" inputmode="decimal"></div>
          </div>
          <span class="jc-dica">Pé-direito é a altura do piso ao teto (ou ao telhado).</span>
        </div>

        <div class="jc-campo">
          <label for="jc-clima">Clima da sua região</label>
          <select id="jc-clima">
            <option value="seco">Seco ou quente e seco (Centro-Oeste, interior do Nordeste e do Sudeste)</option>
            <option value="moderado" selected>Moderado (Sul, Sudeste em geral, interior de SP e MG)</option>
            <option value="umido">Úmido (litoral, Norte, regiões muito abafadas)</option>
          </select>
          <span class="jc-dica">O climatizador evaporativo rende mais em clima seco.</span>
        </div>

        <div class="jc-campo">
          <label for="jc-agua">Abastecimento de água</label>
          <select id="jc-agua">
            <option value="indiferente">Tanto faz / não sei</option>
            <option value="rede">Tenho ponto de água no local (rede hidráulica)</option>
            <option value="reservatorio">Não tenho ponto de água (reservatório)</option>
          </select>
        </div>

        <label class="jc-check"><input type="checkbox" id="jc-telhado"> Telhado metálico ou sem forro (recebe muito sol)</label>
        <label class="jc-check"><input type="checkbox" id="jc-ocupacao"> Muitas pessoas ou máquinas que geram calor</label>

        <details>
          <summary>2. Custos de operação (opcional)</summary>
          <div class="jc-linha">
            <div><label for="jc-horas" class="jc-mini">Horas/dia</label><input type="number" id="jc-horas" min="1" max="24" value="8"></div>
            <div><label for="jc-dias" class="jc-mini">Dias/mês</label><input type="number" id="jc-dias" min="1" max="31" value="22"></div>
            <div><label for="jc-tarifa" class="jc-mini">R$/kWh</label><input type="number" id="jc-tarifa" min="0.1" step="0.01" value="0.85"></div>
          </div>
        </details>

        <details>
          <summary>3. Seus dados para falar com um consultor (opcional)</summary>
          <div class="jc-campo"><label for="jc-nome">Nome</label><input type="text" id="jc-nome" autocomplete="name"></div>
          <div class="jc-campo"><label for="jc-cidade">Cidade / UF</label><input type="text" id="jc-cidade" autocomplete="address-level2"></div>
        </details>

        <button type="button" id="jc-calcular" class="jc-btn jc-btn-primario" style="margin-top:12px">Calcular</button>
        <div class="jc-erro" id="jc-erro" role="alert"></div>
      </div>
    </div>

    <!-- RESULTADO -->
    <div class="jc-card" id="jc-resultado" aria-live="polite">
      <div class="jc-vazio">
        <svg width="64" height="64" viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="32" r="30" fill="#e8f6f2"/><path d="M20 26h24M20 32h18M20 38h22" stroke="#399989" stroke-width="3" stroke-linecap="round"/></svg>
        <p>Preencha os dados do ambiente e clique em <b>Calcular</b>.</p>
      </div>
    </div>
  </div>
</div>
