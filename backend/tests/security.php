<?php

declare(strict_types=1);

/**
 * Testes de segurança de regressão: repete contra a API local os ataques da auditoria
 * e falha (exit 1) se algum voltar a funcionar.
 *
 * Pré-requisitos: MySQL com schema + seed (dev) e a API rodando com APP_ENV=dev.
 *   APP_ENV=dev php tests/security.php [http://127.0.0.1:8080/api]
 *
 * Cria os próprios dados (usuário temporário, e-mail aleatório) e apaga tudo no fim;
 * não bloqueia nem altera as contas do seed.
 */

use App\ApplicationBase\Database\PdoDatabase;
use Firebase\JWT\JWT;

require __DIR__ . '/../vendor/autoload.php';

if (getenv('APP_ENV') !== 'dev') {
    fwrite(STDERR, "Rode com APP_ENV=dev (usa o banco local para preparar e limpar os dados de teste).\n");
    exit(2);
}

$api = rtrim($argv[1] ?? 'http://127.0.0.1:8080/api', '/');
$config = require __DIR__ . '/../config/app.php';
$db = new PdoDatabase($config['database']);
$failures = 0;

function check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? '  ok    ' : '  FALHA ') . $name . ($ok || $detail === '' ? '' : " -> {$detail}") . "\n";
    $failures += $ok ? 0 : 1;
}

/** @return array{0:int,1:array<string,mixed>|null,2:float} status, json, segundos */
function http(string $method, string $url, ?array $json = null, ?string $token = null, ?array $multipart = null): array
{
    $ch = curl_init($url);
    $headers = $token ? ["Authorization: Bearer {$token}"] : [];
    if ($json !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($json));
    }
    if ($multipart !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $multipart);
    }
    curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true]);
    $start = microtime(true);
    $body = (string) curl_exec($ch);
    $elapsed = microtime(true) - $start;
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [$status, json_decode($body, true), $elapsed];
}

function login(string $api, string $email, string $password): array
{
    return http('POST', "{$api}/auth/login", ['email' => $email, 'password' => $password]);
}

$adminToken = login($api, 'admin@helpdesk.local', 'Admin@12345')[1]['data']['access_token'] ?? null;
$customerToken = login($api, 'cliente@helpdesk.local', 'Cliente@12345')[1]['data']['access_token'] ?? null;
if (!$adminToken || !$customerToken) {
    fwrite(STDERR, "Não consegui entrar com as contas do seed (API no ar? seed rodado? conta bloqueada pelo limite de tentativas?).\n");
    exit(2);
}

$suffix = bin2hex(random_bytes(4));
$tempEmail = "sec-test-{$suffix}@test.invalid";
$tempUserId = null;
$createdAttachmentIds = [];

