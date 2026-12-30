# Guia de uso

## Visão geral

1. A página https://rsevero.com/publi recebe o `.md` e as suas escolhas e abre o Claude com o pedido pronto.
2. O Claude, seguindo a skill `publicador`, escreve as versões, desenha as imagens e publica pelo Claude in Chrome, no painel de cada WordPress.
3. No fim, o Claude responde com os links.

Não há chaves de API nem senhas guardadas em lugar nenhum.

## Preparação (uma vez)

### 1. Instalar a skill
Veja [docs/skill.md](skill.md).

### 2. Conectar o Claude in Chrome
- Instale a extensão Claude in Chrome no Chrome e entre com a mesma conta do Claude.
- A conversa que vai publicar precisa enxergar o Chrome. Se o Claude disser que o Chrome não está conectado, abra o Chrome e confira a extensão antes de tentar de novo.

### 3. Entrar nos painéis do WordPress
No mesmo Chrome, entre como administrador e marque "Lembrar-me":
- https://rsevero.com/blog/wp-admin (Blog Severidades)
- https://rsevero.com/podcast/wp-admin (Podcast pessoal)
- https://blog.jabuticabalinux.com.br/wp-admin (Blog do Jabuticaba Linux)
- https://opengroup.com.br/blog/wp-admin (Blog do The Open Group)

Se você não estiver logado, tudo bem: no começo de cada conversa de publicação, o Claude abre o painel de cada site marcado e, onde pedir login, mostra um cartão em que você digita usuário e senha. Eles vão direto para a página do WordPress; o Claude não os vê. Sem o cartão, você entra na própria aba do Chrome.

Nunca escreva usuário ou senha no chat: o que vai no chat fica gravado na conversa.

## Publicar

1. Abra https://rsevero.com/publi e escolha o arquivo `.md`.
   - Um `# Título` na primeira linha vira o título; sem ele, vale o nome do arquivo.
   - Tamanho máximo: 300 KB.
2. Marque os sites. Em cada um, escolha:
   - **Tom:** original, cômico, profissional, sério, despojado, ácido ou irônico. O tom original mantém o texto em português como está.
   - **Versão em inglês:** marque para ter a tradução.
   - **Onde vai o inglês:** no mesmo post, abaixo do português, ou em outro post.
3. Opcional: **Criar como rascunho**, para testar sem ir ao ar.
4. Clique em **Publique**. Abre uma aba do Claude com o pedido, que costuma ser enviado sozinho. Se ele ainda estiver na caixa de mensagem, envie.
   - Se a caixa vier vazia, cole com Ctrl+V (Cmd+V no Mac): o pedido também vai para a área de transferência.
   - Textos com mais de 12.000 caracteres não cabem no endereço: nesse caso, cole sempre.
   - **Abra no app do Claude** abre o pedido no aplicativo do computador.
5. Aguarde. O Claude trabalha um site por vez e responde com os links.

## O que sai em cada site

- Um post com título e texto no tom escolhido.
- Uma imagem de capa (imagem destacada do WordPress). Se ela aparece no topo do post, depende do tema de cada blog.
- Duas imagens no meio do texto, depois de um ou dois parágrafos.
- As imagens são ilustrações desenhadas pelo Claude, diferentes em cada site e combinando com o tom.
- Inglês no mesmo post: vem depois do português, separado por uma linha, sem repetir as imagens.
- Inglês em outro post: um segundo post com as mesmas imagens.

## Se algo falhar

- Se um site falhar, o Claude segue com os outros e explica o erro no fim.
- Se você pedir na mesma conversa para tentar de novo, ele lê o `publicado.json` de cada site e não repete o que já saiu.
- Antes de criar um post, ele procura um com o mesmo título no site e pergunta, para não duplicar.
- Se a sessão do WordPress expirar no meio, o Claude pede o login de novo, do mesmo jeito.
- Se o Claude não seguir os passos da skill, peça "Use a skill publicador".

## Primeiro teste recomendado

Use um texto curto, **Criar como rascunho** e um só site. Confira o rascunho no WordPress antes de publicar de verdade.

## Limpeza da versão 0.1

A 0.1 deixou a pasta `domains/rsevero.com/publi-data` no servidor, que já não é usada. Pode ser apagada pelo Gerenciador de Arquivos da Hostinger. Os arquivos `index.php`, `api.php`, `lib.php` e `svg-*.php` em `publi/` também podem ser apagados: hoje só respondem "não encontrado".
