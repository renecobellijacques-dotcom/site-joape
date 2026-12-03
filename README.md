# Novo site Joape — guia de instalação e uso

Site institucional responsivo da Joape com **calculadora de climatização**, **catálogo integrado à Loja Joape (Tray)** e **painel próprio de notícias** com envio de imagens e vídeos, usuários e níveis de permissão.

---

## 1. Requisitos da hospedagem

- PHP **8.1 ou superior**, com as extensões `pdo_mysql`, `gd` (com WebP), `fileinfo`, `mbstring`, `dom` e `curl` — padrão na maioria das hospedagens.
- Banco **MySQL 5.7+ ou MariaDB 10.3+** (o mesmo servidor do WordPress atual serve).
- Apache com `mod_rewrite` (o `.htaccess` já vem pronto). Para Nginx, veja a seção 7.
- Opcional: `ffmpeg` no servidor, para gerar a imagem de capa dos vídeos enviados. Sem ele, os vídeos funcionam normalmente, só sem a capa.

## 2. Instalação (recomendado: primeiro num subdomínio de teste)

1. Crie um banco de dados vazio e um usuário MySQL no painel da hospedagem (cPanel, Plesk etc.).
2. Envie todos os arquivos desta pasta para o servidor — por exemplo, para o subdomínio `novo.joape.com.br`.
3. Copie `config.exemplo.php` para **`config.php`** e preencha o bloco **MySQL** com o nome do banco, o usuário e a senha. Apague ou comente o bloco SQLite.
4. Dê permissão de escrita às pastas **`uploads/`** e **`armazenamento/`** (geralmente 775).
5. Abra o endereço do site no navegador. Ele leva à tela **Instalação**: cadastre o primeiro administrador e deixe marcado "Carregar o conteúdo inicial" (os 11 cases e as 12 notícias mais recentes).

Pronto: o painel fica em **`/painel`**.

## 3. Trazer o conteúdo do site antigo (antes de desligar o WordPress)

No painel, vá em **Importar site antigo**:

1. **Importar notícias** — busca as 127 notícias do WordPress, com texto, data, capa e vídeos, e copia as imagens para o servidor novo.
   - Notícias que falam de Covid, vírus, bactérias ou descontaminação entram como **Aguardando revisão**, e não publicadas.
   - Pode rodar várias vezes: atualiza sem duplicar, e não sobrescreve o que já foi editado no painel novo.
2. **Copiar imagens** — traz banners, fotos de produtos, logos, PDFs dos materiais e capas dos cases para `uploads/originais`. Depois disso, o site não depende mais do servidor antigo.

Só então aponte o domínio `www.joape.com.br` para o site novo. Os endereços antigos redirecionam automaticamente (301) para os novos, preservando o Google:

| Antigo | Novo |
|---|---|
| `/nome-da-noticia/` | `/noticias/nome-da-noticia` |
| `/product-detail/climatizador-joape-copacabana-pedestal/` | `/produtos/climatizador-joape-copacabana` |
| `/produtos/linha-industrial/` | `/produtos?linha=industrial` |
| `/noticias/page/3/` | `/noticias?pagina=3` |

## 4. Usuários e permissões

Três perfis vêm prontos. O administrador pode alterá-los ou criar outros em **Perfis e permissões**:

| Permissão | Administrador | Editor | Autor |
|---|:-:|:-:|:-:|
| Criar notícias e editar os próprios rascunhos | ✔ | ✔ | ✔ |
| Editar notícias de outros | ✔ | ✔ | |
| Publicar, agendar, despublicar | ✔ | ✔ | |
| Aprovar ou devolver notícias em revisão | ✔ | ✔ | |
| Excluir notícias | ✔ | ✔ | |
| Enviar imagens e vídeos | ✔ | ✔ | ✔ |
| Excluir mídia | ✔ | ✔ | |
| Gerenciar categorias | ✔ | ✔ | |
| Gerenciar usuários e perfis | ✔ | | |
| Importar site antigo e ver atividades | ✔ | | |
| Verificar a loja virtual e ver as mudanças | ✔ | | |
| Aprovar ou ignorar mudanças da loja | ✔ | | |

