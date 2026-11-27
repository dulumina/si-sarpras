<?php

declare(strict_types=1);

namespace AdminControl;

/** Dispatcher panel. Semua endpoint melalui satu entry point standalone. */
final class App
{
    public static function run(array $config, string $root): never
    {
        Security::guard($config);
        $store = new Store($config['state_path']);
        $recoveryOnly = !class_exists(\Webauthn\PublicKeyCredential::class);
        $action = Http::action();

        if ($action === 'state') {
            self::state($config, $store, $recoveryOnly);
        }
        if ($action === 'recovery-verify') {
            self::recoveryVerify($config, $store);
        }
        if ($recoveryOnly) {
            if ($action === 'diagnostics') {
                self::diagnostics($config, false);
            }
            if ($action === 'recovery-logout') {
                unset($_SESSION['recovery_unlocked']);
                Http::json(['ok' => true]);
            }
            Http::json(['error' => 'WebAuthn tidak tersedia. Akses hanya mode diagnostics.'], 503);
        }

        if ($action === 'auth-begin') {
            self::authBegin($config, $store);
        }
        if ($action === 'auth-finish') {
            self::authFinish($config, $store);
        }
        if ($action === 'enroll-begin') {
            self::enrollBegin($config, $store);
        }
        if ($action === 'enroll-finish') {
            self::enrollFinish($config, $store);
        }
        if ($action === 'logout') {
            Security::destroy();
            Http::json(['ok' => true]);
        }

        if (!Security::authenticated()) {
            Http::json(['error' => 'Autentikasi diperlukan.'], 401);
        }

        if ($action === 'stepup-begin') {
            self::stepUpBegin($config, $store);
        }
        if ($action === 'stepup-finish') {
            self::stepUpFinish($config, $store);
        }
        if ($action === 'commands') {
            self::commands($config, $store);
        }
        if ($action === 'execute') {
            self::execute($config, $store);
        }
        if ($action === 'diagnostics') {
            self::diagnostics($config, true);
        }
        if ($action === 'devices') {
            Http::json(['devices' => self::devices(self::webAuthn($config, $store))]);
        }
        if ($action === 'revoke') {
            self::revoke($config, $store);
        }
        if ($action === 'audit') {
            self::audit($store);
        }
        if ($action === 'tables') {
            $diagnostics = Diagnostics::run($config);
            Http::json([
                'database' => $diagnostics['database'],
                'tables' => Diagnostics::tables($config['app_path'], $config),
            ]);
        }

        self::page($config, $recoveryOnly);
    }

    private static function state(array $config, Store $store, bool $recoveryOnly): never
    {
        $webAuthn = $recoveryOnly ? null : self::webAuthn($config, $store);
        $active = $webAuthn === null ? 0 : count(array_filter(
            $webAuthn->all(),
            static fn (array $entry): bool => ($entry['revoked'] ?? false) !== true
        ));

        Http::json([
            'authenticated' => Security::authenticated(),
            'recovery_only' => $recoveryOnly,
            'recovery_unlocked' => ($_SESSION['recovery_unlocked'] ?? false) === true,
            'stepup_valid' => Security::stepUpValid($config),
            'devices' => $active,
            'needs_enrollment' => $active === 0,
            'rp_id' => $config['rp_id'],
            'origin' => $config['origin'],
            'csrf' => Security::csrf(),
        ]);
    }

    private static function recoveryVerify(array $config, Store $store): never
    {
        self::post();
        if (!$store->allowed('recovery_'.Audit::clientIp(), 5, 600)) {
            Http::json(['error' => 'Terlalu banyak percobaan.'], 429);
        }
        Security::checkCsrf();

        $recovery = $store->read('recovery.json');
        $code = Http::string('code');
        if (empty($recovery['hash']) || !hash_equals((string) $recovery['hash'], hash('sha256', $code))) {
            Audit::record($store, ['event' => 'recovery_code_invalid', 'auth' => false, 'status' => 'denied']);
            Http::json(['error' => 'Kode recovery tidak valid.'], 401);
        }

        $_SESSION['recovery_unlocked'] = true;
        Audit::record($store, ['event' => 'recovery_code_accepted', 'auth' => true, 'status' => 'ok']);
        Http::json(['ok' => true]);
    }

