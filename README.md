# publiThem — Publicador

Publica um texto `.md` em vários blogs WordPress, com tom ajustado por site, versão opcional em inglês e três imagens (capa e duas no texto). Um projeto Fábrica de Serviços.

Desde a versão 0.2 não há chaves de API nem senhas guardadas:

1. A página `rsevero.com/publi` (`publi/`) recebe o `.md` e as escolhas e abre o Claude com o pedido pronto.
2. O Claude, seguindo a skill `publicador` (`skill/publicador/SKILL.md`), escreve as versões, desenha as imagens e publica pelo Claude in Chrome, no painel de cada WordPress em que o Roberto já está logado.

## Documentação

- [Guia de uso](docs/uso.md)
- [A skill "publicador": instalar, conferir e mudar](docs/skill.md)
- [Arquitetura](docs/arquitetura.md)
- [Histórico, decisões e próximos passos](docs/roteiro.md)
