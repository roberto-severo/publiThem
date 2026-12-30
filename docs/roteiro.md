# Histórico, decisões e próximos passos

## 0.2.2 (30/12/2026)
- O Claude envia sozinho o pedido que vai pelo endereço (visto no uso real). A tela não manda mais enviar; só os textos longos precisam ser colados e enviados.

## 0.2.1 (30/12/2026)
- Tela depois do "Publique" reescrita em três passos, com os sites escolhidos e a indicação de rascunho.
- O pedido é copiado antes de abrir a aba do Claude, porque depois a página perde o foco e a cópia podia falhar.

## 0.2 (30/12/2026)
- Sem chaves de API nem senhas. A página monta o pedido e abre o Claude; o Claude escreve, desenha e publica pelo Claude in Chrome.
- Imagens desenhadas pelo próprio Claude (SVG convertido em JPEG), sem OpenAI.
- Os arquivos PHP da 0.1 viraram páginas 404 no servidor, e a pasta `publi-data/` pode ser apagada.
- Skill "publicador" criada e salva na conta do Claude pelo cartão de proposta.

## 0.1 (30/12/2026)
Aplicativo PHP com chaves de API (Anthropic e OpenAI) e senhas de aplicativo do WordPress. Substituído pela 0.2 no mesmo dia, sem uso real.

## Decisões
- Usar o Claude, não a OpenAI.
- Publicar pelo caminho normal: painel de administrador de cada WordPress, no Chrome. Nada pela hospedagem.
- Publicação direta, sem tela de revisão; o rascunho é opcional.
- Podcast recebe só o texto, por enquanto.
- Blog do Jabuticaba Linux em `blog.jabuticabalinux.com.br`.
- No post com os dois idiomas, as imagens aparecem só na parte em português.

## Ideias (ainda não decididas)
- Áudio do episódio para o podcast
- Login pelo Aut2X
- Revisar e editar antes de publicar
- Cadastrar sites e tons pela tela