    private static function authBegin(array $config, Store $store): never
    {
        self::post();
        if (!$store->allowed('auth_'.Audit::clientIp(), 10, 600)) {
            Http::json(['error' => 'Terlalu banyak percobaan login.'], 429);
        }
        Security::checkCsrf();

        $webAuthn = self::webAuthn($config, $store);
        $active = array_filter($webAuthn->all(), static fn (array $entry): bool => ($entry['revoked'] ?? false) !== true);
        if ($active === []) {
            Http::json(['error' => 'Belum ada perangkat terdaftar.'], 403);
        }

        $_SESSION['request'] = $webAuthn->requestOptions(false);
        Http::json(['publicKey' => json_decode($_SESSION['request']['json'], true)]);
    }

    private static function authFinish(array $config, Store $store): never
    {
        self::post();
        if (!$store->allowed('auth_'.Audit::clientIp(), 10, 600)) {
            Http::json(['error' => 'Terlalu banyak percobaan login.'], 429);
        }
        Security::checkCsrf();

        $request = $_SESSION['request'] ?? null;
        unset($_SESSION['request']);
        if (!is_array($request) || ($request['purpose'] ?? '') !== 'auth' || ($request['expires_at'] ?? 0) < time()) {
            Http::json(['error' => 'Challenge kedaluwarsa atau sudah dipakai.'], 401);
        }

        try {
            $entry = self::webAuthn($config, $store)->verifyAssertion(Http::string('credential'), (string) $request['json']);
            if (($entry['revoked'] ?? false) === true) {
                throw new \RuntimeException('Perangkat telah dicabut.');
            }
        } catch (\Throwable $exception) {
            Audit::record($store, [
                'event' => 'authentication', 'auth' => false, 'status' => 'failed',
                'error' => Audit::safe($exception->getMessage(), 300),
            ]);
            Http::json(['error' => 'Verifikasi passkey gagal.'], 401);
        }

        Security::login((string) $entry['id']);
        Audit::record($store, [
            'event' => 'authentication', 'device_id' => $entry['id'], 'auth' => true,
            'status' => 'ok', 'identity' => $entry['name'] ?? null,
        ]);
        Http::json(['ok' => true]);
    }

    private static function enrollmentAuthorized(array $config, Store $store): bool
    {
        if (Security::authenticated() && Security::stepUpValid($config)) {
            return true;
        }

        $authorized = (int) ($_SESSION['enroll_authorized'] ?? 0);
        return $authorized > time();
    }

    private static function validateEnrollmentCode(Store $store, string $code): bool
    {
        $enroll = $store->read('enroll.json');
        if (!empty($enroll['hash']) && empty($enroll['used']) && ($enroll['expires_at'] ?? 0) > time()
            && hash_equals((string) $enroll['hash'], hash('sha256', $code))) {
            return true;
        }

        $file = $store->path('reenroll.secret');
        if (is_file($file) && strlen($code) >= 32) {
            return hash_equals(trim((string) file_get_contents($file)), $code);
        }

        return false;
    }

    private static function consumeEnrollmentCode(Store $store, string $code): void
    {
        $enroll = $store->read('enroll.json');
        if (!empty($enroll['hash']) && hash_equals((string) $enroll['hash'], hash('sha256', $code))) {
            $store->update('enroll.json', static fn (array $state): array => [...$state, 'used' => true]);
            return;
        }

        $file = $store->path('reenroll.secret');
        if (is_file($file) && hash_equals(trim((string) file_get_contents($file)), $code)) {
            @unlink($file);
        }
    }

    private static function enrollBegin(array $config, Store $store): never
    {
        self::post();
        if (!$store->allowed('enroll_'.Audit::clientIp(), 5, 600)) {
            Http::json(['error' => 'Terlalu banyak percobaan enrolment.'], 429);
        }
        Security::checkCsrf();

        if (!self::enrollmentAuthorized($config, $store)) {
            $code = Http::string('code');
            if ($code === '' || !self::validateEnrollmentCode($store, $code)) {
                Http::json(['error' => 'Kode enrolment tidak valid. Diperlukan kode sekali pakai atau step-up passkey.'], 403);
            }
            $_SESSION['enroll_authorized'] = time() + 300;
        }

        $webAuthn = self::webAuthn($config, $store);
        $existing = array_filter($webAuthn->all(), static fn (array $entry): bool => ($entry['revoked'] ?? false) !== true);
        if (count($existing) >= (int) ($config['max_credentials'] ?? 10)) {
            Http::json(['error' => 'Batas jumlah perangkat tercapai.'], 403);
        }

        $_SESSION['creation_user'] = bin2hex(random_bytes(16));
        $_SESSION['creation'] = $webAuthn->creationOptions((string) $_SESSION['creation_user'], $existing !== []);
        Http::json(['publicKey' => json_decode($_SESSION['creation']['json'], true)]);
    }