**Fluxo de aprovação:**
1. O autor escreve a notícia e clica em **Enviar para revisão**.
2. O editor vê a notícia em **Início › Aguardando sua revisão**.
3. O editor **aprova** (publica ou agenda) ou **devolve** com observações.
4. Se devolvida, o autor vê as observações no editor e reenvia.

**Proteções:**
- Ninguém desativa o próprio usuário.
- O sistema nunca fica sem administrador.
- Depois de 5 senhas erradas, o login fica bloqueado por 15 minutos.
- Tudo fica registrado em **Atividades**.

## 5. Escrevendo notícias

**Editor de texto**
- Formatação: títulos, negrito, listas, links e citações.
- **🖼️ Imagem:** insere uma imagem no ponto do cursor.
- **🎬 Vídeo:** envia um arquivo MP4 ou cola um link do YouTube, Vimeo ou Instagram.

**Imagens**
- Reduzidas e convertidas para WebP em 3 tamanhos.
- Fotos de celular de 8 MB viram cerca de 200 KB.
- Os dados de GPS são removidos.

**Vídeos**
- Até 200 MB (ajustável em `config.php`).
- São enviados em partes, então funcionam mesmo em hospedagens com limite baixo de upload.
- Para vídeos longos, prefira o YouTube.

**Outros recursos**
- Galeria de fotos e vídeos no fim da notícia.
- Imagem de capa.
- Categoria. Notícias na categoria "Cases" aparecem na página **Cases**.
- **Produtos citados**: mostra o produto com o botão "Colocar no carrinho" da loja.
- SEO opcional.

**Agendamento:** informe uma data futura e clique em Publicar. A notícia entra no ar sozinha na hora marcada.

**Alegações de saúde:** se o texto falar de doenças, vírus ou bactérias, o sistema pede que quem publica confirme que revisou o texto.

**Segurança do texto:**
- O rascunho é guardado no navegador a cada 15 segundos.
- Se duas pessoas editam a mesma notícia ao mesmo tempo, o sistema avisa e não deixa uma sobrescrever a outra.

## 6. Onde alterar cada coisa

| O quê | Arquivo |
|---|---|
| Telefones, e-mails, endereços, CNPJ, números institucionais, redes sociais, FAQ, representantes | `app/site.php` |
| Produtos, preços, cores e códigos da Tray (catálogo **e** calculadora) | **Painel › Loja virtual** (sincronização com aprovação). O cadastro em uso fica em `armazenamento/produtos.json` (criado na primeira aprovação, a partir de `dados/produtos.json`); cópias anteriores em `armazenamento/produtos-historico/` |
| Fatores da calculadora (tipos de ambiente, clima) | `dados/produtos.json` › `calculadora` |
| Cores do site | `assets/css/site.css` (topo do arquivo) |
| Limites de upload, banco, segurança | `config.php` |

## 6a. Sincronização com a loja virtual (Painel › Loja virtual)

O botão **Verificar a loja agora** lê as páginas públicas de lojajoape.com.br (o mapa do site e cada produto, como um visitante — não precisa de senha nem de chave da Tray) e compara com o site:

- **Produtos novos** na loja → podem entrar como produto novo do catálogo ou como versão de um produto existente (ex.: novo pedestal de um climatizador, que passa a aparecer também na calculadora).
- **Preço, disponibilidade, cores** (código da variação, preço e se está esgotada) e **endereço** de cada produto.
- **Ficha técnica** dos climatizadores (alcance, vazão, área, ruído, potência) — usada pela calculadora.
- **Descrição, todas as fotos (inclusive a galeria de cada cor), vídeos, manuais, outras abas com texto e avaliações de clientes** de cada produto → ao aprovar, aparecem na página do produto no site (galeria que troca com a cor escolhida, “Sobre o produto”, vídeo, manual em PDF e avaliações). Descrições com termos de saúde ou eficiência aparecem com um alerta para conferência. Depois de aprovar fotos novas, rode **Importar › Copiar imagens** para guardar uma cópia delas neste servidor.
- **Produto que saiu da loja** → ao aprovar, fica “indisponível” no site (não é apagado).
- **Páginas como garantia e trocas** → só informam, para a equipe conferir se o site precisa da mesma alteração.

