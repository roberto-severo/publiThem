# publiThem — Publicador 0.1

Publica um texto `.md` em vários blogs WordPress, com tom ajustado por site, versão opcional em inglês e três imagens (capa e duas no texto). Um projeto Fábrica de Serviços.

## Requisitos

- PHP 8.1+ com `curl` e `mbstring`
- Chave da OpenAI (imagens) e, opcionalmente, da Anthropic (texto)
- Uma senha de aplicativo em cada WordPress

## Instalação

1. Copie a pasta `publi/` para o `public_html` do site.
2. Abra `/publi` no navegador. O código de instalação fica em `publi-data/codigo-instalacao.txt`, ao lado do `public_html`.
3. Crie a senha e preencha as Configurações.

Chaves e senhas ficam em `publi-data/`, fora da área pública, e não entram neste repositório.

## Teste local

`python3 teste/e2e.py` simula WordPress e IA (precisa das portas 8910 e 8911).

## Documentação

- [Guia de uso](docs/uso.md)
- [Arquitetura](docs/arquitetura.md)
- [Histórico, decisões e próximos passos](docs/roteiro.md)
