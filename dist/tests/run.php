<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$repo = dirname($root);
$realAutoload = $repo.'/vendor/autoload.php';
if (is_file($realAutoload)) {
    require_once $realAutoload;
}
spl_autoload_register(static function (string $class) use ($root): void {
    $prefix = 'AdminControl\\';
    if (!str_starts_with($class, $prefix)) return;
    $relative = substr($class, strlen($prefix));
    $file = $root.'/si-sarpras/admin-control/lib/'.str_replace('\\', '/', $relative).'.php';
    if (is_file($file)) require $file;
});

use AdminControl\Audit;
use AdminControl\Commands;
use AdminControl\Diagnostics;
use AdminControl\Engine;
use AdminControl\Store;
use AdminControl\WebAuthn;

$pass = 0;
$fail = 0;
$tmp = sys_get_temp_dir().'/admin-control-test-'.bin2hex(random_bytes(4));
@mkdir($tmp.'/state', 0700, true);

function ok(bool $cond, string $name): void {
    global $pass, $fail;
    if ($cond) { $pass++; echo "[PASS] $name\n"; }
    else { $fail++; echo "[FAIL] $name\n"; }
}
function throws(callable $fn, string $name): void {
    try { $fn(); ok(false, $name.' (no throw)'); }
    catch (Throwable $e) { ok(true, $name); }
}

// Commands parse/whitelist
$catalog = Commands::catalog(['custom_commands' => []]);
ok(Commands::parse('migrate:status', $catalog) !== null, 'parse allowlisted command');
ok(Commands::parse('tinker', $catalog) === null, 'deny tinker');
ok(Commands::parse('migrate:refresh --seed --force;whoami', $catalog) === null, 'deny shell injection');
$pretend = Commands::parse('migrate --pretend', $catalog);
ok(is_array($pretend) && $pretend['risk'] === 'read', 'migrate --pretend downgraded to read');
$destructive = Commands::parse('migrate:fresh --force', $catalog);
ok(is_array($destructive) && $destructive['risk'] === 'destructive', 'migrate:fresh is destructive');
ok(Commands::authorize($destructive, false, 'migrate:fresh --force', true) !== null, 'destructive requires step-up');
ok(Commands::authorize($destructive, true, 'wrong', true) !== null, 'destructive requires explicit confirm');
ok(Commands::authorize($destructive, true, 'migrate:fresh --force', false) !== null, 'destructive requires backup');
ok(Commands::authorize($destructive, true, 'migrate:fresh', true) === null, 'destructive authorized with step-up+confirm+backup');

// Audit redaction
$redacted = Audit::safe('password=secret APP_KEY=base64:abc token:xyz '.str_repeat('A', 80), 500);
ok(strpos($redacted, 'secret') === false, 'audit redacts secret');
ok(strpos($redacted, '[REDACTED]') !== false, 'audit inserts redaction marker');

// Store rate limit
$store = new Store($tmp.'/state');
ok($store->allowed('bucket', 2, 60) === true, 'rate limit 1 allowed');
ok($store->allowed('bucket', 2, 60) === true, 'rate limit 2 allowed');
ok($store->allowed('bucket', 2, 60) === false, 'rate limit 3 denied');

// WebAuthn helpers
ok(WebAuthn::b64url(WebAuthn::unb64url('SGVsbG8td29ybGRf')) === 'SGVsbG8td29ybGRf', 'b64url roundtrip');
ok(WebAuthn::validChallengeState(['purpose'=>'auth','expires_at'=>time()+30,'json'=>'{}'], 'auth') === true, 'valid challenge state');
ok(WebAuthn::validChallengeState(['purpose'=>'auth','expires_at'=>time()-1,'json'=>'{}'], 'auth') === false, 'expired challenge rejected');
ok(WebAuthn::validChallengeState(['purpose'=>'stepup','expires_at'=>time()+30,'json'=>'{}'], 'auth') === false, 'wrong purpose rejected');

// WebAuthn forged assertion / revoked - only if real lib available
if (class_exists(\Webauthn\PublicKeyCredential::class)) {
    $wConfig = ['rp_id'=>'example.test','rp_name'=>'Test','origin'=>'https://example.test','challenge_ttl'=>180];
    $wStore = new Store($tmp.'/state2');
    @mkdir($tmp.'/state2', 0700, true);
    $w = new WebAuthn($wConfig, $wStore);
    throws(function () use ($w) {
        $w->verifyAssertion('not-json', '{}');
    }, 'forged/malformed assertion rejected');

    // revoked device: craft a fake entry in store
    $wStore2 = new Store($tmp.'/state3');
    @mkdir($tmp.'/state3', 0700, true);
    $wStore2->write('credentials.json', ['devices' => [[
        'id' => WebAuthn::b64url('abc'),
        'name' => 'x', 'revoked' => true,
        'source' => '{}',
    ]]]);
    $w2 = new WebAuthn($wConfig, $wStore2);
    $req = $w2->requestOptions(false);
    // build minimal malformed credential with matching rawId
    $cred = json_encode(['id'=>'YWJj','rawId'=>'YWJj','type'=>'public-key','response'=>['clientDataJSON'=>'','authenticatorData'=>'','signature'=>'']]);
    throws(function () use ($w2, $cred, $req) {
        $w2->verifyAssertion($cred, $req['json']);
    }, 'revoked/invalid credential rejected');
} else {
    echo "[SKIP] WebAuthn lib not loaded; forged/revoked tests skipped\n";
}

// Engine/Diagnostics fixtures
$normal = $root.'/tests/fixtures/normal';
$broken = $root.'/tests/fixtures/broken';
$missing = $root.'/tests/fixtures/missing-autoload';

// normal fixture: boot real Application with fake kernel binding
$normalApp = $normal;
$engine = new Engine(['app_path' => $normalApp]);
$boot = $engine->boot();
ok($boot === true, 'engine boots normal fixture');
if ($boot) {
    $run = $engine->run('migrate:status', []);
    ok(($run['exit_code'] ?? 1) === 0, 'engine runs command on normal fixture');
} else {
    ok(false, 'engine runs command on normal fixture');
}

$engineBroken = new Engine(['app_path' => $broken]);
ok($engineBroken->boot() === false, 'engine reports broken bootstrap');
ok($engineBroken->failure() !== null, 'engine captures failure');
$runBroken = $engineBroken->run('migrate:status', []);
ok(($runBroken['exit_code'] ?? 0) === 1, 'engine refuses run when kernel not ready');

$diag = Diagnostics::run(['app_path' => $missing, 'state_path' => $tmp.'/state', 'allow_http' => true, 'session_name' => 't', 'cookie_path' => '/']);
ok(($diag['files']['autoload'] ?? true) === false, 'diagnostics reports missing autoload');
ok(($diag['files']['bootstrap_app'] ?? false) === true, 'diagnostics sees bootstrap file present');

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
