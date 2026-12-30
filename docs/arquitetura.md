# Arquitetura (0.2)

## Página (`publi/`)
HTML, CSS e JavaScript fixos, sem servidor e sem dados guardados. O `.md` é lido no navegador e não vai para o servidor.

| Arquivo | Função |
| --- | --- |
| `index.html` | Tela, com o design system Fábrica de Serviços |
| `app.js` | Lista de sites e tons, montagem do pedido, abertura do Claude |
| `estilo.css`, `logo.svg` | Visual |
| `.htaccess` | HTTPS, `index.html` como página inicial, bloqueio de `.php` |

O pedido é texto simples: cabeçalho, linhas `nome | url | tom | inglês` e o Markdown entre marcadores. Ele vai em `https://claude.ai/new?q=…` (ou `claude://claude.ai/new?q=…`, no app) quando tem até 12.000 caracteres, porque o Claude corta o `q` por volta de 14.000; e sempre vai também para a área de transferência.

## Skill (`skill/publicador/SKILL.md`)
O Claude escreve cada versão, desenha as imagens em SVG e, no Chrome do Roberto, abre `wp-admin/post-new.php` de cada site. Ali usa `wp.apiFetch` (a API REST do WordPress com a sessão de administrador já aberta) para:
1. converter cada SVG em JPEG num canvas e enviar a `/wp/v2/media`;
2. criar o post em `/wp/v2/posts` com título, HTML, `featured_media` e `status`.

Não há chaves de API, senhas de aplicativo nem acesso à hospedagem.

## Manutenção
- **Novo site:** acrescente em `SITES` (`app.js`) e na tabela de sites da skill, e refaça `skill/publicador.zip` (ver `docs/skill.md`).
- **Novo tom:** acrescente em `TONS` (`app.js`).
- **Atualizar no servidor:** substitua os arquivos de `publi/` e troque o `?v=` dos links.

## Repositório

| Pasta | Conteúdo |
| --- | --- |
| `publi/` | A página que vai para `rsevero.com/publi` |
| `skill/publicador/` | O texto da skill |
| `skill/publicador.zip` | O pacote da skill para enviar ao Claude |
| `docs/` | Esta documentação |
