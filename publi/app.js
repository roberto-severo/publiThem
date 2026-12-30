const csrf = document.querySelector('meta[name=csrf]').content;
const $ = (s, el = document) => el.querySelector(s);

async function api(dados) {
  const r = await fetch('api.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': csrf }, body: JSON.stringify(dados) });
  let j;
  try { j = await r.json(); } catch { throw new Error('O servidor não respondeu como esperado (erro ' + r.status + ').'); }
  if (!r.ok) throw new Error(j.erro || 'Erro ' + r.status);
  return j;
}

document.querySelectorAll('.testar').forEach(b => b.addEventListener('click', async () => {
  const out = b.nextElementSibling;
  out.textContent = 'Testando…';
  try { const j = await api({ acao: 'testar', site: b.dataset.site }); out.textContent = 'Acesso ok: ' + j.nome; }
  catch (e) { out.textContent = e.message; }
}));

const form = $('#publicar');
if (form) {
  form.querySelectorAll('.linha').forEach(l => $('.en', l).addEventListener('change', e => { $('.modo', l).disabled = !e.target.checked; }));
  let job, passos, i;

  async function rodar() {
    $('#repetir').hidden = true;
    $('#estado').textContent = 'Publicando';
    try {
      for (; i < passos.length; i++) {
        const p = passos[i];
        const nome = form.querySelector('.linha[data-site="' + p.site + '"]').dataset.nome;
        $('#detalhe').textContent = `${i + 1} de ${passos.length} · ${nome}: ${p.rotulo}…`;
        const r = await api({ acao: 'passo', job, site: p.site, passo: p.passo });
        if (r.link) {
          const li = document.createElement('li');
          const a = document.createElement('a');
          a.href = a.textContent = r.link;
          a.target = '_blank';
          a.rel = 'noopener';
          li.append(nome + (p.passo === 'post:en' ? ' (inglês)' : '') + ': ', a);
          $('#links').append(li);
          $('#copiar').hidden = false;
        }
      }
      $('#estado').textContent = $('#rascunho').checked ? 'Rascunhos criados' : 'Tudo publicado';
      $('#detalhe').textContent = '';
    } catch (e) {
      $('#estado').textContent = 'Parou antes de terminar';
      $('#detalhe').textContent = e.message;
      $('#repetir').hidden = false;
    }
  }

  form.addEventListener('submit', async ev => {
    ev.preventDefault();
    const sites = [...form.querySelectorAll('.linha')].filter(l => $('.on', l).checked)
      .map(l => ({ id: l.dataset.site, tom: $('.tom', l).value, en: $('.en', l).checked, modo: $('.modo', l).value }));
    const arq = $('#arquivo').files[0];
    const botao = $('.principal', form);
    botao.disabled = true;
    $('#andamento').hidden = false;
    $('#links').replaceChildren();
    $('#copiar').hidden = true;
    $('#estado').textContent = 'Conferindo os acessos';
    $('#detalhe').textContent = '';
    try {
      const r = await api({ acao: 'criar', md: await arq.text(), arquivo: arq.name.replace(/\.[^.]+$/, ''), sites, rascunho: $('#rascunho').checked });
      job = r.job; passos = r.passos; i = 0;
      await rodar();
      if (i < passos.length) return;
    } catch (e) {
      $('#estado').textContent = 'Não comecei';
      $('#detalhe').textContent = e.message;
    }
    botao.disabled = false;
  });

  $('#repetir').addEventListener('click', async () => { await rodar(); if (i >= passos.length) $('.principal', form).disabled = false; });
  $('#copiar').addEventListener('click', async () => {
    await navigator.clipboard.writeText([...document.querySelectorAll('#links a')].map(a => a.href).join('\n'));
    $('#copiar').textContent = 'Copiado';
  });
}
