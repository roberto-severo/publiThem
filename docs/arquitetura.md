# Arquitetura

PHP puro, sem banco de dados e sem dependências externas.

| Arquivo | Função |
| --- | --- |
| `publi/index.php` | Telas: primeiro acesso, login, configurações e publicação |
| `publi/api.php` | Ações em JSON: `testar`, `criar`, `passo` |
| `publi/lib.php` | Configuração, sessão, HTTP, WordPress, IA e conversão de Markdown |
| `publi/app.js` | Executa os passos em sequência e lista os links |
| `publi/estilo.css`, `logo.svg` | Design system Fábrica de Serviços |

## Fluxo
1. `criar` testa o acesso a cada site, guarda o trabalho e devolve a lista de passos.
2. Cada `passo` faz uma coisa só, para não estourar o tempo do servidor: `texto:pt|en`, `imagem:capa|img1|img2` (gera e envia ao WordPress) e `post:pt|en`.
3. O resultado de cada passo é gravado; um passo já concluído não se repete.

## Integrações
- WordPress REST API via `?rest_route=`, com senha de aplicativo.
- Anthropic `/v1/messages`; OpenAI `/v1/chat/completions` e `/v1/images/generations`.
- A IA responde em blocos `===NOME===` (título, texto, descrições das imagens).

## Dados (`publi-data/`, fora da área pública)
- `config.json`: hash da senha, chaves de API e senhas de aplicativo. As chaves ficam em texto puro, protegidas por permissão 0600.
- `jobs/`: textos e links de cada publicação; limpeza após 30 dias, na publicação seguinte.
- `tentativas.json`: bloqueia o login após 10 erros em 15 minutos.

## Segurança
Token CSRF, cookie `HttpOnly`/`SameSite=Strict`, HTML do `.md` escapado, HTTPS obrigatório e `noindex`.

## Manutenção
- **Novo site:** acrescente uma entrada em `config_padrao()` (`lib.php`); só WordPress.
- **Novo tom:** acrescente em `TONS` (`lib.php`).
- **Atualizar no servidor:** substitua os arquivos de `publi/` e altere `VERSAO`. Não mexa em `publi-data/`.
- **Teste:** `python3 teste/e2e.py` usa WordPress e IA simulados. A variável `PUBLI_TESTE` redireciona a IA e permite HTTP; nunca a defina no servidor.
