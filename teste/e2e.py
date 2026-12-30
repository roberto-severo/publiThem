import json, os, re, subprocess, tempfile, time, urllib.request, http.cookiejar, urllib.parse, shutil

raiz = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
tmp = tempfile.mkdtemp()
env = dict(os.environ, PUBLI_DATA=tmp + '/dados', PUBLI_TESTE='http://127.0.0.1:8911', MOCK_LOG=tmp + '/mock.log',
           NO_PROXY='127.0.0.1', no_proxy='127.0.0.1')
for k in ['HTTP_PROXY', 'HTTPS_PROXY', 'http_proxy', 'https_proxy', 'ALL_PROXY', 'all_proxy']:
    env.pop(k, None)
procs = [subprocess.Popen(['php', '-S', '127.0.0.1:8911', raiz + '/teste/mock.php'], env=env, stderr=subprocess.DEVNULL),
         subprocess.Popen(['php', '-S', '127.0.0.1:8910', '-t', raiz + '/publi'], env=env, stderr=open(tmp + '/app.log', 'w'))]
time.sleep(1)
op = urllib.request.build_opener(urllib.request.ProxyHandler({}), urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
base = 'http://127.0.0.1:8910/'

def get(p=''):
    return op.open(base + p).read().decode()

def post(p, d):
    return op.open(base + p, urllib.parse.urlencode(d).encode()).read().decode()

def api(d, token):
    r = urllib.request.Request(base + 'api.php', json.dumps(d).encode(), {'X-CSRF': token, 'Content-Type': 'application/json'})
    try:
        return 200, json.load(op.open(r))
    except urllib.error.HTTPError as e:
        return e.code, json.load(e)

try:
    h = get()
    assert 'Primeiro acesso' in h
    token = re.search(r'name="csrf" content="(\w+)"', h).group(1)
    assert api({'acao': 'criar'}, token)[0] == 403, 'api sem login'
    assert 'incorreto' in post('', {'csrf': token, 'f': 'instalar', 'codigo': 'errado', 'senha': 'x' * 12})
    codigo = open(tmp + '/dados/codigo-instalacao.txt').read().strip()
    h = post('', {'csrf': token, 'f': 'instalar', 'codigo': codigo, 'senha': 'senha-de-teste-local'})
    assert 'Configurações' in h
    token = re.search(r'name="csrf" content="(\w+)"', h).group(1)
    cfg = {'csrf': token, 'f': 'config', 'anthropic_key': 'teste', 'openai_key': 'teste'}
    for s in ['severidades', 'jabuticaba']:
        cfg[f'site[{s}][url]'] = 'https://trocado.test'
        cfg[f'site[{s}][usuario]'] = 'u'
        cfg[f'site[{s}][senha_app]'] = 'p'
    post('?p=config', cfg)
    c = json.load(open(tmp + '/dados/config.json'))
    for s in ['severidades', 'jabuticaba']:
        c['sites'][s]['url'] = 'http://127.0.0.1:8911'
    json.dump(c, open(tmp + '/dados/config.json', 'w'))
    st, r = api({'acao': 'criar', 'md': '# Meu título\n\nPrimeiro.\n\nSegundo.\n\nTerceiro.', 'arquivo': 'a',
                 'sites': [{'id': 'severidades', 'tom': 'irônico', 'en': True, 'modo': 'separado'},
                           {'id': 'jabuticaba', 'tom': 'original', 'en': True, 'modo': 'mesmo'}]}, token)
    assert st == 200, r
    links = []
    for p in r['passos']:
        st, x = api({'acao': 'passo', 'job': r['job'], 'site': p['site'], 'passo': p['passo']}, token)
        assert st == 200, (p, x)
        if x.get('link'):
            links.append(x['link'])
    st, x = api({'acao': 'passo', 'job': r['job'], 'site': 'severidades', 'passo': 'post:pt'}, token)
    log = [json.loads(l) for l in open(tmp + '/mock.log')]
    posts = [json.loads(l['corpo']) for l in log if l['rota'] == '/wp/v2/posts']
    print('passos', len(r['passos']), 'links', len(links), 'posts criados', len(posts))
    for p in posts:
        print('---', p['title'], p['status'], p['featured_media'], '\n' + p['content'])
    print(open(tmp + '/app.log').read().count('Warning'), 'warnings')
finally:
    for p in procs:
        p.terminate()
    shutil.rmtree(tmp)