try {
    echo "1. Token forjado\n";
    $claims = ['iss' => 'help-desk-api', 'aud' => 'help-desk-portal', 'iat' => time(), 'nbf' => time(), 'exp' => time() + 600, 'type' => 'access', 'sub' => '1', 'role' => 'admin', 'name' => 'x', 'email' => 'x'];
    $oldPublicSecret = 'change-me-in-production-please-use-a-long-random-string';
    [$s] = http('GET', "{$api}/users", null, JWT::encode($claims, $oldPublicSecret, 'HS256'));
    check('token assinado com o antigo segredo público é recusado', $s === 401, "status {$s}");
    [$s] = http('GET', "{$api}/users", null, JWT::encode(['iss' => 'outro-sistema'] + $claims, $config['jwt']['secret'], 'HS256'));
    check('token com emissor errado é recusado', $s === 401, "status {$s}");

    echo "1. Configuração falha fechada\n";
    // roda um PHP filho em "produção" (sem APP_ENV) sem passar pelo shell
    $runProd = static function (array $args, string $jwtSecret): array {
        $env = getenv();
        unset($env['APP_ENV']);
        $env['JWT_SECRET'] = $jwtSecret;
        $proc = proc_open(array_merge([PHP_BINARY], $args), [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);
        $out = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
        return [proc_close($proc), trim($out)];
    };
    $appConfig = var_export(__DIR__ . '/../config/app.php', true);
    [, $out] = $runProd(['-r', "try { require {$appConfig}; echo 'SUBIU'; } catch (RuntimeException \$e) { echo 'RECUSOU'; }"], '');
    check('produção sem JWT_SECRET não sobe', $out === 'RECUSOU', $out);
    [, $out] = $runProd(['-r', "\$c = require {$appConfig}; echo \$c['app']['debug'] ? 'DEBUG' : 'SEM-DEBUG';"], str_repeat('a', 40));
    check('produção sobe com debug desligado', $out === 'SEM-DEBUG', $out);

    echo "2. Seed\n";
    [$code, $out] = $runProd([__DIR__ . '/../bin/seed.php', 'a@x.invalid', 'Admin@12345', 'b@x.invalid', 'Analista@12345', 'c@x.invalid', 'Cliente@12345'], str_repeat('a', 40));
    check('seed fora de dev recusa as senhas públicas do README', $code !== 0 && str_contains($out, 'Fora de dev'), "exit {$code}: {$out}");

    echo "Preparando usuário temporário\n";
    [$s, $j] = http('POST', "{$api}/users", ['name' => 'Teste Segurança', 'email' => $tempEmail, 'role' => 'analyst', 'password' => 'Temp@' . $suffix], $adminToken);
    $tempUserId = $j['data']['id'] ?? null;
    check('usuário temporário criado', $s === 201 && $tempUserId !== null, "status {$s}");

    echo "6. Tempo de resposta do login\n";
    $avg = static function (string $email) use ($api): float {
        $t = 0.0;
        for ($i = 0; $i < 4; $i++) {
            $t += login($api, $email, "Errada@{$i}x")[2];
        }
        return $t / 4;
    };
    $existing = $avg($tempEmail);
    $missing = $avg("nao-existe-{$suffix}@test.invalid");
    check('e-mail inexistente leva tempo parecido com senha errada', $missing >= $existing * 0.7, sprintf('%.0fms x %.0fms', $missing * 1000, $existing * 1000));

    echo "3. Limite de tentativas\n";
    $target = "bruta-{$suffix}@test.invalid";
    $codes = [];
    for ($i = 0; $i < 7; $i++) {
        $codes[] = login($api, $target, "Errada@{$i}x")[0];
    }
    check('5 falhas seguidas e a 6ª tentativa recebe 429', array_slice($codes, 0, 5) === [401, 401, 401, 401, 401] && $codes[5] === 429, implode(',', $codes));
    check('maiúsculas no e-mail não contornam o limite', login($api, strtoupper($target), 'Errada@9x')[0] === 429);

    echo "4. Troca de senha encerra sessões\n";
    [, $j] = login($api, $tempEmail, 'Temp@' . $suffix);
    $oldAccess = $j['data']['access_token'] ?? '';
    $oldRefresh = $j['data']['refresh_token'] ?? '';
    check('sessão inicial funciona', http('GET', "{$api}/tickets", null, $oldAccess)[0] === 200);
    http('PUT', "{$api}/users/{$tempUserId}", ['name' => 'Teste Segurança', 'email' => $tempEmail, 'role' => 'analyst', 'password' => 'Nova@' . $suffix], $adminToken);
    [$s] = http('GET', "{$api}/tickets", null, $oldAccess);
    check('token de acesso antigo é recusado', $s === 401, "status {$s}");
    [$s] = http('POST', "{$api}/auth/refresh", ['refresh_token' => $oldRefresh]);
    check('token de renovação antigo é recusado', $s === 401, "status {$s}");

    echo "5. Upload valida o conteúdo real\n";
    $tmp = tempnam(sys_get_temp_dir(), 'sec');
    file_put_contents($tmp, '<html><script>alert(1)</script></html>');
    [$s] = http('POST', "{$api}/attachments", null, $customerToken, ['ticket_id' => 3, 'file' => new CURLFile($tmp, 'image/png', 'foto.png')]);
    check('HTML disfarçado de PNG é recusado', $s === 422, "status {$s}");
    file_put_contents($tmp, '<?php echo "x"; ?>');
    [$s] = http('POST', "{$api}/attachments", null, $customerToken, ['ticket_id' => 3, 'file' => new CURLFile($tmp, 'image/jpeg', 'foto.jpg.php')]);
    check('PHP com extensão dupla é recusado', $s === 422, "status {$s}");
    file_put_contents($tmp, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    [$s, $j] = http('POST', "{$api}/attachments", null, $customerToken, ['ticket_id' => 3, 'file' => new CURLFile($tmp, 'application/x-php', 'imagem.php')]);
    $attId = $j['data']['id'] ?? null;
    if ($attId !== null) {
        $createdAttachmentIds[] = $attId;
    }
    $stored = $attId ? (string) $db->fetchValue('SELECT storage_name FROM attachments WHERE id = :id', ['id' => $attId], ['id']) : '';
    check('PNG real com nome .php é gravado como .png', $s === 201 && str_ends_with($stored, '.png'), "status {$s}, {$stored}");
    unlink($tmp);

    echo "Controle de acesso (regressão)\n";
    check('cliente não lista usuários', http('GET', "{$api}/users", null, $customerToken)[0] === 403);
    $otherTicket = $db->fetchValue("SELECT t.id FROM tickets t JOIN customers c ON c.id = t.customer_id WHERE c.email <> 'cliente@helpdesk.local' LIMIT 1");
    if ($otherTicket !== null && $otherTicket !== false) {
        check('cliente não abre chamado de outro cliente', http('GET', "{$api}/tickets/{$otherTicket}", null, $customerToken)[0] === 403);
    }
} finally {
    // limpa tudo o que o teste criou
    foreach ($createdAttachmentIds as $id) {
        $name = $db->fetchValue('SELECT storage_name FROM attachments WHERE id = :id', ['id' => $id], ['id']);
        if (is_string($name) && $name !== '') {
            @unlink($config['storage']['upload_dir'] . DIRECTORY_SEPARATOR . basename($name));
        }
        $db->execute('DELETE FROM attachments WHERE id = :id', ['id' => $id], ['id']);
    }
    if ($tempUserId !== null) {
        $db->execute('DELETE FROM users WHERE id = :id', ['id' => $tempUserId], ['id']);
    }
    $db->execute(
        "DELETE FROM audit_logs WHERE action = 'auth.login_failed' AND JSON_UNQUOTE(JSON_EXTRACT(details, '$.email')) LIKE :pattern",
        ['pattern' => "%{$suffix}@test.invalid"],
    );
}

echo $failures === 0 ? "\nTodos os testes de segurança passaram.\n" : "\n{$failures} teste(s) falharam.\n";
exit($failures === 0 ? 0 : 1);
