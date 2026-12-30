const VERSAO = '0.2.2';
const TONS = ['original', 'cômico', 'profissional', 'sério', 'despojado', 'ácido', 'irônico'];
const SITES = [
  { id: 'severidades', nome: 'Blog Severidades', url: 'https://rsevero.com/blog', tom: 'irônico' },
  { id: 'podcast', nome: 'Podcast pessoal', url: 'https://rsevero.com/podcast', tom: 'despojado' },
  { id: 'jabuticaba', nome: 'Blog do Jabuticaba Linux', url: 'https://blog.jabuticabalinux.com.br', tom: 'cômico' },
  { id: 'opengroup', nome: 'Blog do The Open Group', url: 'https://opengroup.com.br/blog', tom: 'profissional' },
];
const $ = (s, el = document) => el.querySelector(s);

function el(tag, attrs = {}, ...filhos) {
  const n = document.createElement(tag);
  for (const [k, v] of Object.entries(attrs)) {
    if (k === 'class') n.className = v;
    else if (typeof v === 'boolean') n[k] = v;
    else n.setAttribute(k, v);
  }
  n.append(...filhos);
  return n;
}

const lista = $('#sites');
for (const s of SITES) {
  const tom = el('select', { class: 'tom' }, ...TONS.map(t => el('option', { value: t, selected: t === s.tom }, t)));
  const modo = el('select', { class: 'modo', disabled: true },
    el('option', { value: 'mesmo' }, 'No mesmo post'), el('option', { value: 'separado' }, 'Em outro post'));
  const en = el('input', { type: 'checkbox', class: 'en' });
  en.addEventListener('change', () => { modo.disabled = !en.checked; });
  lista.append(el('div', { class: 'linha', 'data-site': s.id },
    el('label', { class: 'site' }, el('input', { type: 'checkbox', class: 'on' }),
      el('span', {}, el('b', {}, s.nome), el('small', {}, s.url.replace('https://', '')))),
    el('label', {}, 'Tom', tom),
    el('label', { class: 'marcar' }, en, ' Versão em inglês'),
    el('label', {}, 'Onde vai o inglês', modo)));
}

function erro(msg) { $('#erro').textContent = msg; $('#erro').hidden = !msg; }

const LIMITE_LINK = 12000; // o Claude corta textos longos no endereço
let md = '', nomeArq = '';

$('#arquivo').addEventListener('change', async () => {
  erro('');
  const arq = $('#arquivo').files[0];
  md = ''; nomeArq = arq ? arq.name : '';
  if (!arq) return;
  if (arq.size > 300000) return erro('O arquivo passa de 300 KB.');
  md = (await arq.text()).replace(/\r\n?/g, '\n').trim();
  if (!md) erro('O arquivo está vazio.');
});

function copiar(texto) {
  return navigator.clipboard.writeText(texto).then(() => true, () => false);
}

function montarPedido() {
  const escolhidos = [...lista.querySelectorAll('.linha')].filter(l => $('.on', l).checked);
  if (!md) throw new Error('Escolha o arquivo .md.');
  if (!escolhidos.length) throw new Error('Marque pelo menos um site.');
  const linhas = escolhidos.map(l => {
    const s = SITES.find(x => x.id === l.dataset.site);
    const en = $('.en', l).checked ? ($('.modo', l).value === 'separado' ? 'sim, em outro post' : 'sim, no mesmo post') : 'não';
    return `- ${s.nome} | ${s.url} | tom: ${$('.tom', l).value} | inglês: ${en}`;
  });
  return [
    `PUBLICADOR ${VERSAO} — pedido de publicação`,
    'Use a skill "publicador" para executar este pedido.',
    '',
    `Arquivo: ${nomeArq}`,
    `Criar como rascunho: ${$('#rascunho').checked ? 'sim' : 'não'}`,
    'Sites:',
    ...linhas,
    '',
    '===== TEXTO ORIGINAL (Markdown) =====',
    md,
    '===== FIM DO TEXTO =====',
  ].join('\n');
}

function link(base, pedido) {
  return pedido.length <= LIMITE_LINK ? `${base}?q=${encodeURIComponent(pedido)}` : base;
}

$('#publicar').addEventListener('submit', ev => {
  ev.preventDefault();
  erro('');
  let pedido;
  try { pedido = montarPedido(); } catch (e) { return erro(e.message); }
  const curto = pedido.length <= LIMITE_LINK;
  copiar(pedido); // antes de abrir a aba: depois, esta página perde o foco e o navegador recusa a cópia
  window.open(link('https://claude.ai/new', pedido), '_blank', 'noopener');
  $('#pedido').textContent = pedido;
  $('#app').href = link('claude://claude.ai/new', pedido);
  const colar = /Mac|iPhone|iPad/.test(navigator.platform) ? 'Cmd+V' : 'Ctrl+V';
  $('#pronto h2').textContent = curto ? 'Pedido aberto no Claude' : 'Falta colar o pedido no Claude';
  $('#envio').textContent = curto
    ? 'O pedido costuma ser enviado sozinho. Se ele ainda estiver na caixa de mensagem, clique em enviar.'
    : `Cole o pedido com ${colar} e envie. Ele já foi copiado; é longo demais para ir preenchido.`;
  const nomes = [...lista.querySelectorAll('.linha')].filter(l => $('.on', l).checked)
    .map(l => SITES.find(x => x.id === l.dataset.site).nome);
  const onde = new Intl.ListFormat('pt-BR').format(nomes);
  const fazer = $('#rascunho').checked ? 'salvar os rascunhos em' : 'publicar em';
  $('#resultado').textContent = `Aguarde os links na conversa. O Claude vai escrever os textos, desenhar as imagens e ${fazer}: ${onde}.`;
  $('#copiar').textContent = 'Copie o pedido';
  $('#pronto').hidden = false;
  $('#pronto').scrollIntoView({ block: 'nearest' });
});

$('#copiar').addEventListener('click', async () => {
  $('#copiar').textContent = (await copiar($('#pedido').textContent)) ? 'Pedido copiado' : 'Não consegui copiar: use "Ver o pedido", abaixo,';
});
