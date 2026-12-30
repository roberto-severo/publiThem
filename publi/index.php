<?php
require __DIR__ . '/lib.php';
header('X-Frame-Options: DENY');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
sessao();
$c = config();
$pag = $_GET['p'] ?? '';
$erro = '';
$aviso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) { http_response_code(403); exit('Sessão expirada. Recarregue a página.'); }
    $f = $_POST['f'] ?? '';
    if ($f === 'instalar' && $c['senha'] === '') {
        if (!tentativas_ok()) $erro = 'Muitas tentativas. Aguarde 15 minutos.';
        elseif (!hash_equals(codigo_instalacao(), trim($_POST['codigo'] ?? ''))) { registrar_falha(); $erro = 'Código de instalação incorreto.'; }
        elseif (strlen($_POST['senha'] ?? '') < 10) $erro = 'Use uma senha com 10 caracteres ou mais.';
        else {
            $c['senha'] = password_hash($_POST['senha'], PASSWORD_DEFAULT);
            salvar_config($c);
            unlink(dados_dir() . '/codigo-instalacao.txt');
            session_regenerate_id(true);
            $_SESSION['ok'] = true;
            header('Location: ?p=config');
            exit;
        }
    } elseif ($f === 'entrar') {
        if (!tentativas_ok()) $erro = 'Muitas tentativas. Aguarde 15 minutos.';
        elseif (!password_verify($_POST['senha'] ?? '', $c['senha'])) { registrar_falha(); $erro = 'Senha incorreta.'; }
        else { session_regenerate_id(true); $_SESSION['ok'] = true; header('Location: ./'); exit; }
    } elseif ($f === 'sair') {
        $_SESSION = [];
        session_destroy();
        header('Location: ./');
        exit;
    } elseif ($f === 'config' && logado()) {
        foreach (['anthropic_key', 'openai_key'] as $k) {
            if (trim($_POST[$k] ?? '') !== '') $c['ia'][$k] = trim($_POST[$k]);
        }
        foreach (['modelo_anthropic', 'modelo_openai', 'modelo_imagem'] as $k) {
            if (trim($_POST[$k] ?? '') !== '') $c['ia'][$k] = trim($_POST[$k]);
        }
        foreach ($c['sites'] as $id => &$s) {
            $novo = $_POST['site'][$id] ?? [];
            $url = rtrim(trim($novo['url'] ?? ''), '/');
            if ($url !== '' && $url !== $s['url']) {
                if (!str_starts_with($url, 'https://')) { $erro = 'Os endereços precisam começar com https://'; continue; }
                $s['url'] = $url;
                $s['senha_app'] = ''; // endereço novo: a senha não segue para outro servidor
            }
            $s['usuario'] = trim($novo['usuario'] ?? '');
            if (trim($novo['senha_app'] ?? '') !== '') $s['senha_app'] = trim($novo['senha_app']);
        }
        unset($s);
        salvar_config($c);
        if (!$erro) $aviso = 'Configurações salvas.';
        $pag = 'config';
    }
}
if ($c['senha'] === '') codigo_instalacao();
$csrf = '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf" content="<?= e($_SESSION['csrf']) ?>">
<title>Publicador — Fábrica de Serviços</title>
<link rel="icon" href="logo.svg" type="image/svg+xml">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&family=Inter:wght@400;600&display=swap">
<link rel="stylesheet" href="estilo.css?v=<?= VERSAO ?>">
</head>
<body>
<header>
  <a class="marca" href="./"><img src="logo.svg" alt="" width="48" height="48"><span><b>FÁBRICA</b><i>DE SERVIÇOS</i></span></a>
  <?php if (logado()): ?>
  <nav>
    <a href="./">Publicar</a>
    <a href="?p=config">Configurações</a>
    <form method="post"><?= $csrf ?><input type="hidden" name="f" value="sair"><button class="link">Sair</button></form>
  </nav>
  <?php endif ?>
</header>
<main>
<?php if ($erro): ?><p class="erro" role="alert"><?= e($erro) ?></p><?php endif ?>
<?php if ($aviso): ?><p class="aviso" role="status"><?= e($aviso) ?></p><?php endif ?>

<?php if ($c['senha'] === ''): ?>
  <h1>Primeiro acesso</h1>
  <section>
    <p>No Gerenciador de Arquivos da Hostinger, abra <code>domains/rsevero.com/publi-data/codigo-instalacao.txt</code> e copie o código.</p>
    <form method="post" class="coluna"><?= $csrf ?><input type="hidden" name="f" value="instalar">
      <label>Código de instalação<input name="codigo" required autocomplete="off"></label>
      <label>Crie uma senha (10 caracteres ou mais)<input type="password" name="senha" required minlength="10" autocomplete="new-password"></label>
      <button class="principal">Criar acesso</button>
    </form>
  </section>

