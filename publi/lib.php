<?php
// Publicador 0.1 — Fábrica de Serviços
const VERSAO = '0.1';
const TONS = ['original', 'cômico', 'profissional', 'sério', 'despojado', 'ácido', 'irônico'];

// Fica fora do public_html: chaves e senhas nunca são servidas pela web.
function dados_dir(): string {
    $d = getenv('PUBLI_DATA') ?: dirname(__DIR__, 2) . '/publi-data';
    if (!is_dir($d)) mkdir($d, 0700, true);
    if (!is_dir("$d/jobs")) mkdir("$d/jobs", 0700, true);
    return $d;
}
function ler_json(string $arq, array $padrao = []): array {
    if (!is_file($arq)) return $padrao;
    $v = json_decode((string) file_get_contents($arq), true);
    return is_array($v) ? $v : $padrao;
}
function gravar_json(string $arq, array $v): void {
    $tmp = "$arq.tmp";
    if (file_put_contents($tmp, json_encode($v, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX) === false) {
        throw new RuntimeException('Não consegui gravar os dados no servidor.');
    }
    chmod($tmp, 0600);
    rename($tmp, $arq);
}
function config_padrao(): array {
    return [
        'senha' => '',
        'ia' => ['anthropic_key' => '', 'openai_key' => '', 'modelo_anthropic' => 'claude-sonnet-5-6',
                 'modelo_openai' => 'gpt-5.6', 'modelo_imagem' => 'gpt-image-2.5-flare'],
        'sites' => [
            'severidades' => ['nome' => 'Blog Severidades', 'url' => 'https://rsevero.com/blog', 'usuario' => '', 'senha_app' => '', 'tom' => 'irônico'],
            'podcast' => ['nome' => 'Podcast pessoal', 'url' => 'https://rsevero.com/podcast', 'usuario' => '', 'senha_app' => '', 'tom' => 'despojado'],
            'jabuticaba' => ['nome' => 'Blog do Jabuticaba Linux', 'url' => 'https://blog.jabuticabalinux.com.br', 'usuario' => '', 'senha_app' => '', 'tom' => 'cômico'],
            'opengroup' => ['nome' => 'Blog do The Open Group', 'url' => 'https://opengroup.com.br/blog', 'usuario' => '', 'senha_app' => '', 'tom' => 'profissional'],
        ],
    ];
}
function config(): array { return array_replace_recursive(config_padrao(), ler_json(dados_dir() . '/config.json')); }
function salvar_config(array $c): void { gravar_json(dados_dir() . '/config.json', $c); }

function sessao(): void {
    ini_set('session.use_strict_mode', '1');
    session_name('publi');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
function logado(): bool { return !empty($_SESSION['ok']); }
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function codigo_instalacao(): string {
    $arq = dados_dir() . '/codigo-instalacao.txt';
    if (!is_file($arq)) { file_put_contents($arq, bin2hex(random_bytes(6)) . "\n"); chmod($arq, 0600); }
    return trim((string) file_get_contents($arq));
}
// Bloqueia tentativas repetidas de senha ou código.
function tentativas_ok(): bool {
    $t = ler_json(dados_dir() . '/tentativas.json');
    return count(array_filter($t, fn($x) => $x > time() - 900)) < 10;
}
function registrar_falha(): void {
    $arq = dados_dir() . '/tentativas.json';
    $t = array_values(array_filter(ler_json($arq), fn($x) => $x > time() - 900));
    $t[] = time();
    gravar_json($arq, $t);
    sleep(1);
}

function http(string $metodo, string $url, array $cabecalhos, ?string $corpo = null): array {
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_CUSTOMREQUEST => $metodo, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $cabecalhos,
        CURLOPT_CONNECTTIMEOUT => 20, CURLOPT_TIMEOUT => 280, CURLOPT_USERAGENT => 'Publicador/' . VERSAO]);
    if ($corpo !== null) curl_setopt($c, CURLOPT_POSTFIELDS, $corpo);
    $r = curl_exec($c);
    if ($r === false) throw new RuntimeException('Falha de conexão: ' . curl_error($c));
    $status = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
    $j = json_decode($r, true);
    if ($status < 200 || $status >= 300) {
        $msg = $j['error']['message'] ?? $j['message'] ?? mb_substr(strip_tags($r), 0, 200);
        throw new RuntimeException("Erro $status em " . parse_url($url, PHP_URL_HOST) . ': ' . $msg);
    }
    if (!is_array($j)) throw new RuntimeException('Resposta inesperada de ' . parse_url($url, PHP_URL_HOST));
    return $j;
}

