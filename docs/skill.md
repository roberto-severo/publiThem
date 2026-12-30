# A skill "publicador"

A skill é o conjunto de instruções que o Claude segue quando recebe um pedido da página `rsevero.com/publi`: como reescrever o texto em cada tom, como desenhar as imagens, como publicar em cada WordPress pelo Chrome e o que responder no fim.

Sem ela, o Claude ainda entende o pedido, mas pode fazer cada publicação de um jeito. Com ela, o processo é sempre o mesmo.

## Onde fica

| Arquivo | Para quê |
| --- | --- |
| `skill/publicador/SKILL.md` | O texto da skill. É o arquivo que se edita. |
| `skill/publicador.zip` | O pacote para enviar ao Claude. Precisa ser refeito depois de cada mudança no `SKILL.md`. |

A pasta precisa se chamar exatamente `publicador`, o mesmo nome do campo `name:` no começo do `SKILL.md`. Se os dois forem diferentes, o Claude recusa o envio.

## Como a skill foi criada (30/12/2026)

1. Numa conversa com o Claude, o Roberto descreveu o fluxo: a página monta o pedido, e o Claude escreve, desenha e publica pelo Chrome.
2. O Claude escreveu o `SKILL.md` e o guardou neste repositório (`skill/publicador/`).
3. O Claude mostrou na conversa um cartão de proposta de skill com o mesmo texto.
4. O Roberto salvou pelo cartão. A "organização" da conta é ele mesmo, então a permissão é dele.
5. A skill passou a aparecer como "publicador" na lista de skills do Claude.

Para criar outra skill do mesmo jeito: descreva o processo ao Claude, peça "crie uma skill para isso" e salve pelo cartão que ele mostrar. Peça também que o texto seja guardado no GitHub, para ter versão e histórico.

## Como instalar no Claude

Há duas formas. Use uma delas, uma vez só.

### 1. Pelo cartão de proposta (mais simples)

Quando o Claude propõe uma skill numa conversa, aparece um cartão com o botão para salvar. Foi assim que a skill foi entregue na conversa em que o Publicador foi criado. Esse botão só aparece se a sua conta ou organização permitir.

### 2. Enviando o ZIP

1. Baixe `skill/publicador.zip` deste repositório (no GitHub, abra o arquivo e use **Download raw file**).
2. No Claude (claude.ai ou o app do computador), siga o caminho que aparecer para você. A tela do Claude muda de tempos em tempos:
   - **Se houver "Plugins" na barra lateral** (ou em claude.ai/plugins): clique em **Add**, escolha **Upload plugin** e envie o ZIP. A skill aparece em **Your plugins**.
   - **Se houver "Customize" na barra lateral:** vá em **Customize > Skills**, clique em **+**, depois em **+ Create skill** e em **Upload a skill**, e envie o ZIP.
3. Confira que a skill aparece na lista e está ligada.

Requisito: a execução de código e criação de arquivos precisa estar ligada na conta. Nos planos Team e Enterprise, quem administra a organização também precisa liberar skills nas configurações da organização.

A skill enviada é particular: só a sua conta vê.

Se o envio der erro, as causas mais comuns são: pasta com nome diferente de `publicador`, falta do `SKILL.md` ou ZIP grande demais.

## Como confirmar que está funcionando

Numa conversa nova, cole um pedido gerado pela página. Antes de escrever os textos, o Claude deve:

- montar uma lista de tarefas (uma por site);
- criar a pasta de trabalho `publicador/AAAAMMDD-.../`;
- verificar se o Claude in Chrome está conectado.

Se ele não fizer isso, peça "Use a skill publicador" e veja se ela está ligada na lista de skills.

## Como mudar a skill

1. Edite `skill/publicador/SKILL.md` (aqui no GitHub ou pedindo ao Claude).
2. Refaça o ZIP. Na pasta `skill/`:
   ```sh
   rm -f publicador.zip && zip -r publicador.zip publicador
   ```
3. No Claude, apague a versão antiga da skill e envie o ZIP novo (ou use o cartão de proposta, se o Claude oferecer a atualização numa conversa).
4. Mantenha a skill alinhada com a página: um site novo precisa entrar na lista `SITES` do `publi/app.js` e na tabela de sites do `SKILL.md`.

## O que a skill faz, em resumo

1. Lê o pedido, cria a pasta de trabalho e uma lista de tarefas.
2. Para cada site, escreve `pt.md` (e `en.md`) no tom escolhido, com as marcas `[[IMG1]]` e `[[IMG2]]`.
3. Desenha `capa.svg`, `img1.svg` e `img2.svg` e confere cada uma.
4. No Chrome, abre `wp-admin/post-new.php` do site, envia as imagens, cria o post e guarda tudo em `publicado.json`.
5. Antes de criar, procura post com o mesmo título para não duplicar.
6. Confere os links e responde só com eles.
