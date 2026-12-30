<?php
// Simula WordPress, Anthropic e OpenAI para o teste local.
$u = $_SERVER['REQUEST_URI'];
$corpo = file_get_contents('php://input');
$rota = $_GET['rest_route'] ?? parse_url($u, PHP_URL_PATH);
file_put_contents(getenv('MOCK_LOG'), json_encode(['rota' => $rota, 'metodo' => $_SERVER['REQUEST_METHOD'], 'corpo' => str_contains($rota, 'media') ? '(img)' : $corpo]) . "\n", FILE_APPEND);
header('Content-Type: application/json');
if (str_contains($rota, 'users/me')) echo json_encode(['name' => 'Teste', 'capabilities' => ['publish_posts' => true]]);
elseif (str_contains($rota, '/v1/messages')) echo json_encode(['content' => [['type' => 'text', 'text' => "===TITULO===\nTítulo novo\n===TEXTO===\nUm **parágrafo**.\n\n[[IMG1]]\n\nDois <script>x</script>.\n\n[[IMG2]]\n\n- item\n===CAPA===\ncapa\n===IMG1===\num\n===IMG2===\ndois"]]]);
elseif (str_contains($rota, 'images')) echo json_encode(['data' => [['b64_json' => base64_encode('jpg')]]]);
elseif (str_contains($rota, 'media')) echo json_encode(['id' => 7, 'source_url' => 'https://exemplo.test/i.jpg']);
elseif (str_contains($rota, 'posts')) echo json_encode(['link' => 'https://exemplo.test/post-' . rand(100, 999)]);