// ---------- WordPress ----------
function wp(array $site, string $metodo, string $rota, array $cabecalhos = [], ?string $corpo = null): array {
    if ($site['usuario'] === '' || $site['senha_app'] === '') throw new RuntimeException("Falta configurar o acesso de {$site['nome']}.");
    if (!str_starts_with($site['url'], 'https://') && !getenv('PUBLI_TESTE')) throw new RuntimeException('O endereço do site precisa começar com https://');
    $cabecalhos[] = 'Authorization: Basic ' . base64_encode($site['usuario'] . ':' . $site['senha_app']);
    return http($metodo, rtrim($site['url'], '/') . '/?rest_route=' . $rota, $cabecalhos, $corpo);
}

// ---------- IA ----------
function ia_base(string $padrao): string { return getenv('PUBLI_TESTE') ? getenv('PUBLI_TESTE') : $padrao; }

function ia_texto(array $ia, string $sistema, string $pedido): string {
    if ($ia['anthropic_key'] !== '') {
        $j = http('POST', ia_base('https://api.anthropic.com') . '/v1/messages',
            ['content-type: application/json', 'x-api-key: ' . $ia['anthropic_key'], 'anthropic-version: 2023-06-01'],
            json_encode(['model' => $ia['modelo_anthropic'], 'max_tokens' => 16000, 'system' => $sistema,
                         'messages' => [['role' => 'user', 'content' => $pedido]]]));
        if (($j['stop_reason'] ?? '') === 'max_tokens') throw new RuntimeException('Texto longo demais: a IA cortou a resposta.');
        $t = '';
        foreach ($j['content'] ?? [] as $b) if (($b['type'] ?? '') === 'text') $t .= $b['text'];
        return $t;
    }
    if ($ia['openai_key'] !== '') {
        $j = http('POST', ia_base('https://api.openai.com') . '/v1/chat/completions',
            ['content-type: application/json', 'authorization: Bearer ' . $ia['openai_key']],
            json_encode(['model' => $ia['modelo_openai'], 'messages' => [
                ['role' => 'system', 'content' => $sistema], ['role' => 'user', 'content' => $pedido]]]));
        if (($j['choices'][0]['finish_reason'] ?? '') === 'length') throw new RuntimeException('Texto longo demais: a IA cortou a resposta.');
        return (string) ($j['choices'][0]['message']['content'] ?? '');
    }
    throw new RuntimeException('Falta a chave da IA em Configurações.');
}

function ia_imagem(array $ia, string $descricao, string $tom): string {
    if ($ia['openai_key'] === '') throw new RuntimeException('Para gerar imagens, informe a chave da OpenAI em Configurações.');
    $j = http('POST', ia_base('https://api.openai.com') . '/v1/images/generations',
        ['content-type: application/json', 'authorization: Bearer ' . $ia['openai_key']],
        json_encode(['model' => $ia['modelo_imagem'], 'size' => '1536x1024', 'quality' => 'medium', 'output_format' => 'jpeg',
            'prompt' => "Ilustração editorial para um post de blog, em tom $tom, sem nenhum texto, letra ou logotipo. Cena: $descricao"]));
    $bin = base64_decode((string) ($j['data'][0]['b64_json'] ?? ''), true);
    if (!$bin) throw new RuntimeException('A IA não devolveu a imagem.');
    return $bin;
}

function campos(string $resposta): array {
    $partes = preg_split('/^\s*===([A-Z0-9]+)===\s*$/m', $resposta, -1, PREG_SPLIT_DELIM_CAPTURE);
    $r = [];
    for ($i = 1; $i + 1 < count($partes); $i += 2) $r[$partes[$i]] = trim($partes[$i + 1]);
    return $r;
}