    private static function enrollFinish(array $config, Store $store): never
    {
        self::post();
        Security::checkCsrf();

        if (!self::enrollmentAuthorized($config, $store)) {
            Http::json(['error' => 'Sesi enrolment kedaluwarsa.'], 403);
        }

        $creation = $_SESSION['creation'] ?? null;
        unset($_SESSION['creation'], $_SESSION['creation_user']);
        if (!is_array($creation) || ($creation['purpose'] ?? '') !== 'enroll' || ($creation['expires_at'] ?? 0) < time()) {
            Http::json(['error' => 'Challenge kedaluwarsa atau sudah dipakai.'], 401);
        }

        try {
            $entry = self::webAuthn($config, $store)->verifyCreation(
                Http::string('credential'),
                (string) $creation['json'],
                Http::string('device_name', 'Perangkat')
            );
        } catch (\Throwable $exception) {
            Audit::record($store, [
                'event' => 'enrollment', 'auth' => false, 'status' => 'failed',
                'error' => Audit::safe($exception->getMessage(), 300),
            ]);
            Http::json(['error' => 'Registrasi passkey gagal.'], 401);
        }

        $_SESSION['enroll_authorized'] = time() + 300;
        Security::login((string) $entry['id']);
        Audit::record($store, [
            'event' => 'enrollment', 'device_id' => $entry['id'], 'auth' => true,
            'status' => 'ok', 'identity' => $entry['name'] ?? null,
        ]);
        Http::json(['ok' => true]);
    }

    private static function stepUpBegin(array $config, Store $store): never
    {
        self::post();
        Security::checkCsrf();
        if (!$store->allowed('stepup_'.Audit::clientIp(), 8, 600)) {
            Http::json(['error' => 'Terlalu banyak percobaan autentikasi ulang.'], 429);
        }

        $_SESSION['request'] = self::webAuthn($config, $store)->requestOptions(true);
        Http::json(['publicKey' => json_decode($_SESSION['request']['json'], true)]);
    }

    private static function stepUpFinish(array $config, Store $store): never
    {
        self::post();
        Security::checkCsrf();
        $request = $_SESSION['request'] ?? null;
        unset($_SESSION['request']);
        if (!is_array($request) || ($request['purpose'] ?? '') !== 'stepup' || ($request['expires_at'] ?? 0) < time()) {
            Http::json(['error' => 'Challenge kedaluwarsa atau sudah dipakai.'], 401);
        }

        try {
            $entry = self::webAuthn($config, $store)->verifyAssertion(Http::string('credential'), (string) $request['json']);
        } catch (\Throwable $exception) {
            Audit::record($store, [
                'event' => 'stepup', 'auth' => false, 'status' => 'failed',
                'error' => Audit::safe($exception->getMessage(), 300),
            ]);
            Http::json(['error' => 'Autentikasi ulang gagal.'], 401);
        }

        $_SESSION['stepup_at'] = time();
        Audit::record($store, [
            'event' => 'stepup', 'device_id' => $entry['id'], 'auth' => true, 'status' => 'ok',
        ]);
        Http::json(['ok' => true]);
    }

    private static function commands(array $config, Store $store): never
    {
        $catalog = Commands::catalog($config);
        $available = (new Engine($config))->commandNames();
        foreach ($catalog as $name => &$entry) {
            $entry['available'] = in_array($name, $available, true);
        }
        Http::json(['commands' => $catalog]);
    }

    private static function execute(array $config, Store $store): never
    {
        self::post();
        Security::checkCsrf();
        if (!$store->allowed('execute_'.Audit::clientIp(), 90, 3600)) {
            Http::json(['error' => 'Batas eksekusi per jam tercapai.'], 429);
        }

        $parsed = Commands::parse(Http::string('command'), Commands::catalog($config));
        $deviceId = (string) ($_SESSION['device_id'] ?? '');

        if ($parsed === null) {
            Audit::record($store, [
                'event' => 'execute', 'device_id' => $deviceId, 'command' => Http::string('command'),
                'auth' => true, 'status' => 'denied', 'error' => 'Command tidak ada dalam whitelist.',
            ]);
            Http::json(['error' => 'Command tidak diizinkan (deny by default).'], 400);
        }

        $denial = Commands::authorize(
            $parsed,
            Security::stepUpValid($config),
            Http::string('confirm'),
            Http::string('backup') === '1'
        );
        if ($denial !== null) {
            Http::json(['error' => $denial], 428);
        }

        $result = (new Engine($config))->run($parsed['command'], $parsed['flags']);
        Audit::record($store, [
            'event' => 'execute',
            'device_id' => $deviceId,
            'identity' => self::deviceName($store, $deviceId),
            'command' => $parsed['command'].self::flagText($parsed['flags']),
            'risk' => $parsed['risk'],
            'auth' => true,
            'status' => $result['exit_code'] === 0 ? 'ok' : 'failed',
            'exit_code' => $result['exit_code'],
            'duration' => $result['duration'],
            'output' => Audit::safe($result['stdout'], 1200),
            'error' => Audit::safe($result['stderr'], 600),
        ]);

        Http::json(['result' => $result, 'risk' => $parsed['risk']]);
    }

