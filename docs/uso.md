# Guia de uso

## Primeiro acesso
1. Abra `/publi`. O sistema cria a pasta `publi-data/` ao lado do `public_html`.
2. Copie o código de `publi-data/codigo-instalacao.txt` (Gerenciador de Arquivos da hospedagem).
3. Informe o código e crie uma senha com 10 caracteres ou mais. O código é apagado em seguida.

## Configurações
- **IA:** se houver chave da Anthropic, ela escreve os textos; senão, a da OpenAI. As imagens usam sempre a OpenAI. Os nomes dos modelos podem ser trocados na tela.
- **Sites:** endereço do WordPress, usuário e senha de aplicativo (WordPress → Usuários → Perfil → Senhas de aplicativo). Salve e use **Testar acesso salvo**.
- Campo de chave ou senha em branco mantém o valor salvo.
- Trocar o endereço de um site apaga a senha salva dele.

## Publicar
1. Escolha o arquivo `.md` (até 200 KB). Um `# Título` na primeira linha vira o título; sem ele, vale o nome do arquivo.
2. Marque os sites e escolha o tom, a versão em inglês e onde ela vai.
3. Opcional: **Criar como rascunho**, para testar.
4. Clique em **Publique** e mantenha a página aberta até aparecerem os links.

O tom **original** mantém o texto em português como está; a IA só descreve as imagens e escolhe onde colocá-las.

## Se algo falhar
- **Tentar de novo** continua de onde parou, desde que a página não seja recarregada.
- Depois de recarregar, confira no WordPress o que já saiu antes de publicar outra vez, para não duplicar.
- Uma falha de conexão no meio de um envio pode deixar imagem ou post repetido no WordPress; vale conferir.
- **Senha esquecida:** em `publi-data/config.json`, deixe `"senha": ""` e refaça o primeiro acesso.

## Custos
Cada publicação consome a API: uma chamada de texto por idioma e três imagens por site.