// ---------- Markdown ----------
function separar_titulo(string $md, string $reserva): array {
    $md = str_replace(["\r\n", "\r"], "\n", preg_replace('/^\xEF\xBB\xBF/', '', $md));
    $md = preg_replace('/\A---\n.*?\n---\n/s', '', $md);
    if (preg_match('/\A\s*#\s+(.+)\n?/', $md, $m)) return [trim($m[1]), trim(substr($md, strlen($m[0])))];
    return [$reserva, trim($md)];
}
function md_linha(string $s): string {
    $guardados = [];
    $guardar = function (string $html) use (&$guardados) { $guardados[] = $html; return "\x1A" . (count($guardados) - 1) . "\x1A"; };
    $s = preg_replace_callback('/`([^`]+)`/', fn($m) => $guardar('<code>' . e($m[1]) . '</code>'), $s);
    $s = preg_replace_callback('/(!?)\[([^\]]*)\]\((https?:\/\/[^\s)]+)\)/', fn($m) => $guardar($m[1]
        ? '<img src="' . e($m[3]) . '" alt="' . e($m[2]) . '">'
        : '<a href="' . e($m[3]) . '">' . e($m[2]) . '</a>'), $s);
    $s = e($s);
    $s = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $s);
    $s = preg_replace('/(?<![\*\w])\*(?!\s)(.+?)(?<!\s)\*(?![\*\w])/', '<em>$1</em>', $s);
    $s = preg_replace('/(?<!\w)_(?!\s)(.+?)(?<!\s)_(?!\w)/', '<em>$1</em>', $s);
    return preg_replace_callback("/\x1A(\d+)\x1A/", fn($m) => $guardados[(int) $m[1]] ?? '', $s);
}
// Devolve blocos [tipo, html]; tipo: p, outro, img1, img2
function md_blocos(string $md): array {
    $linhas = explode("\n", str_replace("\r", '', $md));
    $b = [];
    $n = count($linhas);
    for ($i = 0; $i < $n;) {
        $l = $linhas[$i];
        if (trim($l) === '') { $i++; continue; }
        if (preg_match('/^\s*\[\[IMG([12])\]\]\s*$/', $l, $m)) { $b[] = ['img' . $m[1], '']; $i++; continue; }
        if (preg_match('/^```/', $l)) {
            $cod = [];
            for ($i++; $i < $n && !preg_match('/^```/', $linhas[$i]); $i++) $cod[] = $linhas[$i];
            $i++;
            $b[] = ['outro', '<pre><code>' . e(implode("\n", $cod)) . '</code></pre>'];
            continue;
        }
        if (preg_match('/^(#{1,6})\s+(.*)$/', $l, $m)) {
            $h = max(2, strlen($m[1]));
            $b[] = ['outro', "<h$h>" . md_linha($m[2]) . "</h$h>"]; $i++; continue;
        }
        if (preg_match('/^\s*(-{3,}|\*{3,})\s*$/', $l)) { $b[] = ['outro', '<hr>']; $i++; continue; }
        foreach (['ul' => '/^\s*[-*+]\s+(.*)$/', 'ol' => '/^\s*\d+[.)]\s+(.*)$/'] as $tag => $re) {
            if (preg_match($re, $l)) {
                $itens = '';
                for (; $i < $n && preg_match($re, $linhas[$i], $m); $i++) $itens .= '<li>' . md_linha($m[1]) . '</li>';
                $b[] = ['outro', "<$tag>$itens</$tag>"];
                continue 2;
            }
        }
        if (preg_match('/^>/', $l)) {
            $q = [];
            for (; $i < $n && preg_match('/^>\s?(.*)$/', $linhas[$i], $m); $i++) $q[] = $m[1];
            $b[] = ['outro', '<blockquote><p>' . md_linha(implode(' ', $q)) . '</p></blockquote>'];
            continue;
        }
        $p = [$l];
        for ($i++; $i < $n && trim($linhas[$i]) !== '' && !preg_match('/^(#{1,6}\s|```|>|\s*[-*+]\s|\s*\d+[.)]\s|\s*\[\[IMG)/', $linhas[$i]); $i++) $p[] = $linhas[$i];
        $b[] = ['p', '<p>' . md_linha(implode(' ', $p)) . '</p>'];
    }
    return $b;
}
// Coloca as duas imagens no texto: nas marcas da IA ou depois dos parágrafos indicados.
function montar_html(string $md, array $figuras, array $posicoes = []): string {
    $blocos = md_blocos($md);
    $tipos = array_column($blocos, 0);
    $total = count(array_keys($tipos, 'p'));
    $pos1 = min(max(1, (int) ($posicoes[0] ?? 2)), max(1, $total));
    $pos2 = min(max($pos1 + 1, (int) ($posicoes[1] ?? $pos1 + 2)), max(1, $total));
    $depois = [];
    if (!in_array('img1', $tipos)) $depois[$pos1][] = 'img1';
    if (!in_array('img2', $tipos)) $depois[$pos2][] = 'img2';
    $html = '';
    $p = 0;
    $usadas = [];
    $fig = function (string $k) use ($figuras, &$usadas) {
        if (isset($usadas[$k])) return '';
        $usadas[$k] = true;
        return $figuras[$k] ?? '';
    };
    foreach ($blocos as [$tipo, $h]) {
        if ($tipo === 'img1' || $tipo === 'img2') { $html .= $fig($tipo); continue; }
        $html .= $h . "\n";
        if ($tipo === 'p') foreach ($depois[++$p] ?? [] as $k) $html .= $fig($k);
    }
    return $html . $fig('img1') . $fig('img2');
}