    private static function diagnostics(array $config, bool $authenticated): never
    {
        if (!$authenticated && ($_SESSION['recovery_unlocked'] ?? false) !== true) {
            Http::json(['error' => 'Kode recovery diperlukan.'], 401);
        }

        $engine = null;
        if ($authenticated) {
            $candidate = new Engine($config);
            $candidate->boot();
            $engine = ['stages' => $candidate->stages(), 'failure' => $candidate->failure()];
        }

        Http::json(['diagnostics' => Diagnostics::run($config), 'engine' => $engine]);
    }

    /** @return array<int,array<string,mixed>> */
    private static function devices(WebAuthn $webAuthn): array
    {
        $result = [];
        foreach ($webAuthn->all() as $entry) {
            $id = (string) ($entry['id'] ?? '');
            $result[] = [
                'id' => $id,
                'short' => substr($id, 0, 12),
                'name' => $entry['name'] ?? 'Perangkat',
                'registered_at' => $entry['registered_at'] ?? null,
                'last_auth_at' => $entry['last_auth_at'] ?? null,
                'revoked' => ($entry['revoked'] ?? false) === true,
            ];
        }
        return $result;
    }

    private static function revoke(array $config, Store $store): never
    {
        self::post();
        Security::checkCsrf();
        if (!Security::stepUpValid($config)) {
            Http::json(['error' => 'Autentikasi ulang passkey diperlukan.'], 428);
        }

        $id = Http::string('id');
        $ok = self::webAuthn($config, $store)->revoke($id);
        Audit::record($store, [
            'event' => 'device_revoke', 'device_id' => $id, 'auth' => true,
            'status' => $ok ? 'ok' : 'not_found',
        ]);
        Http::json(['ok' => $ok]);
    }

    private static function audit(Store $store): never
    {
        $path = $store->path('audit.jsonl');
        $lines = is_file($path) ? file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
        $entries = [];
        foreach (is_array($lines) ? array_slice($lines, -150) : [] as $line) {
            $decoded = json_decode($line, true);
            if (is_array($decoded)) {
                $entries[] = $decoded;
            }
        }
        Http::json(['entries' => array_reverse($entries)]);
    }

    private static function webAuthn(array $config, Store $store): WebAuthn
    {
        return new WebAuthn($config, $store);
    }

    private static function deviceName(Store $store, string $id): ?string
    {
        $credentials = $store->read('credentials.json', ['credentials' => []])['credentials'] ?? [];
        foreach (is_array($credentials) ? $credentials : [] as $entry) {
            if (hash_equals((string) ($entry['id'] ?? ''), $id)) {
                return is_string($entry['name'] ?? null) ? $entry['name'] : null;
            }
        }
        return null;
    }

    /** @param array<string,mixed> $flags */
    private static function flagText(array $flags): string
    {
        $text = '';
        foreach ($flags as $flag => $value) {
            $text .= ' '.$flag.($value === true ? '' : '='.Audit::safe((string) $value, 60));
        }
        return $text;
    }

    private static function post(): void
    {
        if (!Http::isPost()) {
            Http::json(['error' => 'Metode harus POST.'], 405);
        }
    }

    private static function page(array $config, bool $recoveryOnly): never
    {
        $html = '<!doctype html><html lang="id"><head><meta charset="utf-8">'
            .'<meta name="viewport" content="width=device-width,initial-scale=1">'
            .'<meta name="referrer" content="no-referrer">'
            .'<title>Artisan Control Panel</title>'
            .'<link rel="stylesheet" href="assets/style.css"></head><body>'
            .'<div id="app"><div class="loading">Memuat Control Panel…</div></div>'
            .'<script>window.ACP='.json_encode([
                'rp_id' => $config['rp_id'],
                'origin' => $config['origin'],
                'recovery_only' => $recoveryOnly,
            ], JSON_UNESCAPED_SLASHES).';</script>'
            .'<script src="assets/app.js" defer></script></body></html>';

        Http::html($html);
    }
}