**Nada muda no site sem aprovação.** Cada mudança aparece com o valor atual do site e o valor da loja; quem tem a permissão marca e clica em **Aplicar selecionadas** ou **Ignorar selecionadas**. Ao aplicar, o sistema confere se o cadastro ainda está como na verificação; se alguém mudou no meio do caminho, não aplica e avisa. Antes de cada gravação é guardada uma cópia do cadastro (as 40 mais recentes). Erros de conexão com a loja nunca viram “produto removido”.

**Verificação diária automática (opcional)** — só prepara a lista; a aprovação continua no painel:

```
10 6 * * *  cd /caminho/do/site && php ferramentas/verificar-loja.php >> armazenamento/verificar-loja.log 2>&1
```

Se a Tray mudar o modelo das páginas da loja, a verificação passa a acusar erros em vez de mudanças — nesse caso, chame o desenvolvedor (a leitura fica em `app/loja.php`).

## 6b. Código no GitHub e atualizações

O código do site fica no GitHub; o site **funciona na hospedagem PHP** (o GitHub Pages não roda PHP nem banco de dados).

**O que vai para o GitHub:** todo o código, o cadastro base (`dados/`) e a calculadora avulsa (`extras/`).
**O que nunca vai** (está no `.gitignore`): `config.php` (senha do banco), o banco, `armazenamento/` (cadastro aprovado no painel, cópias, temporários) e `uploads/` (imagens e vídeos enviados). Faça backup dessas pastas no servidor.

**Atualizar o servidor depois de uma mudança no GitHub** — escolha um jeito:

- *Pelo FTP/gerenciador de arquivos:* no GitHub, **Code › Download ZIP**, descompacte e envie por cima da pasta do site. Como o ZIP não tem `config.php`, `armazenamento/` nem `uploads/`, nada do que está em produção é apagado.
- *Por SSH (se a hospedagem oferecer):* instale uma vez com `git clone` e, a cada atualização, rode `git pull` dentro da pasta do site.

Preços, cores e produtos aprovados na Sincronização com a loja ficam no servidor e **não são desfeitos** por uma atualização de código; configurações novas que vêm do código (por exemplo, da calculadora) passam a valer na hora.

## 7. Nginx (se não for Apache)

```nginx
location ~ ^/(app|dados|armazenamento|ferramentas)/ { deny all; }
location ~ /\.(git|github|gitignore) { deny all; }
location ~ ^/config(\.exemplo)?\.php$ { deny all; }
location ^~ /uploads/ { location ~ \.php$ { deny all; } }
location / { try_files $uri /index.php?$query_string; }
```

## 8. Testar no próprio computador

```bash
php -S localhost:8000 ferramentas/servidor-local.php
```
Depois, abra `http://localhost:8000`. Sem `config.php`, o site usa um banco SQLite em `armazenamento/`.

## 9. Pendências para a Joape confirmar

- **Números institucionais** marcados "A CONFIRMAR" em `app/site.php`: unidades vendidas, número de países e percentual de economia de energia. O site antigo e a loja usam valores diferentes.
- **Fotos:**
  - O Cassino e o Jurerê usam fotos da mesma família ("Menor-…"), como no site antigo.
  - O Ventilador F-80 usa provisoriamente a foto do F-60.
- **BOB e BOB Super:** constam como indisponíveis na loja (dez/2026). Quando voltarem, mude `"disponivel": false` em `dados/produtos.json`.
- **Política de Privacidade:** o texto-base deve ser revisado pelo jurídico.