<?php elseif (!logado()): ?>
  <h1>Publicador</h1>
  <section>
    <form method="post" class="coluna"><?= $csrf ?><input type="hidden" name="f" value="entrar">
      <label>Senha<input type="password" name="senha" required autocomplete="current-password"></label>
      <button class="principal">Entrar</button>
    </form>
  </section>

<?php elseif ($pag === 'config'): ?>
  <h1>Configurações</h1>
  <form method="post" autocomplete="off"><?= $csrf ?><input type="hidden" name="f" value="config">
    <section>
      <h2>Inteligência artificial</h2>
      <p class="nota">O texto usa a chave da Anthropic, se houver; senão, a da OpenAI. As imagens sempre usam a da OpenAI. Deixe em branco para manter a chave salva.</p>
      <div class="grade">
        <label>Chave da Anthropic <?= $c['ia']['anthropic_key'] ? '(salva)' : '' ?><input type="password" name="anthropic_key" autocomplete="new-password"></label>
        <label>Chave da OpenAI <?= $c['ia']['openai_key'] ? '(salva)' : '' ?><input type="password" name="openai_key" autocomplete="new-password"></label>
        <?php foreach (['modelo_anthropic' => 'Modelo de texto Anthropic', 'modelo_openai' => 'Modelo de texto OpenAI', 'modelo_imagem' => 'Modelo de imagem'] as $k => $r): ?>
        <label><?= $r ?><input name="<?= $k ?>" value="<?= e($c['ia'][$k]) ?>"></label>
        <?php endforeach ?>
      </div>
    </section>
    <?php foreach ($c['sites'] as $id => $s): ?>
    <section>
      <h2><?= e($s['nome']) ?></h2>
      <div class="grade">
        <label>Endereço do WordPress<input type="url" name="site[<?= $id ?>][url]" value="<?= e($s['url']) ?>"></label>
        <label>Usuário<input name="site[<?= $id ?>][usuario]" value="<?= e($s['usuario']) ?>"></label>
        <label>Senha de aplicativo <?= $s['senha_app'] ? '(salva)' : '' ?><input type="password" name="site[<?= $id ?>][senha_app]" autocomplete="new-password"></label>
      </div>
      <p><a href="<?= e($s['url']) ?>/wp-admin/profile.php#application-passwords-section" target="_blank" rel="noopener">Criar senha de aplicativo neste WordPress</a>
         · <button type="button" class="link testar" data-site="<?= $id ?>">Testar acesso salvo</button> <span aria-live="polite"></span></p>
    </section>
    <?php endforeach ?>
    <button class="principal">Salvar</button>
  </form>

<?php else: ?>
  <h1>Um texto, vários sites</h1>
  <form id="publicar">
    <section>
      <h2>1. Seu texto</h2>
      <label>Arquivo .md<input type="file" id="arquivo" accept=".md,.markdown,text/markdown" required></label>
    </section>
    <section>
      <h2>2. Onde publicar, em que tom e em que idioma</h2>
      <?php foreach ($c['sites'] as $id => $s): $ok = $s['usuario'] !== '' && $s['senha_app'] !== ''; ?>
      <div class="linha" data-site="<?= $id ?>" data-nome="<?= e($s['nome']) ?>">
        <label class="site"><input type="checkbox" class="on" <?= $ok ? '' : 'disabled' ?>>
          <span><b><?= e($s['nome']) ?></b><small><?= e(preg_replace('#^https://#', '', $s['url'])) ?><?= $ok ? '' : ' · falta configurar o acesso' ?></small></span></label>
        <label>Tom<select class="tom"><?php foreach (TONS as $t): ?><option <?= $t === $s['tom'] ? 'selected' : '' ?>><?= $t ?></option><?php endforeach ?></select></label>
        <label class="marcar"><input type="checkbox" class="en"> Versão em inglês</label>
        <label>Onde vai o inglês<select class="modo" disabled><option value="mesmo">No mesmo post</option><option value="separado">Em outro post</option></select></label>
      </div>
      <?php endforeach ?>
    </section>
    <label class="marcar"><input type="checkbox" id="rascunho"> Criar como rascunho (para testar sem ir ao ar)</label>
    <p><button class="principal">Publique</button></p>
  </form>
  <section id="andamento" hidden aria-live="polite">
    <h2 id="estado">Publicando</h2>
    <p id="detalhe"></p>
    <ul id="links"></ul>
    <p><button type="button" class="principal" id="repetir" hidden>Tentar de novo</button>
       <button type="button" class="link" id="copiar" hidden>Copiar todos os links</button></p>
  </section>
<?php endif ?>
</main>
<footer>Publicador <?= VERSAO ?> · Fábrica de Serviços</footer>
<script src="app.js?v=<?= VERSAO ?>"></script>
</body>
</html>
